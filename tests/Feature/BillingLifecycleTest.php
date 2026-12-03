<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\GatewayEvent;
use App\Models\Institute;
use App\Models\PlatformInvoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\PlanLimitService;
use App\Services\Billing\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BillingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_trial_moves_into_grace_then_expires(): void
    {
        [$institute] = $this->makeTenant();
        $plan = $this->makePlan(['trial_days' => 14]);
        $subscriptions = app(SubscriptionService::class);

        $subscription = $subscriptions->startTrial($institute, $plan);

        $this->assertSame(Subscription::STATUS_TRIALING, $subscription->status);
        $this->assertTrue($subscription->onTrial());
        $this->assertTrue($subscription->allowsAccess());

        // Trial ended without a payment: the first lifecycle pass opens grace.
        $subscription->forceFill(['trial_ends_at' => now()->subDay()])->save();

        $stats = $subscriptions->runLifecycle(notify: false);

        $this->assertSame(1, $stats['past_due']);
        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_PAST_DUE, $subscription->status);
        $this->assertNotNull($subscription->grace_ends_at);
        $this->assertTrue($subscription->allowsAccess());

        // Grace period is over: access is revoked.
        $subscription->forceFill(['grace_ends_at' => now()->subDay()])->save();

        $stats = $subscriptions->runLifecycle(notify: false);

        $this->assertSame(1, $stats['expired']);
        $this->assertSame(Subscription::STATUS_EXPIRED, $subscription->refresh()->status);
        $this->assertFalse($subscription->allowsAccess());
    }

    public function test_plan_limits_block_new_branches_at_the_http_boundary(): void
    {
        [$institute, $user] = $this->makeTenant();
        $plan = $this->makePlan(['max_branches' => 1]);
        $this->makeSubscription($institute, $plan);

        $this->assertFalse(app(PlanLimitService::class)->canAdd($institute, 'branches'));

        $response = $this->actingAs($user)->post('/branches', [
            'name' => 'Second Branch',
            'status' => 'active',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(1, Branch::withoutGlobalScope('institute')
            ->where('institute_id', $institute->id)
            ->count());
    }

    public function test_plan_limits_fail_open_without_a_subscription(): void
    {
        [$institute] = $this->makeTenant();

        $this->assertTrue(app(PlanLimitService::class)->canAdd($institute, 'students', 100000));
        $this->assertTrue(app(PlanLimitService::class)->canAdd($institute, 'branches'));
    }

    public function test_expired_subscription_redirects_tenant_to_billing(): void
    {
        [$institute, $user] = $this->makeTenant();
        $plan = $this->makePlan();
        $this->makeSubscription($institute, $plan, [
            'status' => Subscription::STATUS_EXPIRED,
            'suspended_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/branches')
            ->assertRedirect(route('billing.index'));

        // The billing console itself must stay reachable so they can pay.
        $this->actingAs($user)->get('/billing')->assertOk();
    }

    public function test_legacy_tenant_without_subscription_is_not_blocked(): void
    {
        [, $user] = $this->makeTenant();

        $this->actingAs($user)->get('/branches')->assertOk();
    }

    public function test_starter_plan_blocks_finance_but_growth_allows_it(): void
    {
        [$institute, $user] = $this->makeTenant();

        $starter = $this->makePlan([
            'features' => [Plan::FEATURE_ADMISSIONS, Plan::FEATURE_FEES],
        ]);
        $subscription = $this->makeSubscription($institute, $starter);

        $this->actingAs($user)
            ->get('/accounts')
            ->assertRedirect(route('billing.plans'))
            ->assertSessionHas('error');

        $growth = $this->makePlan([
            'name' => 'Growth Test',
            'features' => [Plan::FEATURE_FINANCE, Plan::FEATURE_CRM],
        ]);
        $subscription->forceFill(['plan_id' => $growth->id])->save();

        $this->actingAs($user)->get('/accounts')->assertOk();
    }

    public function test_sslcommerz_checkout_redirects_to_hosted_gateway(): void
    {
        [$institute, $user] = $this->makeTenant();
        $plan = $this->makePlan();
        $subscription = $this->makeSubscription($institute, $plan);
        $invoice = $this->makeInvoice($institute, $plan, $subscription);

        $this->configureSslCommerz();

        Http::fake([
            '*gwprocess/v4/api.php*' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/checkout-123',
            ]),
        ]);

        $this->actingAs($user)
            ->post(route('billing.checkout', $invoice), ['gateway' => 'sslcommerz'])
            ->assertRedirect('https://sandbox.sslcommerz.com/pay/checkout-123');

        Http::assertSent(fn ($request) => $request->url() === 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            && $request['tran_id'] === $invoice->number
            && $request['total_amount'] === number_format((float) $invoice->total, 2, '.', ''));
    }

    public function test_sslcommerz_ipn_pays_invoice_and_activates_subscription(): void
    {
        [$institute] = $this->makeTenant();
        $plan = $this->makePlan();
        $subscription = $this->makeSubscription($institute, $plan, [
            'status' => Subscription::STATUS_PAST_DUE,
            'trial_ends_at' => now()->subDay(),
        ]);
        $invoice = $this->makeInvoice($institute, $plan, $subscription);

        $this->configureSslCommerz();
        $this->fakeValidIpn($invoice);

        $this->post('/webhooks/sslcommerz', [
            'tran_id' => $invoice->number,
            'val_id' => 'VAL-123',
            'status' => 'VALID',
        ])->assertOk();

        $invoice->refresh();
        $this->assertTrue($invoice->isPaid());
        $this->assertSame('sslcommerz', $invoice->gateway);

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertNull($subscription->trial_ends_at);
        $this->assertTrue($subscription->allowsAccess());
        $this->assertSame(1, GatewayEvent::count());
    }

    public function test_duplicate_ipn_is_idempotent(): void
    {
        [$institute] = $this->makeTenant();
        $plan = $this->makePlan();
        $subscription = $this->makeSubscription($institute, $plan, [
            'status' => Subscription::STATUS_TRIALING,
        ]);
        $invoice = $this->makeInvoice($institute, $plan, $subscription);

        $this->configureSslCommerz();
        $this->fakeValidIpn($invoice);

        $payload = [
            'tran_id' => $invoice->number,
            'val_id' => 'VAL-456',
            'status' => 'VALID',
        ];

        $this->post('/webhooks/sslcommerz', $payload)->assertOk();

        $invoice->refresh();
        $subscription->refresh();
        $paidAt = $invoice->paid_at?->toDateTimeString();
        $periodEnd = $subscription->current_period_end?->toDateString();

        // Replaying the exact same callback must not extend the period or
        // create a second payment record.
        $this->post('/webhooks/sslcommerz', $payload)->assertOk();

        $this->assertSame($paidAt, $invoice->refresh()->paid_at?->toDateTimeString());
        $this->assertSame($periodEnd, $subscription->refresh()->current_period_end?->toDateString());
        $this->assertSame(1, GatewayEvent::count());
    }

    public function test_ipn_with_a_mismatched_amount_does_not_pay_the_invoice(): void
    {
        [$institute] = $this->makeTenant();
        $plan = $this->makePlan();
        $subscription = $this->makeSubscription($institute, $plan, [
            'status' => Subscription::STATUS_TRIALING,
        ]);
        $invoice = $this->makeInvoice($institute, $plan, $subscription);

        $this->configureSslCommerz();
        $this->fakeValidIpn($invoice, amount: 1.00);

        $this->post('/webhooks/sslcommerz', [
            'tran_id' => $invoice->number,
            'val_id' => 'VAL-CHEAP',
            'status' => 'VALID',
        ])->assertOk();

        $this->assertFalse($invoice->refresh()->isPaid());
        $this->assertSame(Subscription::STATUS_TRIALING, $subscription->refresh()->status);
    }

    public function test_tenant_billing_pages_render(): void
    {
        [$institute, $user] = $this->makeTenant();
        $plan = $this->makePlan(['name' => 'Starter Visible']);
        $subscription = $this->makeSubscription($institute, $plan);
        $invoice = $this->makeInvoice($institute, $plan, $subscription);

        $this->actingAs($user)->get('/billing')
            ->assertOk()
            ->assertSee('Starter Visible');

        $this->actingAs($user)->get('/billing/plans')
            ->assertOk()
            ->assertSee('Starter Visible');

        $this->actingAs($user)->get('/billing/invoices')
            ->assertOk()
            ->assertSee($invoice->number);

        $this->actingAs($user)->get(route('billing.invoice', $invoice))
            ->assertOk()
            ->assertSee($invoice->number);
    }

    private function configureSslCommerz(): void
    {
        config([
            'billing.default_gateway' => 'sslcommerz',
            'billing.gateways.sslcommerz.store_id' => 'test-store',
            'billing.gateways.sslcommerz.store_password' => 'test-secret',
            'billing.gateways.sslcommerz.sandbox' => true,
        ]);
    }

    private function fakeValidIpn(PlatformInvoice $invoice, ?float $amount = null): void
    {
        Http::fake([
            '*validationserverAPI*' => Http::response([
                'status' => 'VALID',
                'tran_id' => $invoice->number,
                'val_id' => 'VAL-'.$invoice->id,
                'amount' => number_format($amount ?? (float) $invoice->total, 2, '.', ''),
                'currency' => $invoice->currency,
                'bank_tran_id' => 'BANK-'.$invoice->id,
            ]),
        ]);
    }

    private function makeInvoice(Institute $institute, Plan $plan, ?Subscription $subscription = null): PlatformInvoice
    {
        return app(InvoiceService::class)->createForPlan($institute, $plan, 'month', $subscription);
    }

    /**
     * @return array{0: Institute, 1: User, 2: Branch}
     */
    private function makeTenant(string $code = 'ACME'): array
    {
        $suffix = Str::upper(Str::random(5));

        $institute = Institute::create([
            'name' => 'Tenant '.$code,
            'code' => $code.'-'.$suffix,
            'mobile' => '01700000000',
            'email' => strtolower($code).'.'.strtolower($suffix).'@example.test',
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'institute_id' => $institute->id,
            'name' => 'Main Branch',
            'status' => 'active',
        ]);

        $user = User::forceCreate([
            'name' => 'Admin '.$code,
            'email' => strtolower($code).'.'.strtolower($suffix).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'role' => 'admin',
        ]);

        return [$institute, $user, $branch];
    }

    private function makePlan(array $overrides = []): Plan
    {
        return Plan::create(array_merge([
            'name' => 'Test Plan',
            'code' => 'plan-'.Str::lower(Str::random(8)),
            'description' => 'Test plan',
            'price' => 1500,
            'currency' => 'BDT',
            'billing_interval' => 'month',
            'trial_days' => 14,
            'max_students' => 500,
            'max_branches' => 1,
            'max_users' => 5,
            'max_storage_mb' => 1024,
            'sms_credits' => 100,
            'features' => [],
            'is_active' => true,
        ], $overrides));
    }

    private function makeSubscription(Institute $institute, Plan $plan, array $overrides = []): Subscription
    {
        return Subscription::create(array_merge([
            'institute_id' => $institute->id,
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_start' => now()->toDateString(),
            'current_period_end' => now()->addMonth()->toDateString(),
        ], $overrides));
    }
}

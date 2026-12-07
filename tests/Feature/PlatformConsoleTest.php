<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlatformConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_admin_cannot_access_the_platform_console(): void
    {
        [, $tenantAdmin] = $this->makeTenant('TENANT');

        $this->actingAs($tenantAdmin)->get('/platform')->assertForbidden();
        $this->actingAs($tenantAdmin)->get('/platform/tenants')->assertForbidden();
    }

    public function test_platform_dashboard_and_tenant_list_render_for_super_admin(): void
    {
        [$institute] = $this->makeTenant('SHOP');
        $plan = $this->makePlan(['name' => 'Growth Console']);
        $this->makeSubscription($institute, $plan);
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)->get('/platform')
            ->assertOk()
            ->assertSee('Platform revenue dashboard');

        $this->actingAs($super)->get('/platform/tenants')
            ->assertOk()
            ->assertSee($institute->name);
    }

    public function test_platform_dashboard_shows_revenue_health_and_top_centers(): void
    {
        [$institute] = $this->makeTenant('METRIC');
        $plan = $this->makePlan(['name' => 'Metric Plan', 'price' => 1200]);
        $this->makeSubscription($institute, $plan);
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)->get('/platform')
            ->assertOk()
            ->assertSee('Annual recurring revenue')
            ->assertSee('Churn rate (30 days)')
            ->assertSee('Top performing centers')
            ->assertSee('Server health &amp; backups', false)
            ->assertSee('Subscription expiry alerts')
            ->assertSee($institute->name);
    }

    public function test_platform_can_change_a_tenant_plan_and_records_a_paid_invoice(): void
    {
        [$institute] = $this->makeTenant('CHANGE');
        $original = $this->makePlan(['name' => 'Original']);
        $subscription = $this->makeSubscription($institute, $original);
        $target = $this->makePlan(['name' => 'Target Plan', 'price' => 3500]);
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->post(route('platform.tenants.plan', $institute), [
                'plan_id' => $target->id,
                'interval' => 'year',
            ])
            ->assertRedirect(route('platform.tenants.show', $institute));

        $subscription->refresh();
        $this->assertSame($target->id, $subscription->plan_id);
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertSame('year', $subscription->metadata['billing_interval']);

        $this->assertDatabaseHas('platform_invoices', [
            'institute_id' => $institute->id,
            'plan_id' => $target->id,
            'status' => 'paid',
            'billing_interval' => 'year',
        ]);
    }

    public function test_platform_can_suspend_and_reactivate_a_tenant(): void
    {
        [$institute] = $this->makeTenant('SUSPEND');
        $plan = $this->makePlan();
        $subscription = $this->makeSubscription($institute, $plan);
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->post(route('platform.tenants.suspend', $institute))
            ->assertRedirect();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_SUSPENDED, $subscription->status);
        $this->assertFalse($subscription->allowsAccess());

        $this->actingAs($super)
            ->post(route('platform.tenants.reactivate', $institute))
            ->assertRedirect();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertNull($subscription->suspended_at);
        $this->assertTrue($subscription->allowsAccess());
    }

    public function test_platform_can_extend_a_trial(): void
    {
        [$institute] = $this->makeTenant('TRIAL');
        $plan = $this->makePlan();
        $subscription = $this->makeSubscription($institute, $plan, [
            'status' => Subscription::STATUS_TRIALING,
            'trial_ends_at' => now()->addDays(3),
            'current_period_end' => now()->addDays(3)->toDateString(),
        ]);
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->post(route('platform.tenants.extend-trial', $institute), ['days' => 10])
            ->assertRedirect();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_TRIALING, $subscription->status);
        $this->assertTrue($subscription->trial_ends_at->greaterThan(now()->addDays(12)));
    }

    public function test_super_admin_can_impersonate_a_tenant_and_return(): void
    {
        [$institute, $owner] = $this->makeTenant('IMPERSONATE');
        $this->makeSubscription($institute, $this->makePlan());
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->post(route('platform.tenants.impersonate', $institute))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($owner);
        $this->assertSame($super->id, session('impersonator_id'));

        $this->post(route('impersonation.stop'))
            ->assertRedirect(route('platform.dashboard'));

        $this->assertAuthenticatedAs($super);
        $this->assertNull(session('impersonator_id'));
    }

    public function test_tenant_cannot_open_another_tenants_invoice(): void
    {
        [$tenantA, $userA] = $this->makeTenant('AAA');
        [$tenantB] = $this->makeTenant('BBB');

        $plan = $this->makePlan();
        $subscriptionB = $this->makeSubscription($tenantB, $plan);
        $invoiceB = app(InvoiceService::class)->createForPlan($tenantB, $plan, 'month', $subscriptionB);

        $this->actingAs($userA)
            ->get(route('billing.invoice', $invoiceB))
            ->assertNotFound();
    }

    public function test_platform_can_create_and_update_plans(): void
    {
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)->post(route('platform.plans.store'), [
            'name' => 'Launch Plan',
            'code' => 'launch',
            'price' => 999,
            'billing_interval' => 'month',
            'trial_days' => 7,
            'max_students' => 100,
            'max_branches' => 1,
            'max_users' => 3,
            'max_storage_mb' => 512,
            'sms_credits' => 50,
            'features' => [Plan::FEATURE_FEES, Plan::FEATURE_EXAMS],
            'is_active' => '1',
        ])->assertRedirect(route('platform.plans.index'));

        $plan = Plan::where('code', 'launch')->firstOrFail();

        $this->actingAs($super)->put(route('platform.plans.update', $plan), [
            'name' => 'Launch Plan Plus',
            'code' => 'launch',
            'price' => 1299,
            'billing_interval' => 'month',
            'trial_days' => 14,
            'max_students' => 200,
            'max_branches' => 2,
            'max_users' => 6,
            'max_storage_mb' => 1024,
            'sms_credits' => 100,
            'features' => [Plan::FEATURE_FEES],
            'is_active' => '1',
        ])->assertRedirect(route('platform.plans.index'));

        $plan->refresh();
        $this->assertSame('Launch Plan Plus', $plan->name);
        $this->assertSame(200, $plan->max_students);
        $this->assertSame([Plan::FEATURE_FEES], $plan->featureKeys());
    }

    public function test_platform_can_create_a_manual_invoice_and_mark_it_paid(): void
    {
        [$institute] = $this->makeTenant('INVOICE');
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)->post(route('platform.invoices.store'), [
            'institute_id' => $institute->id,
            'description' => 'Onboarding fee',
            'amount' => 500,
        ])->assertRedirect(route('platform.tenants.show', $institute));

        $invoice = \App\Models\PlatformInvoice::withoutGlobalScope('institute')
            ->where('institute_id', $institute->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertTrue($invoice->isOpen());

        $this->actingAs($super)
            ->post(route('platform.invoices.paid', $invoice))
            ->assertRedirect();

        $this->assertTrue($invoice->refresh()->isPaid());
    }

    private function makeSuperAdmin(): User
    {
        $institute = Institute::create([
            'name' => 'Platform HQ',
            'code' => 'HQ-'.Str::upper(Str::random(5)),
            'mobile' => '01700000000',
            'email' => 'hq.'.Str::lower(Str::random(5)).'@example.test',
            'status' => 'active',
        ]);

        return User::forceCreate([
            'name' => 'Platform Operator',
            'email' => 'operator.'.Str::lower(Str::random(6)).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => 'admin',
            'is_super_admin' => true,
        ]);
    }

    /**
     * @return array{0: Institute, 1: User, 2: Branch}
     */
    private function makeTenant(string $code = 'TEN'): array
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
            'name' => 'Owner '.$code,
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
            'name' => 'Console Plan',
            'code' => 'console-'.Str::lower(Str::random(8)),
            'description' => 'Console test plan',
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

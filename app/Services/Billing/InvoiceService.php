<?php

namespace App\Services\Billing;

use App\Models\Institute;
use App\Models\PlatformInvoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates platform invoices and applies a successful payment. Marking an
 * invoice paid is the only place a subscription becomes active, and it is
 * idempotent because paid invoices are never processed twice.
 */
class InvoiceService
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly BillingNotifier $notifier,
    ) {}

    public function openInvoiceForPlan(
        Institute $institute,
        Plan $plan,
        string $interval = 'month',
        ?Subscription $subscription = null
    ): PlatformInvoice {
        $interval = $interval === 'year' ? 'year' : 'month';

        $existing = PlatformInvoice::withoutGlobalScope('institute')
            ->where('institute_id', $institute->id)
            ->where('plan_id', $plan->id)
            ->where('billing_interval', $interval)
            ->whereIn('status', [PlatformInvoice::STATUS_DRAFT, PlatformInvoice::STATUS_OPEN])
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        return $this->createForPlan($institute, $plan, $interval, $subscription);
    }

    public function createForPlan(
        Institute $institute,
        Plan $plan,
        string $interval = 'month',
        ?Subscription $subscription = null
    ): PlatformInvoice {
        $interval = $interval === 'year' ? 'year' : 'month';
        $amount = $plan->priceForInterval($interval);
        [$start, $end] = $this->periodFor($interval);

        return $this->create($institute, $subscription, $plan, $amount, [
            'description' => $plan->name.' — '.($interval === 'year' ? 'annual' : 'monthly').' subscription',
            'interval' => $interval,
            'start' => $start,
            'end' => $end,
        ]);
    }

    public function createManual(
        Institute $institute,
        string $description,
        float $amount,
        ?Subscription $subscription = null
    ): PlatformInvoice {
        return $this->create($institute, $subscription, null, $amount, [
            'description' => $description,
            'interval' => null,
            'start' => null,
            'end' => null,
        ]);
    }

    /**
     * Apply a payment once. Returns false when the invoice was already paid,
     * void, or missing.
     */
    public function markPaid(PlatformInvoice $invoice, array $context = []): bool
    {
        $paid = DB::transaction(function () use ($invoice, $context) {
            $locked = PlatformInvoice::withoutGlobalScope('institute')
                ->lockForUpdate()
                ->find($invoice->id);

            if (! $locked || $locked->isPaid() || $locked->status === PlatformInvoice::STATUS_VOID) {
                return false;
            }

            $locked->forceFill([
                'status' => PlatformInvoice::STATUS_PAID,
                'amount_paid' => $locked->total,
                'paid_at' => now(),
                'gateway' => $context['gateway'] ?? $locked->gateway,
                'gateway_reference' => $context['reference'] ?? $locked->gateway_reference,
            ])->save();

            $this->activateFromInvoice($locked, $context);

            return true;
        });

        if ($paid) {
            $invoice->refresh();
            $this->notifier->invoicePaid($invoice);
        }

        return $paid;
    }

    public function markVoid(PlatformInvoice $invoice): bool
    {
        if ($invoice->isPaid() || $invoice->status === PlatformInvoice::STATUS_VOID) {
            return false;
        }

        $invoice->forceFill(['status' => PlatformInvoice::STATUS_VOID])->save();

        return true;
    }

    private function activateFromInvoice(PlatformInvoice $invoice, array $context = []): void
    {
        $plan = $invoice->plan_id ? Plan::find($invoice->plan_id) : null;

        // A manual, off-catalogue invoice (e.g. onboarding fee) does not
        // change the plan; it only records the payment.
        if (! $plan) {
            return;
        }

        $interval = $invoice->billing_interval === 'year' ? 'year' : 'month';

        $subscription = $invoice->subscription_id
            ? Subscription::withoutGlobalScope('institute')->find($invoice->subscription_id)
            : Subscription::withoutGlobalScope('institute')
                ->where('institute_id', $invoice->institute_id)
                ->latest('id')
                ->first();

        if (! $subscription) {
            $institute = Institute::find($invoice->institute_id);

            if (! $institute) {
                return;
            }

            $subscription = $this->subscriptions->createForInstitute($institute, $plan, $interval);
        }

        $this->subscriptions->activate($subscription, $plan, $interval, $invoice);

        $subscription->forceFill([
            'gateway' => $context['gateway'] ?? $invoice->gateway,
            'gateway_subscription_id' => $context['reference'] ?? $invoice->gateway_reference,
        ])->save();
    }

    private function create(
        Institute $institute,
        ?Subscription $subscription,
        ?Plan $plan,
        float $amount,
        array $line
    ): PlatformInvoice {
        $interval = $line['interval'];
        $start = $line['start'];
        $end = $line['end'];
        $amount = round($amount, 2);

        return TenantContext::runAs($institute->id, fn () => PlatformInvoice::create([
            'institute_id' => $institute->id,
            'subscription_id' => $subscription?->id,
            'plan_id' => $plan?->id,
            'number' => $this->nextNumber(),
            'status' => PlatformInvoice::STATUS_OPEN,
            'subtotal' => $amount,
            'tax' => 0,
            'total' => $amount,
            'amount_paid' => 0,
            'currency' => config('billing.currency', 'BDT'),
            'billing_interval' => $interval,
            'period_start' => $start?->toDateString(),
            'period_end' => $end?->toDateString(),
            'issued_at' => now(),
            'due_at' => now()->addDays(max(1, (int) config('billing.invoice_due_days', 7))),
            'line_items' => [[
                'description' => $line['description'],
                'amount' => $amount,
                'plan_id' => $plan?->id,
                'interval' => $interval,
                'period_start' => $start?->toDateString(),
                'period_end' => $end?->toDateString(),
            ]],
        ]));
    }

    private function nextNumber(): string
    {
        $prefix = (string) config('billing.invoice_prefix', 'PINV');

        do {
            $number = $prefix.'-'.now()->format('Ym').'-'.Str::upper(Str::random(6));
        } while (
            PlatformInvoice::withoutGlobalScope('institute')
                ->where('number', $number)
                ->exists()
        );

        return $number;
    }

    /**
     * @return array{0: \Illuminate\Support\Carbon, 1: \Illuminate\Support\Carbon}
     */
    private function periodFor(string $interval): array
    {
        $start = now()->startOfDay();
        $end = $interval === 'year'
            ? $start->copy()->addYear()
            : $start->copy()->addMonth();

        return [$start, $end];
    }
}

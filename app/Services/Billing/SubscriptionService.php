<?php

namespace App\Services\Billing;

use App\Models\Institute;
use App\Models\PlatformInvoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;

/**
 * Owns every subscription state transition. Callers should never write the
 * status/period columns directly so trial, grace, payment and suspension rules
 * stay in one auditable place.
 */
class SubscriptionService
{
    public function __construct(private readonly BillingNotifier $notifier) {}

    public function current(Institute|int $institute): ?Subscription
    {
        $instituteId = $institute instanceof Institute ? $institute->id : $institute;

        return Subscription::withoutGlobalScope('institute')
            ->with('plan')
            ->where('institute_id', $instituteId)
            ->latest('id')
            ->first();
    }

    public function startTrial(Institute $institute, Plan $plan): Subscription
    {
        $trialEndsAt = now()->addDays(max(1, (int) $plan->trial_days));

        return TenantContext::runAs($institute->id, fn () => Subscription::create([
            'institute_id' => $institute->id,
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_TRIALING,
            'current_period_start' => now()->toDateString(),
            'current_period_end' => $trialEndsAt->toDateString(),
            'trial_ends_at' => $trialEndsAt,
        ]));
    }

    public function createForInstitute(Institute $institute, Plan $plan, string $interval = 'month'): Subscription
    {
        $interval = $this->normaliseInterval($interval);
        [$start, $end] = $this->periodFor($interval);

        return TenantContext::runAs($institute->id, fn () => Subscription::create([
            'institute_id' => $institute->id,
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_start' => $start->toDateString(),
            'current_period_end' => $end->toDateString(),
        ]));
    }

    public function activate(
        Subscription $subscription,
        Plan $plan,
        string $interval = 'month',
        ?PlatformInvoice $invoice = null
    ): Subscription {
        $interval = $this->normaliseInterval($interval);
        [$start, $end] = $this->periodFor($interval);

        $metadata = $subscription->metadata ?? [];
        if ($invoice) {
            $metadata['last_invoice_id'] = $invoice->id;
            $metadata['last_invoice_number'] = $invoice->number;
        }
        $metadata['billing_interval'] = $interval;

        $subscription->forceFill([
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_ACTIVE,
            'gateway' => $invoice?->gateway ?? $subscription->gateway,
            'gateway_subscription_id' => $invoice?->gateway_reference ?? $subscription->gateway_subscription_id,
            'current_period_start' => $start->toDateString(),
            'current_period_end' => $end->toDateString(),
            'trial_ends_at' => null,
            'grace_ends_at' => null,
            'suspended_at' => null,
            'cancelled_at' => null,
            'ends_at' => null,
            'cancel_at_period_end' => false,
            'metadata' => $metadata,
        ])->save();

        return $subscription->refresh();
    }

    public function changePlan(Subscription $subscription, Plan $plan, string $interval = 'month'): Subscription
    {
        return $this->activate($subscription, $plan, $interval);
    }

    public function markPastDue(Subscription $subscription, ?Carbon $graceEndsAt = null): Subscription
    {
        $subscription->forceFill([
            'status' => Subscription::STATUS_PAST_DUE,
            'grace_ends_at' => $graceEndsAt ?? now()->addDays(max(1, (int) config('billing.grace_days', 7))),
            'dunning_count' => (int) $subscription->dunning_count + 1,
            'last_dunned_at' => now(),
        ])->save();

        return $subscription;
    }

    public function suspend(Subscription $subscription): Subscription
    {
        $subscription->forceFill([
            'status' => Subscription::STATUS_SUSPENDED,
            'suspended_at' => now(),
        ])->save();

        return $subscription;
    }

    public function expire(Subscription $subscription): Subscription
    {
        $subscription->forceFill([
            'status' => Subscription::STATUS_EXPIRED,
            'suspended_at' => $subscription->suspended_at ?? now(),
        ])->save();

        return $subscription;
    }

    public function reactivate(Subscription $subscription): Subscription
    {
        $end = $subscription->current_period_end;

        if ($end === null || $end->copy()->endOfDay()->isPast()) {
            [$start, $end] = $this->periodFor('month');
            $subscription->current_period_start = $start->toDateString();
            $subscription->current_period_end = $end->toDateString();
        }

        $subscription->forceFill([
            'status' => Subscription::STATUS_ACTIVE,
            'grace_ends_at' => null,
            'suspended_at' => null,
            'cancelled_at' => null,
            'cancel_at_period_end' => false,
            'ends_at' => null,
        ])->save();

        return $subscription;
    }

    public function cancel(Subscription $subscription, bool $atPeriodEnd = true): Subscription
    {
        if (! $atPeriodEnd) {
            return $this->expire($subscription);
        }

        $endsAt = $subscription->current_period_end?->copy()->endOfDay()
            ?? $subscription->trial_ends_at
            ?? now();

        $subscription->forceFill([
            'status' => Subscription::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancel_at_period_end' => true,
            'ends_at' => $endsAt,
        ])->save();

        return $subscription;
    }

    public function resumeCancelled(Subscription $subscription): Subscription
    {
        $end = $subscription->current_period_end;

        if ($end === null || $end->copy()->endOfDay()->isPast()) {
            [$start, $end] = $this->periodFor('month');
            $subscription->current_period_start = $start->toDateString();
            $subscription->current_period_end = $end->toDateString();
        }

        $subscription->forceFill([
            'status' => Subscription::STATUS_ACTIVE,
            'cancelled_at' => null,
            'cancel_at_period_end' => false,
            'ends_at' => null,
        ])->save();

        return $subscription;
    }

    public function extendTrial(Subscription $subscription, int $days): Subscription
    {
        $days = max(1, min(365, $days));
        $base = $subscription->trial_ends_at && $subscription->trial_ends_at->isFuture()
            ? $subscription->trial_ends_at
            : now();
        $trialEndsAt = $base->copy()->addDays($days);

        $subscription->forceFill([
            'status' => Subscription::STATUS_TRIALING,
            'trial_ends_at' => $trialEndsAt,
            'current_period_start' => now()->toDateString(),
            'current_period_end' => $trialEndsAt->toDateString(),
            'grace_ends_at' => null,
            'suspended_at' => null,
            'cancelled_at' => null,
            'ends_at' => null,
            'cancel_at_period_end' => false,
        ])->save();

        return $subscription;
    }

    /**
     * Advance every subscription one day's worth of lifecycle rules. Safe to
     * run repeatedly: each transition moves the row into a new state.
     *
     * @return array{checked:int, past_due:int, expired:int, notices:int}
     */
    public function runLifecycle(bool $notify = true): array
    {
        $stats = ['checked' => 0, 'past_due' => 0, 'expired' => 0, 'notices' => 0];
        $noticeWindow = max(1, (int) config('billing.renewal_notice_days', 3));

        Subscription::withoutGlobalScope('institute')
            ->with(['plan', 'institute'])
            ->chunkById(100, function ($subscriptions) use (&$stats, $notify, $noticeWindow) {
                foreach ($subscriptions as $subscription) {
                    /** @var Subscription $subscription */
                    $stats['checked']++;
                    $now = now();

                    // Trial reminder shortly before the trial ends.
                    if (
                        $notify
                        && $subscription->status === Subscription::STATUS_TRIALING
                        && $subscription->trial_ends_at !== null
                        && $subscription->trial_ends_at->isFuture()
                        && $now->diffInDays($subscription->trial_ends_at, false) <= $noticeWindow
                    ) {
                        $noticeKey = $subscription->trial_ends_at->toDateString();

                        if (($subscription->metadata['trial_notice_for'] ?? null) !== $noticeKey) {
                            $this->notifier->trialEnding($subscription);
                            $subscription->forceFill([
                                'metadata' => array_merge($subscription->metadata ?? [], [
                                    'trial_notice_for' => $noticeKey,
                                ]),
                            ])->save();
                            $stats['notices']++;
                        }
                    }

                    // Renewal reminder shortly before a paid period rolls over.
                    // Cancelled-at-period-end subscriptions get a cancellation
                    // wind-down instead of a renewal nudge.
                    if (
                        $notify
                        && $subscription->status === Subscription::STATUS_ACTIVE
                        && ! $subscription->cancel_at_period_end
                        && $subscription->current_period_end !== null
                        && $subscription->current_period_end->isFuture()
                        && $now->diffInDays($subscription->current_period_end, false) <= $noticeWindow
                    ) {
                        $noticeKey = $subscription->current_period_end->toDateString();

                        if (($subscription->metadata['renewal_notice_for'] ?? null) !== $noticeKey) {
                            $this->notifier->renewalUpcoming($subscription);
                            $subscription->forceFill([
                                'metadata' => array_merge($subscription->metadata ?? [], [
                                    'renewal_notice_for' => $noticeKey,
                                ]),
                            ])->save();
                            $stats['notices']++;
                        }
                    }

                    if ($subscription->status === Subscription::STATUS_TRIALING
                        && $subscription->trial_ends_at !== null
                        && $subscription->trial_ends_at->isPast()) {
                        if ($subscription->grace_ends_at !== null && $subscription->grace_ends_at->isPast()) {
                            $this->expire($subscription);
                            $stats['expired']++;
                            if ($notify) {
                                $this->notifier->subscriptionSuspended($subscription);
                            }
                        } elseif ($subscription->grace_ends_at === null) {
                            $this->markPastDue($subscription);
                            $stats['past_due']++;
                            if ($notify) {
                                $this->notifier->paymentFailed($subscription, 'Your free trial has ended.');
                            }
                        }

                        continue;
                    }

                    if ($subscription->status === Subscription::STATUS_ACTIVE
                        && $subscription->current_period_end !== null
                        && $subscription->current_period_end->copy()->endOfDay()->isPast()) {
                        if ($subscription->cancel_at_period_end) {
                            $this->expire($subscription);
                            $stats['expired']++;
                        } elseif ($subscription->grace_ends_at === null) {
                            $this->markPastDue($subscription);
                            $stats['past_due']++;
                            if ($notify) {
                                $this->notifier->paymentFailed($subscription, 'Your subscription renewal payment was not received.');
                            }
                        } elseif ($subscription->grace_ends_at->isPast()) {
                            $this->expire($subscription);
                            $stats['expired']++;
                            if ($notify) {
                                $this->notifier->subscriptionSuspended($subscription);
                            }
                        }

                        continue;
                    }

                    if ($subscription->status === Subscription::STATUS_PAST_DUE
                        && $subscription->grace_ends_at !== null
                        && $subscription->grace_ends_at->isPast()) {
                        $this->expire($subscription);
                        $stats['expired']++;
                        if ($notify) {
                            $this->notifier->subscriptionSuspended($subscription);
                        }

                        continue;
                    }

                    if ($subscription->status === Subscription::STATUS_CANCELLED
                        && $subscription->ends_at !== null
                        && $subscription->ends_at->isPast()) {
                        $this->expire($subscription);
                        $stats['expired']++;
                    }
                }
            });

        return $stats;
    }

    private function normaliseInterval(string $interval): string
    {
        return $interval === 'year' ? 'year' : 'month';
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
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

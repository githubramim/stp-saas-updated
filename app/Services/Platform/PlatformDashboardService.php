<?php

namespace App\Services\Platform;

use App\Models\DemoRequest;
use App\Models\Institute;
use App\Models\PlatformAuditLog;
use App\Models\PlatformInvoice;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\PlatformPermissions;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * MS6: aggregates the platform dashboard in one place.
 *
 * Every figure is permission-aware: a support operator sees tenant/support
 * health without revenue, while billing and owners see the full money view.
 * Month boundaries are calculated in the display timezone (Asia/Dhaka) and
 * converted back to UTC for the stored timestamps.
 */
class PlatformDashboardService
{
    public function __construct(private readonly SupportMetricsService $support) {}

    /**
     * @return array<string, mixed>
     */
    public function build(User $viewer): array
    {
        $canBilling = PlatformPermissions::allows($viewer, 'platform.billing.view');
        $canSupport = PlatformPermissions::allows($viewer, 'platform.support.view');
        $canAudit = PlatformPermissions::allows($viewer, 'platform.audit.view');
        $canDemoRequests = PlatformPermissions::allows($viewer, 'platform.demo-requests.view');

        $timezone = (string) config('app.display_timezone', 'Asia/Dhaka');
        $today = Carbon::now($timezone);
        $monthStart = $today->copy()->startOfMonth()->utc();
        $monthEnd = $today->copy()->endOfMonth()->utc();
        $lastMonthStart = $today->copy()->subMonthNoOverflow()->startOfMonth()->utc();
        $lastMonthEnd = $today->copy()->subMonthNoOverflow()->endOfMonth()->utc();

        $activeStatuses = [Subscription::STATUS_ACTIVE, Subscription::STATUS_TRIALING];

        $subscriptions = Subscription::withoutGlobalScope('institute')
            ->with('plan')
            ->whereIn('status', $activeStatuses)
            ->get();

        $stats = [
            'tenants' => Institute::count(),
            'tenants_new' => Institute::whereBetween('created_at', [$monthStart, $monthEnd])->count(),
            'active' => $subscriptions->where('status', Subscription::STATUS_ACTIVE)->count(),
            'trialing' => $subscriptions->where('status', Subscription::STATUS_TRIALING)->count(),
            'attention' => Subscription::withoutGlobalScope('institute')
                ->whereIn('status', [
                    Subscription::STATUS_PAST_DUE,
                    Subscription::STATUS_SUSPENDED,
                    Subscription::STATUS_EXPIRED,
                ])
                ->count(),
            'suspended_tenants' => Institute::whereNotNull('suspended_at')->count(),
            'unassigned_tenants' => Institute::whereDoesntHave('subscription')->count(),
        ];

        $billing = null;
        $recentInvoices = collect();
        $topCenters = collect();
        $expiringSoon = collect();
        $byPlan = collect();
        $revenueTrend = [];

        if ($canBilling) {
            $mrr = $subscriptions->sum(function (Subscription $subscription) {
                $monthly = (float) ($subscription->plan?->price ?? 0);

                if (($subscription->metadata['billing_interval'] ?? 'month') === 'year') {
                    $monthly = ($monthly * (int) config('billing.annual_multiplier', 10)) / 12;
                }

                return $monthly;
            });

            $churn = $this->churnMetrics();
            $collectedThisMonth = (float) PlatformInvoice::withoutGlobalScope('institute')
                ->where('status', PlatformInvoice::STATUS_PAID)
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('total');
            $collectedLastMonth = (float) PlatformInvoice::withoutGlobalScope('institute')
                ->where('status', PlatformInvoice::STATUS_PAID)
                ->whereBetween('paid_at', [$lastMonthStart, $lastMonthEnd])
                ->sum('total');

            $outstandingQuery = PlatformInvoice::withoutGlobalScope('institute')->open();
            $overdueQuery = PlatformInvoice::withoutGlobalScope('institute')
                ->open()
                ->whereNotNull('due_at')
                ->where('due_at', '<', now());

            $billing = [
                'mrr' => round($mrr, 2),
                'arr' => round($mrr * 12, 2),
                'collected_this_month' => $collectedThisMonth,
                'collected_last_month' => $collectedLastMonth,
                'collected_delta' => $this->delta($collectedThisMonth, $collectedLastMonth),
                'outstanding' => (float) (clone $outstandingQuery)->sum('total'),
                'outstanding_count' => (clone $outstandingQuery)->count(),
                'overdue_amount' => (float) $overdueQuery->sum('total'),
                'overdue_count' => (int) $overdueQuery->count(),
                'churn_rate' => $churn['rate'],
                'churned' => $churn['churned'],
                'churn_base' => $churn['base'],
                'mrr_by_plan' => $this->mrrByPlan($subscriptions),
                'renewals_14d' => Subscription::withoutGlobalScope('institute')
                    ->whereIn('status', $activeStatuses)
                    ->whereNotNull('ends_at')
                    ->whereBetween('ends_at', [now(), now()->addDays(14)])
                    ->count(),
            ];

            $recentInvoices = PlatformInvoice::withoutGlobalScope('institute')
                ->with(['institute', 'plan'])
                ->latest('id')
                ->limit(6)
                ->get();

            $recentTenants = Institute::query()
                ->with(['subscription.plan', 'owner'])
                ->withCount(['users', 'students', 'branches'])
                ->latest('id')
                ->limit(6)
                ->get();

            $topCenters = Institute::query()
                ->with(['subscription.plan'])
                ->withCount(['students', 'branches'])
                ->withSum([
                    'platformInvoices as collected_total' => fn ($query) => $query
                        ->where('status', PlatformInvoice::STATUS_PAID),
                ], 'total')
                ->orderByDesc('students_count')
                ->limit(5)
                ->get();

            $expiringSoon = $this->expiringSubscriptions();
            $byPlan = $this->planBreakdown($subscriptions);
            $revenueTrend = $this->revenueTrend($today);
        } else {
            $recentTenants = Institute::query()
                ->with(['subscription.plan', 'owner'])
                ->withCount(['users', 'students', 'branches'])
                ->latest('id')
                ->limit(6)
                ->get();
        }

        $supportMetrics = $canSupport ? $this->support->overview() : null;
        $recentTickets = $canSupport
            ? SupportTicket::withoutGlobalScope('institute')
                ->with('institute')
                ->open()
                ->orderByRaw("CASE WHEN priority IN ('urgent','high') THEN 0 ELSE 1 END")
                ->orderByDesc('last_reply_at')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        $demoRequests = $canDemoRequests
            ? [
                'new' => DemoRequest::new()->count(),
                'recent' => DemoRequest::query()->latest('id')->limit(4)->get(),
            ]
            : null;

        $activity = $canAudit
            ? PlatformAuditLog::query()->with('institute')->latest('id')->limit(8)->get()
            : collect();

        return [
            'canBilling' => $canBilling,
            'canSupport' => $canSupport,
            'canAudit' => $canAudit,
            'canDemoRequests' => $canDemoRequests,
            'stats' => $stats,
            'billing' => $billing,
            'supportMetrics' => $supportMetrics,
            'demoRequests' => $demoRequests,
            'activity' => $activity,
            'recentTenants' => $recentTenants,
            'recentInvoices' => $recentInvoices,
            'recentTickets' => $recentTickets,
            'topCenters' => $topCenters,
            'expiringSoon' => $expiringSoon,
            'byPlan' => $byPlan,
            'revenueTrend' => $revenueTrend,
            'today' => $today,
        ];
    }

    /**
     * Trailing 30-day churn: subscriptions cancelled or expired in the window
     * divided by the base of active subscriptions plus those lost.
     *
     * @return array{churned: int, base: int, rate: float}
     */
    private function churnMetrics(): array
    {
        $since = now()->subDays(30);

        $churned = Subscription::withoutGlobalScope('institute')
            ->where(function ($query) use ($since) {
                $query->where(function ($query) use ($since) {
                    $query->whereIn('status', [
                        Subscription::STATUS_CANCELLED,
                        Subscription::STATUS_EXPIRED,
                    ])->where('cancelled_at', '>=', $since);
                })->orWhere(function ($query) use ($since) {
                    $query->where('status', Subscription::STATUS_EXPIRED)
                        ->where('suspended_at', '>=', $since);
                });
            })
            ->count();

        $active = Subscription::withoutGlobalScope('institute')
            ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_TRIALING])
            ->count();

        $base = max(1, $active + $churned);

        return [
            'churned' => $churned,
            'base' => $base,
            'rate' => round($churned / $base * 100, 1),
        ];
    }

    /**
     * Active subscriptions whose trial or paid period ends within two weeks,
     * sorted by the soonest expiry.
     *
     * @return Collection<int, array{subscription: Subscription, ends_at: Carbon}>
     */
    private function expiringSubscriptions(): Collection
    {
        $horizon = now()->addDays(14);

        return Subscription::withoutGlobalScope('institute')
            ->with(['institute', 'plan'])
            ->whereIn('status', [
                Subscription::STATUS_ACTIVE,
                Subscription::STATUS_TRIALING,
                Subscription::STATUS_PAST_DUE,
            ])
            ->get()
            ->map(function (Subscription $subscription) {
                $endsAt = $subscription->status === Subscription::STATUS_TRIALING
                    ? $subscription->trial_ends_at
                    : ($subscription->ends_at ?? $subscription->current_period_end?->copy()->endOfDay());

                return ['subscription' => $subscription, 'ends_at' => $endsAt];
            })
            ->filter(fn (array $row) => $row['ends_at'] !== null
                && $row['ends_at']->isFuture()
                && $row['ends_at']->lessThanOrEqualTo($horizon))
            ->sortBy(fn (array $row) => $row['ends_at']->getTimestamp())
            ->take(8)
            ->values();
    }

    /**
     * @param  Collection<int, Subscription>  $subscriptions
     * @return Collection<string, int>
     */
    private function planBreakdown(Collection $subscriptions): Collection
    {
        return $subscriptions
            ->groupBy(fn (Subscription $subscription) => $subscription->plan?->name ?? 'No plan')
            ->map(fn (Collection $group) => $group->count())
            ->sortDesc();
    }

    /**
     * @param  Collection<int, Subscription>  $subscriptions
     * @return Collection<string, float>
     */
    private function mrrByPlan(Collection $subscriptions): Collection
    {
        return $subscriptions
            ->groupBy(fn (Subscription $subscription) => $subscription->plan?->name ?? 'No plan')
            ->map(function (Collection $group) {
                return round($group->sum(function (Subscription $subscription) {
                    $price = (float) ($subscription->plan?->price ?? 0);

                    return ($subscription->metadata['billing_interval'] ?? 'month') === 'year'
                        ? ($price * (int) config('billing.annual_multiplier', 10)) / 12
                        : $price;
                }), 2);
            })
            ->sortDesc();
    }

    /**
     * Six months of paid invoice totals, bucketed in the display timezone.
     *
     * @return array<int, array{label: string, value: float}>
     */
    private function revenueTrend(Carbon $today): array
    {
        $timezone = (string) config('app.display_timezone', 'Asia/Dhaka');
        $start = $today->copy()->subMonthsNoOverflow(5)->startOfMonth();

        $rows = PlatformInvoice::withoutGlobalScope('institute')
            ->where('status', PlatformInvoice::STATUS_PAID)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $start->copy()->utc())
            ->get(['paid_at', 'total']);

        $totals = $rows->groupBy(fn (PlatformInvoice $invoice) => $invoice->paid_at
            ->copy()
            ->timezone($timezone)
            ->format('Y-m'))
            ->map(fn (Collection $group) => (float) $group->sum('total'));

        $series = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $start->copy()->addMonthsNoOverflow($i);
            $series[] = [
                'label' => $month->format('M'),
                'value' => (float) ($totals[$month->format('Y-m')] ?? 0),
            ];
        }

        return $series;
    }

    private function delta(float $current, float $previous): ?float
    {
        if ($previous <= 0.0) {
            return $current > 0.0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}

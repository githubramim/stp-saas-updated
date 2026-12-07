<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\PlatformInvoice;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Services\Ops\DatabaseBackupService;
use App\Services\Ops\HealthCheckService;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(HealthCheckService $health, DatabaseBackupService $backups): View
    {
        $activeStatuses = [Subscription::STATUS_ACTIVE, Subscription::STATUS_TRIALING];

        $subscriptions = Subscription::withoutGlobalScope('institute')
            ->with('plan')
            ->whereIn('status', $activeStatuses)
            ->get();

        $mrr = $subscriptions->sum(function (Subscription $subscription) {
            $monthly = (float) ($subscription->plan?->price ?? 0);

            if (($subscription->metadata['billing_interval'] ?? 'month') === 'year') {
                $monthly = ($monthly * (int) config('billing.annual_multiplier', 10)) / 12;
            }

            return $monthly;
        });

        $churn = $this->churnMetrics();

        $stats = [
            'tenants' => Institute::count(),
            'active' => Subscription::withoutGlobalScope('institute')
                ->where('status', Subscription::STATUS_ACTIVE)->count(),
            'trialing' => Subscription::withoutGlobalScope('institute')
                ->where('status', Subscription::STATUS_TRIALING)->count(),
            'attention' => Subscription::withoutGlobalScope('institute')
                ->whereIn('status', [
                    Subscription::STATUS_PAST_DUE,
                    Subscription::STATUS_SUSPENDED,
                    Subscription::STATUS_EXPIRED,
                ])->count(),
            'mrr' => round($mrr, 2),
            'arr' => round($mrr * 12, 2),
            'churn_rate' => $churn['rate'],
            'churned' => $churn['churned'],
            'churn_base' => $churn['base'],
            'collected_this_month' => (float) PlatformInvoice::withoutGlobalScope('institute')
                ->where('status', PlatformInvoice::STATUS_PAID)
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total'),
            'outstanding' => (float) PlatformInvoice::withoutGlobalScope('institute')
                ->open()
                ->sum('total'),
            'open_tickets' => SupportTicket::withoutGlobalScope('institute')
                ->open()
                ->count(),
        ];

        $recentTenants = Institute::query()
            ->with(['subscription.plan', 'owner'])
            ->withCount(['users', 'students', 'branches'])
            ->latest('id')
            ->limit(8)
            ->get();

        $recentInvoices = PlatformInvoice::withoutGlobalScope('institute')
            ->with(['institute', 'plan'])
            ->latest('id')
            ->limit(8)
            ->get();

        $recentTickets = SupportTicket::withoutGlobalScope('institute')
            ->with('institute')
            ->open()
            ->orderByDesc('last_reply_at')
            ->latest('id')
            ->limit(5)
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

        $serverHealth = $health->check();
        $backupFiles = $backups->files();
        $openTicketCount = $stats['open_tickets'];

        return view('platform.dashboard', compact(
            'stats',
            'recentTenants',
            'recentInvoices',
            'recentTickets',
            'topCenters',
            'expiringSoon',
            'byPlan',
            'serverHealth',
            'backupFiles',
            'openTicketCount'
        ));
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
     * @return Collection<int, array{subscription: Subscription, ends_at: \Illuminate\Support\Carbon}>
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
}

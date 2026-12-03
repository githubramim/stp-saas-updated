<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\PlatformInvoice;
use App\Models\Subscription;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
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
            'collected_this_month' => (float) PlatformInvoice::withoutGlobalScope('institute')
                ->where('status', PlatformInvoice::STATUS_PAID)
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total'),
            'outstanding' => (float) PlatformInvoice::withoutGlobalScope('institute')
                ->open()
                ->sum('total'),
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

        $byPlan = $this->planBreakdown($subscriptions);

        return view('platform.dashboard', compact(
            'stats',
            'recentTenants',
            'recentInvoices',
            'byPlan'
        ));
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

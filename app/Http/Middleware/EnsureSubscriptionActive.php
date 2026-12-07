<?php

namespace App\Http\Middleware;

use App\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks tenant traffic when the subscription is past its trial + grace period
 * or has been suspended. Billing, profile and auth screens stay reachable so a
 * tenant can always pay and recover their account.
 *
 * Tenants with no subscription at all are legacy/back-office installs and are
 * not blocked; the billing console can attach a plan later.
 */
class EnsureSubscriptionActive
{
    /**
     * Route names that must remain accessible while suspended.
     *
     * @var array<int, string>
     */
    private array $exempt = [
        'billing.*',
        'profile.*',
        'logout',
        'login',
        'register',
        'password.*',
        'verification.*',
        'two-factor.*',
        'platform.*',
        'impersonation.*',
        'support.*',
        'webhooks.*',
        'ui.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isSuperAdmin() || ! $user->institute_id) {
            return $next($request);
        }

        $routeName = (string) $request->route()?->getName();

        foreach ($this->exempt as $pattern) {
            if ($routeName !== '' && $request->routeIs($pattern)) {
                return $next($request);
            }
        }

        $subscription = Subscription::withoutGlobalScope('institute')
            ->where('institute_id', $user->institute_id)
            ->latest('id')
            ->first();

        if (! $subscription || $subscription->allowsAccess()) {
            return $next($request);
        }

        $message = $this->messageFor($subscription);

        if ($request->expectsJson()) {
            abort(402, $message);
        }

        return redirect()
            ->route('billing.index')
            ->with('error', $message);
    }

    private function messageFor(Subscription $subscription): string
    {
        if ($subscription->isSuspended() || $subscription->status === Subscription::STATUS_EXPIRED) {
            return 'Your subscription has expired. Choose a plan and complete payment to restore access.';
        }

        return 'Your trial or billing period has ended. Choose a plan to continue using the platform.';
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\Subscription;
use App\Services\Platform\PlatformSettingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware: ->middleware('plan.feature:finance').
 *
 * Feature flags live on the plan so the platform can move a module between
 * tiers without a deployment. Legacy tenants with no subscription, or plans
 * with no feature list, keep full access.
 */
class EnsurePlanFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();

        if (! $user || $user->isSuperAdmin() || ! $user->institute_id) {
            return $next($request);
        }

        // MS4 platform-wide module toggle. This is checked before the plan so
        // an operator can pull a misbehaving module for every tenant at once.
        if (! app(PlatformSettingService::class)->moduleEnabled($feature)) {
            $label = config('billing.features.'.$feature, ucfirst(str_replace('_', ' ', $feature)));
            $message = __('The :module module is temporarily unavailable. Please try again later.', [
                'module' => $label,
            ]);

            if ($request->expectsJson()) {
                abort(403, $message);
            }

            return redirect()->route('dashboard')->with('error', $message);
        }

        $subscription = Subscription::withoutGlobalScope('institute')
            ->with('plan')
            ->where('institute_id', $user->institute_id)
            ->latest('id')
            ->first();

        $plan = $subscription?->plan;

        if (! $plan || $plan->featureKeys() === []) {
            return $next($request);
        }

        if ($plan->hasFeature($feature)) {
            return $next($request);
        }

        $label = config('billing.features.'.$feature, ucfirst(str_replace('_', ' ', $feature)));
        $message = sprintf(
            'Your %s plan does not include %s. Upgrade your plan to unlock this module.',
            $plan->name,
            strtolower($label)
        );

        if ($request->expectsJson()) {
            abort(403, $message);
        }

        return redirect()
            ->route('billing.plans')
            ->with('error', $message);
    }
}

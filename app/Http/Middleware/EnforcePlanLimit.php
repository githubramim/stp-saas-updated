<?php

namespace App\Http\Middleware;

use App\Services\Billing\PlanLimitService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware: ->middleware('plan.limit:branches').
 *
 * Gives plan limits teeth at the two places that matter: tenant-scoped create
 * endpoints and employee/user provisioning. Super admins bypass limits.
 */
class EnforcePlanLimit
{
    public function __construct(private readonly PlanLimitService $limits) {}

    public function handle(Request $request, Closure $next, string $metric): Response
    {
        $user = $request->user();

        if (! $user || $user->isSuperAdmin() || ! $user->institute) {
            return $next($request);
        }

        if ($this->limits->canAdd($user->institute, $metric)) {
            return $next($request);
        }

        $message = $this->limits->limitMessage($user->institute, $metric);

        if ($request->expectsJson()) {
            abort(403, $message);
        }

        return redirect()
            ->route('billing.plans')
            ->with('error', $message);
    }
}

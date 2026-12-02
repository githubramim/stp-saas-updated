<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Binds the authenticated user's institute for the current request.
 *
 * The database isolation itself lives in App\Models\Concerns\BelongsToInstitute
 * and resolves the tenant at query time, which keeps implicit route-model
 * binding safe. This middleware additionally:
 *
 *  - exposes the tenant through the container for services/jobs,
 *  - namespaces the cache store for the tenant,
 *  - records the tenant in the session for diagnostics.
 *
 * Super admins are never bound to a single tenant so the platform console can
 * work across institutes.
 */
class SetInstituteScope
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            app()->forgetInstance('institute.scope.id');

            return $next($request);
        }

        $instituteId = (int) ($user->institute_id ?? 0);

        if ($instituteId > 0) {
            app()->instance('institute.scope.id', $instituteId);

            // Namespace cache keys per tenant. Safe to set here because the
            // store is normally resolved lazily by the controller.
            $prefix = (string) config('cache.prefix', '');
            $tenantPrefix = 'institute:'.$instituteId.':';

            if (! str_contains($prefix, $tenantPrefix)) {
                config(['cache.prefix' => $tenantPrefix.$prefix]);
            }

            $request->session()->put('institute_id', $instituteId);
        }

        return $next($request);
    }
}

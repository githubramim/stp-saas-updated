<?php

namespace App\Http\Middleware;

use App\Services\Tenancy\TenantDomainService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the inbound Host header to a tenant workspace.
 *
 * A request to "{tenant}.base-domain" (or an assigned custom domain) exposes
 * the resolved institute to views and prevents an authenticated user from
 * silently using another tenant's workspace. Central-domain requests are left
 * untouched, so the marketing site and platform console keep working.
 */
class ResolveTenantDomain
{
    public function __construct(private readonly TenantDomainService $domains) {}

    public function handle(Request $request, Closure $next): Response
    {
        $institute = $this->domains->resolve($request->getHost());

        if ($institute === null) {
            return $next($request);
        }

        app()->instance('tenant.host.institute', $institute);
        View::share('tenantWorkspace', $institute);
        $request->attributes->set('tenant.institute', $institute);

        if (Auth::check()) {
            $user = Auth::user();

            $isPlatformOperator = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();

            if (! $isPlatformOperator && (int) $user->institute_id !== (int) $institute->id) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                abort(403, 'This account does not belong to this workspace. Sign in with a '.$institute->name.' account.');
            }
        }

        return $next($request);
    }
}

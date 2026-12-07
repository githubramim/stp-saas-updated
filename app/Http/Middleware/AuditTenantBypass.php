<?php

namespace App\Http\Middleware;

use App\Services\Platform\PlatformAuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the super-admin tenant bypass auditable.
 *
 * Platform operators can pass every tenant authorization check. That is useful
 * for support, but it must never be silent: whenever an operator uses the
 * tenant application directly (rather than the platform console or a formal
 * impersonation session) we record a security event.
 *
 * The event is throttled per session so a normal browsing session produces one
 * record instead of one per page. Impersonation and console actions already
 * have their own, more specific audit events.
 */
class AuditTenantBypass
{
    private const SESSION_KEY = 'platform_audit.tenant_bypass_logged_at';

    private const WINDOW_MINUTES = 60;

    public function __construct(private readonly PlatformAuditService $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();

        if (! $user?->isSuperAdmin() || ! $user->isPlatformActive()) {
            return $response;
        }

        // The console, impersonation and the auth screens have dedicated
        // events (or are not tenant-data access at all).
        if ($request->routeIs('platform.*', 'impersonation.*')) {
            return $response;
        }

        if ($request->routeIs('login', 'logout', 'register', 'password.*', 'verification.*', 'two-factor.*')) {
            return $response;
        }

        // Only successful or redirecting requests count as real access.
        if (! $response->isSuccessful() && ! $response->isRedirection()) {
            return $response;
        }

        if (! $request->hasSession()) {
            return $response;
        }

        $session = $request->session();
        $last = (int) ($session->get(self::SESSION_KEY) ?? 0);

        if ($last > 0 && now()->timestamp - $last < self::WINDOW_MINUTES * 60) {
            return $response;
        }

        $session->put(self::SESSION_KEY, now()->timestamp);

        $this->audit->authEvent(
            'platform.security.tenant_bypass',
            'Super admin bypassed tenant isolation and accessed the tenant application directly.',
            $user,
            [
                'method' => $request->method(),
                'path' => '/'.ltrim($request->path(), '/'),
            ],
        );

        return $response;
    }
}

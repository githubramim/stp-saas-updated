<?php

namespace App\Http\Middleware;

use App\Models\Institute;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks tenant traffic when the platform has suspended or soft-deleted the
 * tenant itself. This is independent from the subscription lifecycle: a tenant
 * suspended for abuse must not be able to restore access by simply paying.
 *
 * Auth, billing, profile and support remain reachable so the owner can sign in
 * and contact the platform. Platform/impersonation routes are always exempt.
 */
class EnsureTenantActive
{
    /**
     * @var array<int, string>
     */
    private array $exempt = [
        'platform.*',
        'impersonation.*',
        'profile.*',
        'logout',
        'login',
        'register',
        'password.*',
        'verification.*',
        'two-factor.*',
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

        $institute = Institute::withTrashed()->find($user->institute_id);

        if (! $institute) {
            return $next($request);
        }

        if ($institute->trashed()) {
            return $this->deny($request, __('This workspace has been deleted. Contact platform support if you believe this is a mistake.'));
        }

        if ($institute->suspended_at !== null) {
            $reason = trim((string) $institute->suspended_reason);
            $message = __('This workspace is suspended.');

            if ($reason !== '') {
                $message .= ' '.__('Reason: :reason', ['reason' => $reason]);
            }

            return $this->deny($request, $message);
        }

        return $next($request);
    }

    private function deny(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            abort(403, $message);
        }

        return response()->view('errors.tenant-unavailable', ['message' => $message], 403);
    }
}

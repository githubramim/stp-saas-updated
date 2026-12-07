<?php

namespace App\Http\Middleware;

use App\Support\PlatformPermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware: ->middleware('platform.permission:platform.tenants.view').
 *
 * Membership is already enforced by the "platform" middleware. This only
 * narrows the route to operators whose platform role grants the ability.
 * Multiple abilities may be supplied and are treated as "any of".
 */
class EnsurePlatformPermission
{
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        abort_unless(
            PlatformPermissions::any($request->user(), $abilities),
            403,
            'Your platform role does not allow this action.'
        );

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware: ->middleware('permission:accounts.manage').
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        abort_unless(
            Permissions::allows($request->user(), $permission),
            403,
            'You do not have permission to perform this action.'
        );

        return $next($request);
    }
}

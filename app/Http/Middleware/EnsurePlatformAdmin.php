<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The platform console is only for users with the is_super_admin flag. It is
 * deliberately separate from the tenant role matrix because a tenant admin has
 * "*" abilities inside their own institute and must not reach Platform routes.
 */
class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isSuperAdmin() && $user->isPlatformActive(),
            403,
            'Platform administrator access required.'
        );

        return $next($request);
    }
}

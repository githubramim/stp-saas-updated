<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirect plain HTTP traffic to HTTPS in production.
 *
 * Behind a load balancer the trusted-proxy headers are honoured by Laravel's
 * TrustProxies middleware (registered in bootstrap/app.php), so an internal
 * http:// hop does not cause a redirect loop.
 */
class ForceHttps
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && ! $request->secure()) {
            return redirect()->secure($request->getRequestUri());
        }

        return $next($request);
    }
}

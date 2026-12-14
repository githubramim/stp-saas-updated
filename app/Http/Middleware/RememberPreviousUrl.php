<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the previous URL accurate for pages that are opened with an
 * asynchronous (fetch/XHR) navigation.
 *
 * Laravel only records the "previous URL" for plain, non-AJAX GET requests.
 * Some browsers and in-app toolbars load pages with an XHR-style request
 * instead, which leaves `back()` (and therefore validation redirects) pointing
 * at whatever page was loaded last time - usually the dashboard. Form
 * submissions then look like they "jump" to the dashboard and inline
 * validation errors disappear.
 *
 * This middleware records the URL for any HTML GET response, including AJAX
 * navigations, while ignoring JSON endpoints, file downloads and prefetches.
 */
class RememberPreviousUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            $request->isMethod('GET')
            && $request->route()
            && ! $request->prefetch()
            && ! $request->isPrecognitive()
            && ! $request->wantsJson()
            && $response instanceof Response
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
        ) {
            $session = $request->session();

            $session->setPreviousUrl($request->fullUrl());

            if (method_exists($session, 'setPreviousRoute')) {
                $session->setPreviousRoute($request->route()->getName());
            }
        }

        return $response;
    }
}

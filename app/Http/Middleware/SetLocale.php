<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the locale chosen in the UI (session) to every web request.
 *
 * Translation files live in lang/{en,bn}. Unknown locales fall back to the
 * configured application locale so a tampered session cannot break rendering.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $available = array_keys((array) config('app.available_locales', ['en' => 'English']));
        $locale = (string) $request->session()->get('locale', config('app.locale'));

        if (! in_array($locale, $available, true)) {
            $locale = (string) config('app.locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}

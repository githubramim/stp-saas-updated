<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Platform\PlatformAuditService;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(private readonly PlatformAuditService $audit) {}

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        try {
            $request->authenticate();
        } catch (ValidationException $exception) {
            $this->recordFailedLogin($request);

            throw $exception;
        }

        $user = $request->user();

        if (TwoFactor::isRequiredFor($user)) {
            // Do not establish the authenticated session yet. Keep a short-lived
            // pending marker and email a code; the challenge controller finishes
            // the login only after the code is verified.
            $request->session()->regenerate();
            $request->session()->put('two_factor.user_id', $user->id);
            $request->session()->put(
                'two_factor.expires_at',
                now()->addMinutes((int) config('security.two_factor.challenge_ttl_minutes', 10))->timestamp
            );

            TwoFactor::issueCode($user);

            Auth::logout();

            return redirect()->route('two-factor.challenge');
        }

        $request->session()->regenerate();

        if ($user->isSuperAdmin()) {
            $this->audit->authEvent(
                'platform.auth.login',
                'Platform operator signed in.',
                $user,
                ['two_factor' => false],
            );
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user?->isSuperAdmin()) {
            $this->audit->authEvent(
                'platform.auth.logout',
                'Platform operator signed out.',
                $user,
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Record a failed sign-in only when the attempted account is a platform
     * operator. Tenant sign-in failures are handled by the tenant auth layer and
     * must not flood the platform audit trail.
     */
    private function recordFailedLogin(Request $request): void
    {
        $email = strtolower(trim((string) $request->input('email')));

        if ($email === '') {
            return;
        }

        $user = User::withoutGlobalScope('institute')
            ->where('email', $email)
            ->first();

        if (! $user?->isSuperAdmin()) {
            return;
        }

        $this->audit->authEvent(
            'platform.auth.login_failed',
            'Platform operator sign-in failed.',
            $user,
            ['email' => $email, 'reason' => 'invalid_credentials'],
            $email,
        );
    }
}

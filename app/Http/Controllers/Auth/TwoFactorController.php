<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Platform\PlatformAuditService;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class TwoFactorController extends Controller
{
    public function __construct(private readonly PlatformAuditService $audit) {}

    public function show(Request $request): RedirectResponse|View
    {
        if (Auth::check() && ! $request->session()->has('two_factor.user_id')) {
            return redirect()->route('dashboard', absolute: false);
        }

        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge', ['email' => $user->email]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:'.(int) config('security.two_factor.code_length', 6)],
        ]);

        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        if ((int) $request->session()->get('two_factor.expires_at', 0) < now()->timestamp) {
            $this->forgetPending($request);
            TwoFactor::clear($user);

            if ($user->isSuperAdmin()) {
                $this->audit->authEvent(
                    'platform.auth.two_factor_expired',
                    'Platform operator two-factor challenge expired.',
                    $user,
                );
            }

            return redirect()->route('login')->with('status', 'Verification expired. Please sign in again.');
        }

        if (! TwoFactor::verify($user, (string) $request->input('code'))) {
            if ($user->isSuperAdmin()) {
                $this->audit->authEvent(
                    'platform.auth.two_factor_failed',
                    'Platform operator two-factor verification failed.',
                    $user,
                    ['reason' => 'invalid_code'],
                );
            }

            return back()->withErrors(['code' => 'The verification code is invalid or has expired.']);
        }

        Auth::login($user);
        $this->forgetPending($request);
        $request->session()->regenerate();

        if ($user->isSuperAdmin()) {
            $this->audit->authEvent(
                'platform.auth.login',
                'Platform operator signed in.',
                $user,
                ['two_factor' => true],
            );
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        TwoFactor::issueCode($user);
        $request->session()->put(
            'two_factor.expires_at',
            now()->addMinutes((int) config('security.two_factor.challenge_ttl_minutes', 10))->timestamp
        );

        return back()->with('status', 'A new verification code has been sent.');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('two_factor.user_id');

        return $id ? User::find($id) : null;
    }

    private function forgetPending(Request $request): void
    {
        $request->session()->forget(['two_factor.user_id', 'two_factor.expires_at']);
    }
}

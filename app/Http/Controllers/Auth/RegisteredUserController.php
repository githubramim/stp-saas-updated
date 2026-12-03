<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Onboarding\TenantProvisioner;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, TenantProvisioner $provisioner): RedirectResponse
    {
        $request->validate([
            'institute_name' => ['required', 'string', 'max:255'],
            'institute_code' => ['required', 'string', 'max:50', 'unique:institutes,code'],
            'mobile' => ['required', 'string', 'max:20'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'admin_name' => ['required', 'string', 'max:255'],
            'terms' => ['accepted'],
        ]);

        // Provision the tenant, its first branch, finance defaults, owner and
        // trial atomically so a failure never leaves an orphan institute.
        $result = $provisioner->provision([
            'institute_name' => $request->institute_name,
            'institute_code' => $request->institute_code,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'password' => $request->password,
            'admin_name' => $request->admin_name,
            'terms_accepted' => $request->boolean('terms'),
        ]);

        $user = $result['owner'];

        // The Registered event triggers the signed verification email.
        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}

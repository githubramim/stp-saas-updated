<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'institute_name' => ['required', 'string', 'max:255'],
            'institute_code' => ['required', 'string', 'max:50', 'unique:institutes,code'],
            'mobile' => ['required', 'string', 'max:20'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'admin_name' => ['required', 'string', 'max:255'],
        ]);

        // Provision the tenant, its first branch and owner atomically so a
        // failure never leaves an orphan institute without an administrator.
        $user = DB::transaction(function () use ($request) {
            $institute = Institute::create([
                'name' => $request->institute_name,
                'code' => strtoupper($request->institute_code),
                'mobile' => $request->mobile,
                'email' => $request->email,
                'status' => 'active',
            ]);

            $branch = Branch::create([
                'institute_id' => $institute->id,
                'name' => 'Branch 1',
                'status' => 'active',
            ]);

            // Tenancy and privilege columns are intentionally not mass
            // assignable; these values are server-derived and trusted.
            $user = User::create([
                'name' => $request->admin_name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->mobile,
            ]);

            $user->institute_id = $institute->id;
            $user->branch_id = $branch->id;
            $user->role = 'admin';
            $user->save();

            // Every new tenant starts on a time-boxed trial of the entry plan.
            // If plans have not been seeded yet, registration still succeeds;
            // the billing console can attach a plan later.
            $plan = Plan::where('code', 'starter')->where('is_active', true)->first();

            if ($plan) {
                $trialEndsAt = now()->addDays($plan->trial_days);

                Subscription::create([
                    'institute_id' => $institute->id,
                    'plan_id' => $plan->id,
                    'status' => Subscription::STATUS_TRIALING,
                    'current_period_start' => now()->toDateString(),
                    'current_period_end' => $trialEndsAt->toDateString(),
                    'trial_ends_at' => $trialEndsAt,
                ]);
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}

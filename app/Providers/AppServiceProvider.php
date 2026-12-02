<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Hard production defaults: no stack traces in responses, no http://
        // asset/route URLs even if the deployment env file is misconfigured.
        if ($this->app->environment('production')) {
            config(['app.debug' => false]);
            URL::forceScheme('https');
        }

        // The platform operator flag finally does something: a super admin
        // passes every authorization check in every tenant.
        Gate::before(function (User $user, string $ability) {
            return $user->isSuperAdmin() ? true : null;
        });

        // Define one gate per configured ability so Blade/@can and policies
        // can use the same matrix as the "permission" middleware.
        $abilities = collect(config('permissions.abilities', []))
            ->merge(collect(config('permissions.roles', []))->flatten())
            ->reject(fn ($ability) => $ability === '*')
            ->unique();

        foreach ($abilities as $ability) {
            Gate::define($ability, fn (User $user) => Permissions::allows($user, $ability));
        }
    }
}

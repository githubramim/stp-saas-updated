<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Platform\PlatformSettingService;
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
        // One cached settings map per request/process.
        $this->app->singleton(PlatformSettingService::class);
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

        // MS4: overlay database-backed platform settings onto config so the
        // rest of the application keeps reading config() while operators can
        // change billing, security, retention, limits and module toggles.
        //
        // Boot must survive a fresh install (no table yet) or a DB outage.
        // Skipped under PHPUnit: resolving the DB connection this early would
        // pin a connection opened before a test can adjust its configuration
        // (TenantIsolationTest disables SQLite foreign keys in setUpTraits).
        // The service still applies overrides explicitly on every write.
        if (! $this->app->runningUnitTests()) {
            try {
                $this->app->make(PlatformSettingService::class)->applyToConfig();
            } catch (\Throwable) {
                // Code defaults remain in effect.
            }
        }

        // The platform operator flag finally does something: an active super
        // admin passes every authorization check in every tenant. Suspended
        // operators fall through to the normal role matrix so revoking console
        // access also revokes the cross-tenant bypass.
        Gate::before(function (User $user, string $ability) {
            return $user->isSuperAdmin() && $user->isPlatformActive() ? true : null;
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

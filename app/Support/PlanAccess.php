<?php

namespace App\Support;

use App\Models\User;
use App\Services\Billing\PlanLimitService;

/**
 * Read-only plan feature checks for Blade chrome (sidebar, top bar, dashboard)
 * so navigation matches the routes guarded by the `plan.feature` middleware.
 *
 * A null feature list means unrestricted: platform operators, legacy tenants
 * with no subscription and plans created before feature flags existed keep
 * seeing every module.
 */
class PlanAccess
{
    public static function featureKeys(?User $user): ?array
    {
        if (! $user || ! $user->institute_id || $user->isSuperAdmin()) {
            return null;
        }

        return app(PlanLimitService::class)->featureKeys($user->institute);
    }

    public static function allows(?User $user, string $feature): bool
    {
        $keys = self::featureKeys($user);

        return $keys === null || in_array($feature, $keys, true);
    }
}

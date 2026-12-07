<?php

namespace App\Support;

use App\Models\User;

/**
 * Tiny role/ability resolver backed by config/permissions.php.
 *
 * Super admins always pass (platform operators). Unknown roles pass nothing.
 * Use this instead of ad-hoc `$user->isTrainer()` checks for new code; it keeps
 * the role matrix in one auditable place.
 */
class Permissions
{
    public static function allows(?User $user, string $ability): bool
    {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return ! method_exists($user, 'isPlatformActive') || $user->isPlatformActive();
        }

        $abilities = self::abilitiesFor($user);

        return in_array('*', $abilities, true)
            || in_array($ability, $abilities, true);
    }

    public static function denies(?User $user, string $ability): bool
    {
        return ! self::allows($user, $ability);
    }

    public static function any(?User $user, array $abilities): bool
    {
        foreach ($abilities as $ability) {
            if (self::allows($user, $ability)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public static function abilitiesFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $role = (string) ($user->role ?: 'staff');

        $abilities = config('permissions.roles.'.$role, []);

        return is_array($abilities) ? $abilities : [];
    }
}

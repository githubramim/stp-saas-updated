<?php

namespace App\Support;

use App\Models\User;

/**
 * Resolves platform-console abilities from config/platform_permissions.php.
 *
 * Platform membership is still the is_super_admin flag. The platform_role then
 * narrows what that operator may do. Missing roles are treated as "owner" for
 * backwards compatibility; unknown roles resolve to no abilities at all.
 */
class PlatformPermissions
{
    public const DEFAULT_ROLE = 'owner';

    public static function allows(?User $user, string $ability): bool
    {
        $role = self::roleFor($user);

        if ($role === null) {
            return false;
        }

        $abilities = self::abilitiesForRole($role);

        return in_array('*', $abilities, true)
            || in_array($ability, $abilities, true);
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

    public static function roleFor(?User $user): ?string
    {
        if (! $user || ! $user->isSuperAdmin() || ! $user->isPlatformActive()) {
            return null;
        }

        $role = $user->platformRole();

        $roles = (array) config('platform_permissions.roles', []);

        if (! array_key_exists($role, $roles)) {
            return null;
        }

        return $role;
    }

    /**
     * @return array<int, string>
     */
    public static function abilitiesForRole(string $role): array
    {
        $abilities = config('platform_permissions.roles.'.$role, []);

        return is_array($abilities) ? $abilities : [];
    }

    /**
     * @return array<int, string>
     */
    public static function abilities(?User $user): array
    {
        $role = self::roleFor($user);

        return $role === null ? [] : self::abilitiesForRole($role);
    }
}

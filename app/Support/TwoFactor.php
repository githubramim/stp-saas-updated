<?php

namespace App\Support;

use App\Mail\TwoFactorCode;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Dependency-free email 2FA for privileged accounts.
 *
 * The code is hashed in the cache (never stored in plain text), expires after
 * a short TTL, and is deleted as soon as it is accepted.
 */
class TwoFactor
{
    public static function isRequiredFor(?User $user): bool
    {
        if (! $user || ! config('security.two_factor.enabled', true)) {
            return false;
        }

        return $user->isSuperAdmin()
            || in_array((string) $user->role, (array) config('security.two_factor.roles', ['admin']), true);
    }

    /**
     * Generate, cache and email a new one-time code.
     */
    public static function issueCode(User $user): string
    {
        $length = (int) config('security.two_factor.code_length', 6);
        $max = (10 ** $length) - 1;
        $code = str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);

        Cache::put(
            self::cacheKey($user),
            Hash::make($code),
            now()->addMinutes((int) config('security.two_factor.ttl_minutes', 5))
        );

        Mail::to($user->email)->send(new TwoFactorCode($code));

        return $code;
    }

    public static function verify(User $user, string $code): bool
    {
        $hashed = Cache::get(self::cacheKey($user));

        if (! is_string($hashed) || ! Hash::check($code, $hashed)) {
            return false;
        }

        Cache::forget(self::cacheKey($user));

        return true;
    }

    public static function clear(User $user): void
    {
        Cache::forget(self::cacheKey($user));
    }

    private static function cacheKey(User $user): string
    {
        return 'two-factor:code:'.$user->id;
    }
}

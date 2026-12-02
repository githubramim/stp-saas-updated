<?php

namespace App\Support;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Support\Facades\Auth;

/**
 * Small, dependency-free tenant context used across the SaaS features.
 *
 * It centralises the three places where a shared application can leak or
 * collide tenant data besides database rows:
 *
 *  - object storage paths  -> path('invoices/1.pdf')
 *  - cache keys            -> cacheKey('dashboard.stats')
 *  - queued jobs           -> runAs() / bound 'institute.scope.id'
 *
 * Database isolation lives in BelongsToInstitute.
 */
class TenantContext
{
    public static function id(): ?int
    {
        if (app()->bound('institute.scope.id')) {
            $bound = (int) app('institute.scope.id');

            return $bound > 0 ? $bound : null;
        }

        $user = Auth::user();

        if (! $user || (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())) {
            return null;
        }

        $id = (int) ($user->institute_id ?? 0);

        return $id > 0 ? $id : null;
    }

    public static function isBound(): bool
    {
        return app()->bound('institute.scope.id') && (int) app('institute.scope.id') > 0;
    }

    /**
     * Prefix a storage path so uploads of different institutes never collide
     * or become guessable. Callers keep using the returned path as usual.
     */
    public static function path(string $path = ''): string
    {
        $path = ltrim($path, '/');
        $id = self::id();

        if ($id === null) {
            return $path;
        }

        return 'institutes/'.$id.($path === '' ? '' : '/'.$path);
    }

    /**
     * Namespace a cache key for the active tenant.
     */
    public static function cacheKey(string $key): string
    {
        $id = self::id();

        return $id === null ? $key : 'institute:'.$id.':'.$key;
    }

    /**
     * Run a callback with an explicit tenant bound. Used by queued jobs and by
     * the platform console when impersonating a tenant. Always restores the
     * previous binding, even when the callback throws.
     *
     * @template T
     *
     * @param  callable():T  $callback
     * @return T
     */
    public static function runAs(?int $instituteId, callable $callback)
    {
        $had = app()->bound('institute.scope.id');
        $previous = $had ? app('institute.scope.id') : null;

        $instituteId = (int) $instituteId;

        if ($instituteId > 0) {
            app()->instance('institute.scope.id', $instituteId);
        } else {
            app()->forgetInstance('institute.scope.id');
        }

        try {
            return $callback();
        } finally {
            if ($had) {
                app()->instance('institute.scope.id', $previous);
            } else {
                app()->forgetInstance('institute.scope.id');
            }
        }
    }

    /**
     * Models that are tenant scoped (used by diagnostics/health checks).
     *
     * @param  class-string  $model
     */
    public static function scopes(string $model): bool
    {
        return in_array(BelongsToInstitute::class, class_uses_recursive($model), true);
    }
}

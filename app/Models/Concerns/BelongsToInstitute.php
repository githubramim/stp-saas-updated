<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Institute (tenant) data isolation.
 *
 * Registers a global scope named "institute" that restricts every query of the
 * model to the institute of the authenticated user. Platform super admins are
 * intentionally exempt so the platform console can see every tenant.
 *
 * The scope resolves the tenant at query time (not at boot time) so it is safe
 * for route-model binding: by the time a bound model is resolved the session is
 * started and Auth::user() is available. Console commands and public traffic
 * (which have no authenticated institute user) run without the scope exactly
 * like the existing "branch" scope.
 *
 * Models that own an `institute_id` column are filtered directly. Models that
 * inherit their tenant from a parent define `instituteRelations()` as an array
 * of [relation path, qualified institute column] pairs, for example:
 *
 *     protected function instituteRelations(): array
 *     {
 *         return [
 *             ['exam', 'exams.institute_id'],
 *         ];
 *     }
 *
 * A tenant model with neither an institute column nor a relation path fails
 * closed (matches no rows) instead of leaking every tenant's rows.
 *
 * Writes are guarded as well: creating a row auto-fills the active institute
 * and rejects an explicit foreign institute_id, while updates may not move a
 * row into another tenant or attach a child to a foreign parent.
 *
 * Tables that intentionally hold shared/global rows (e.g. grade scales with a
 * NULL institute_id) opt in with `instituteScopeAllowsGlobal()` returning true.
 *
 * Bypass reads anywhere with: Model::withoutGlobalScope('institute')
 */
trait BelongsToInstitute
{
    /** @var array<string, bool> */
    private static array $instituteColumnCache = [];

    /**
     * Prevents Auth::user() recursion: resolving the authenticated user issues
     * a query on the users table, which would otherwise re-enter this scope.
     */
    private static bool $resolvingInstituteScope = false;

    public static function bootBelongsToInstitute(): void
    {
        static::addGlobalScope('institute', function (Builder $builder) {
            $instituteId = static::resolveInstituteScopeId();

            if ($instituteId === 0) {
                // Guest/console/super-admin traffic is intentionally unscoped.
                return;
            }

            if ($instituteId < 0) {
                // An authenticated non-super-admin without an institute is an
                // invalid tenant identity; show it nothing rather than every
                // tenant.
                $builder->whereRaw('1 = 0');

                return;
            }

            $model = $builder->getModel();

            if (static::hasInstituteColumn($model)) {
                $column = $model->qualifyColumn('institute_id');

                if (method_exists($model, 'instituteScopeAllowsGlobal') && $model->instituteScopeAllowsGlobal()) {
                    $builder->where(function (Builder $query) use ($column, $instituteId) {
                        $query->where($column, $instituteId)->orWhereNull($column);
                    });

                    return;
                }

                $builder->where($column, $instituteId);

                return;
            }

            $relations = method_exists($model, 'instituteRelations')
                ? $model->instituteRelations()
                : [];

            if ($relations === []) {
                // Fail closed: an unconfigured tenant model must never leak.
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where(function (Builder $query) use ($relations, $instituteId) {
                foreach ($relations as $index => [$path, $column]) {
                    $callback = fn (Builder $related) => $related->where($column, $instituteId);

                    if ($index === 0) {
                        $query->whereHas($path, $callback);
                    } else {
                        $query->orWhereHas($path, $callback);
                    }
                }
            });
        });

        static::creating(fn (Model $model) => static::guardInstituteWrite($model, true));
        static::updating(fn (Model $model) => static::guardInstituteWrite($model, false));
    }

    /**
     * The tenant id the current query should be limited to.
     *
     * An explicit container binding wins (used by impersonation and queued
     * jobs). Otherwise the authenticated user's institute is used unless that
     * user is a platform super admin.
     */
    public static function resolveInstituteScopeId(): int
    {
        if (app()->bound('institute.scope.id')) {
            return (int) app('institute.scope.id');
        }

        if (static::$resolvingInstituteScope) {
            return 0;
        }

        static::$resolvingInstituteScope = true;

        try {
            $user = Auth::user();

            if (! $user) {
                return 0;
            }

            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                return 0;
            }

            $instituteId = (int) ($user->institute_id ?? 0);

            return $instituteId > 0 ? $instituteId : -1;
        } finally {
            static::$resolvingInstituteScope = false;
        }
    }

    /**
     * Explicit escape hatch for trusted cross-tenant/platform queries.
     */
    public static function acrossInstitutes(): Builder
    {
        return static::withoutGlobalScope('institute');
    }

    private static function hasInstituteColumn(Model $model): bool
    {
        $cacheKey = $model->getConnectionName().'|'.$model->getTable();

        if (! array_key_exists($cacheKey, self::$instituteColumnCache)) {
            self::$instituteColumnCache[$cacheKey] = $model->getConnection()
                ->getSchemaBuilder()
                ->hasColumn($model->getTable(), 'institute_id');
        }

        return self::$instituteColumnCache[$cacheKey];
    }

    /**
     * Reject writes that would cross a tenant boundary and fill the tenant on
     * creates so callers cannot accidentally create orphan rows.
     */
    private static function guardInstituteWrite(Model $model, bool $creating): void
    {
        $instituteId = static::resolveInstituteScopeId();

        if ($instituteId === 0) {
            return;
        }

        if ($instituteId < 0) {
            throw new LogicException(sprintf(
                'Blocked tenant write on [%s]: the authenticated user has no institute.',
                $model::class
            ));
        }

        if (static::hasInstituteColumn($model)) {
            $current = $model->getAttribute('institute_id');

            if ($creating && $current === null) {
                $model->setAttribute('institute_id', $instituteId);

                return;
            }

            if (! $creating) {
                $original = $model->getOriginal('institute_id');

                if ($original !== null && (int) $original !== $instituteId) {
                    throw new LogicException(sprintf(
                        'Blocked cross-tenant update on [%s]: the row belongs to institute [%s].',
                        $model::class,
                        $original
                    ));
                }
            }

            if ($current !== null && (int) $current !== $instituteId) {
                throw new LogicException(sprintf(
                    'Blocked cross-tenant write on [%s]: institute_id [%s] does not match the active institute [%s].',
                    $model::class,
                    $current,
                    $instituteId
                ));
            }

            return;
        }

        static::guardInstituteRelations($model, $creating);
    }

    /**
     * Child models inherit tenancy from a parent. Verify that every populated
     * parent reference still belongs to the active institute.
     */
    private static function guardInstituteRelations(Model $model, bool $creating): void
    {
        $relations = method_exists($model, 'instituteRelations')
            ? $model->instituteRelations()
            : [];

        if ($relations === []) {
            throw new LogicException(sprintf(
                'Tenant model [%s] has no institute_id column and does not define instituteRelations().',
                $model::class
            ));
        }

        foreach ($relations as [$path, $column]) {
            $name = explode('.', $path)[0];

            if (! method_exists($model, $name)) {
                continue;
            }

            $relation = $model->{$name}();

            if (! $relation instanceof BelongsTo) {
                continue;
            }

            $foreignKey = $relation->getForeignKeyName();

            if (! $creating && ! $model->isDirty($foreignKey)) {
                continue;
            }

            $value = $model->getAttribute($foreignKey);

            if ($value === null) {
                continue;
            }

            $exists = $relation->getRelated()
                ->newQuery()
                ->whereKey($value)
                ->exists();

            if (! $exists) {
                throw new LogicException(sprintf(
                    'Blocked cross-tenant write on [%s]: related [%s] row [%s] is not in the active institute.',
                    $model::class,
                    $name,
                    $value
                ));
            }
        }
    }
}

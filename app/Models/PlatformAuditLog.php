<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only platform audit trail.
 *
 * The model refuses updates and deletes; the only supported removal is the
 * retention prune command, which deliberately uses the query builder so it
 * bypasses these guards. Actor name/email/role are copied onto the row so the
 * record remains readable even if the operator account is later removed.
 */
class PlatformAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_id', 'actor_name', 'actor_email', 'actor_role',
        'institute_id', 'target_type', 'target_id',
        'action', 'description', 'old_values', 'new_values',
        'ip_address', 'user_agent', 'request_id',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Platform audit rows are immutable and cannot be updated.');
        });

        static::deleting(function (): never {
            throw new LogicException('Platform audit rows are immutable and cannot be deleted.');
        });
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function institute(): BelongsTo
    {
        // Audit rows are readable while a tenant is soft-deleted and during the
        // retention window, so include trashed tenants in the relation.
        return $this->belongsTo(Institute::class, 'institute_id')->withTrashed();
    }

    /**
     * The presentation category for this action (authentication, tenants,
     * billing, and so on). Mapping lives in config/platform_audit.php.
     */
    public function category(): string
    {
        foreach ((array) config('platform_audit.categories', []) as $key => $meta) {
            foreach ((array) ($meta['prefixes'] ?? []) as $prefix) {
                if ($prefix !== '' && str_starts_with($this->action, (string) $prefix)) {
                    return $key;
                }
            }
        }

        return 'other';
    }

    /**
     * A human-readable action label. Unknown actions fall back to a headline
     * version of the technical key so new audit events are still readable.
     */
    public function actionLabel(): string
    {
        $label = config('platform_audit.actions.'.$this->action);

        if (is_string($label) && $label !== '') {
            return $label;
        }

        return ucfirst(str_replace(['.', '_'], ' ', $this->action));
    }
}

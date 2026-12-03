<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A point-in-time metered value for a tenant (students, branches, users,
 * storage, SMS, ...). Used for plan-limit checks and future overage billing.
 *
 * Snapshot metrics (students/branches/users/storage_mb) are written by the
 * scheduled usage command. SMS rows are incremental consumption events, so a
 * month's sum is the number of messages sent.
 */
class UsageRecord extends Model
{
    use BelongsToInstitute;

    public const METRIC_STUDENTS = 'students';

    public const METRIC_BRANCHES = 'branches';

    public const METRIC_USERS = 'users';

    public const METRIC_STORAGE_MB = 'storage_mb';

    public const METRIC_SMS = 'sms';

    protected $fillable = [
        'institute_id', 'subscription_id', 'metric', 'value', 'recorded_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'recorded_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function scopeSince(Builder $query, $date): Builder
    {
        return $query->where('recorded_at', '>=', $date);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A message the platform team broadcasts to tenants.
 *
 * Publishing snapshots the audience into platform_announcement_deliveries so a
 * later plan change cannot retroactively hide a message from a tenant, and the
 * tenant inbox can show per-tenant read state.
 */
class PlatformAnnouncement extends Model
{
    public const SEVERITY_INFO = 'info';

    public const SEVERITY_SUCCESS = 'success';

    public const SEVERITY_WARNING = 'warning';

    public const SEVERITY_CRITICAL = 'critical';

    public const SEVERITIES = [
        self::SEVERITY_INFO,
        self::SEVERITY_SUCCESS,
        self::SEVERITY_WARNING,
        self::SEVERITY_CRITICAL,
    ];

    public const AUDIENCE_ALL = 'all';

    public const AUDIENCE_ACTIVE = 'active';

    public const AUDIENCE_TRIALING = 'trialing';

    public const AUDIENCE_AT_RISK = 'at_risk';

    public const AUDIENCE_PLAN = 'plan';

    public const AUDIENCES = [
        self::AUDIENCE_ALL,
        self::AUDIENCE_ACTIVE,
        self::AUDIENCE_TRIALING,
        self::AUDIENCE_AT_RISK,
        self::AUDIENCE_PLAN,
    ];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
        self::STATUS_ARCHIVED,
    ];

    protected $fillable = [
        'title', 'body', 'severity', 'audience', 'plan_id', 'status',
        'publish_at', 'expires_at', 'published_at', 'archived_at',
        'recipients_count', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'publish_at' => 'datetime',
            'expires_at' => 'datetime',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
            'recipients_count' => 'integer',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(PlatformAnnouncementDelivery::class, 'announcement_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where(function (Builder $query) {
                $query->whereNull('publish_at')->orWhere('publish_at', '<=', now());
            })
            ->where(function (Builder $query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            });
    }

    public function isLive(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && ($this->publish_at === null || $this->publish_at->isPast())
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public static function severityLabelFor(?string $severity): string
    {
        return match ($severity) {
            self::SEVERITY_SUCCESS => 'Good news',
            self::SEVERITY_WARNING => 'Important',
            self::SEVERITY_CRITICAL => 'Critical',
            default => 'Information',
        };
    }

    public function severityLabel(): string
    {
        return self::severityLabelFor($this->severity);
    }

    public function severityTone(): string
    {
        return match ($this->severity) {
            self::SEVERITY_SUCCESS => 'emerald',
            self::SEVERITY_WARNING => 'amber',
            self::SEVERITY_CRITICAL => 'rose',
            default => 'sky',
        };
    }

    public function audienceLabel(): string
    {
        return match ($this->audience) {
            self::AUDIENCE_ACTIVE => __('Active subscribers'),
            self::AUDIENCE_TRIALING => __('Trials'),
            self::AUDIENCE_AT_RISK => __('At-risk accounts'),
            self::AUDIENCE_PLAN => __('Plan: :name', ['name' => $this->plan?->name ?? __('Unknown')]),
            default => __('All tenants'),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_ARCHIVED => 'Archived',
            default => 'Draft',
        };
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'emerald',
            self::STATUS_ARCHIVED => 'slate',
            default => 'amber',
        };
    }
}

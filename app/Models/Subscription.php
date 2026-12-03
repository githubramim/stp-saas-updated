<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use BelongsToInstitute;

    public const STATUS_TRIALING = 'trialing';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAST_DUE = 'past_due';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'institute_id', 'plan_id', 'status', 'gateway', 'gateway_subscription_id',
        'payment_method', 'current_period_start', 'current_period_end',
        'trial_ends_at', 'grace_ends_at', 'suspended_at', 'last_dunned_at',
        'dunning_count', 'cancelled_at', 'ends_at', 'cancel_at_period_end', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'current_period_start' => 'date',
            'current_period_end' => 'date',
            'trial_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_dunned_at' => 'datetime',
            'dunning_count' => 'integer',
            'cancelled_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancel_at_period_end' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(PlatformInvoice::class);
    }

    public function usageRecords(): HasMany
    {
        return $this->hasMany(UsageRecord::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_TRIALING, self::STATUS_ACTIVE]);
    }

    /**
     * Subscriptions that should still be able to use the product. This is the
     * single source of truth used by EnsureSubscriptionActive middleware.
     */
    public function allowsAccess(): bool
    {
        if ($this->suspended_at !== null || $this->status === self::STATUS_SUSPENDED) {
            return false;
        }

        return match ($this->status) {
            self::STATUS_ACTIVE => $this->periodStillCoversAccess(),
            self::STATUS_TRIALING => $this->onTrial() || $this->inGracePeriod(),
            self::STATUS_PAST_DUE => $this->inGracePeriod(),
            self::STATUS_CANCELLED => $this->ends_at !== null && $this->ends_at->isFuture(),
            default => false,
        };
    }

    public function onTrial(): bool
    {
        return $this->status === self::STATUS_TRIALING
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isFuture();
    }

    public function inGracePeriod(): bool
    {
        return $this->grace_ends_at !== null && $this->grace_ends_at->isFuture();
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null || $this->status === self::STATUS_SUSPENDED;
    }

    public function isDelinquent(): bool
    {
        return in_array($this->status, [
            self::STATUS_PAST_DUE,
            self::STATUS_EXPIRED,
            self::STATUS_SUSPENDED,
        ], true);
    }

    public function trialDaysLeft(): int
    {
        if ($this->trial_ends_at === null) {
            return 0;
        }

        return max(0, (int) now()->diffInDays($this->trial_ends_at, false));
    }

    public function graceDaysLeft(): int
    {
        if ($this->grace_ends_at === null) {
            return 0;
        }

        return max(0, (int) now()->diffInDays($this->grace_ends_at, false));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_TRIALING => 'Trial',
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_PAST_DUE => 'Past due',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_EXPIRED => 'Expired',
            self::STATUS_SUSPENDED => 'Suspended',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_TRIALING => 'sky',
            self::STATUS_ACTIVE => 'emerald',
            self::STATUS_PAST_DUE => 'amber',
            self::STATUS_CANCELLED => 'slate',
            self::STATUS_EXPIRED, self::STATUS_SUSPENDED => 'rose',
            default => 'slate',
        };
    }

    private function periodStillCoversAccess(): bool
    {
        if ($this->ends_at !== null && $this->ends_at->isPast()) {
            return false;
        }

        if ($this->cancel_at_period_end && $this->current_period_end !== null) {
            return $this->current_period_end->isFuture() || $this->current_period_end->isToday();
        }

        return true;
    }
}

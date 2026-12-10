<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A support conversation opened by a tenant and answered by the platform team.
 *
 * Tickets intentionally belong to the tenant (BelongsToInstitute) so the tenant
 * list is automatically isolated. The platform console explicitly bypasses the
 * scope to see every tenant's conversations.
 */
class SupportTicket extends Model
{
    use BelongsToInstitute;

    public const STATUS_OPEN = 'open';

    public const STATUS_PENDING = 'pending';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_PENDING,
        self::STATUS_RESOLVED,
        self::STATUS_CLOSED,
    ];

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_NORMAL = 'normal';

    public const PRIORITY_HIGH = 'high';

    public const PRIORITY_URGENT = 'urgent';

    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_NORMAL,
        self::PRIORITY_HIGH,
        self::PRIORITY_URGENT,
    ];

    public const CATEGORY_BILLING = 'billing';

    public const CATEGORY_TECHNICAL = 'technical';

    public const CATEGORY_ACCOUNT = 'account';

    public const CATEGORY_TRAINING = 'training';

    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_BILLING,
        self::CATEGORY_TECHNICAL,
        self::CATEGORY_ACCOUNT,
        self::CATEGORY_TRAINING,
        self::CATEGORY_OTHER,
    ];

    protected $fillable = [
        'institute_id', 'user_id', 'subject', 'message', 'category', 'priority',
        'status', 'assigned_to', 'last_reply_at', 'first_responded_at', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'last_reply_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(SupportTicketReply::class, 'ticket_id')->oldest();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_PENDING]);
    }

    public function scopeUnassigned(Builder $query): Builder
    {
        return $query->whereNull('assigned_to');
    }

    /**
     * Open tickets that have never had a staff reply.
     */
    public function scopeAwaitingFirstResponse(Builder $query): Builder
    {
        return $query->open()->whereNull('first_responded_at');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_OPEN, self::STATUS_PENDING], true);
    }

    /**
     * When the first staff reply is due, based on the platform SLA setting.
     * Returns null for tickets that already received a response.
     */
    public function firstResponseDueAt(): ?CarbonInterface
    {
        if ($this->first_responded_at !== null || $this->created_at === null) {
            return null;
        }

        $hours = max(1, (int) config('platform_support.sla.first_response_hours', 8));

        return $this->created_at->copy()->addHours($hours);
    }

    public function isFirstResponseOverdue(): bool
    {
        if (! $this->isOpen() || $this->first_responded_at !== null) {
            return false;
        }

        $dueAt = $this->firstResponseDueAt();

        return $dueAt !== null && $dueAt->isPast();
    }

    /**
     * Minutes between creation and the first staff reply, or null when the
     * ticket has not been answered yet.
     */
    public function firstResponseMinutes(): ?int
    {
        if ($this->first_responded_at === null || $this->created_at === null) {
            return null;
        }

        return max(0, (int) $this->created_at->diffInMinutes($this->first_responded_at));
    }

    /**
     * resolution|first_response|met|none. Used for the operator SLA badge.
     */
    public function slaState(): string
    {
        if (! $this->isOpen()) {
            return 'met';
        }

        if ($this->first_responded_at === null) {
            return $this->isFirstResponseOverdue() ? 'overdue' : 'awaited';
        }

        $hours = max(1, (int) config('platform_support.sla.resolution_hours', 72));

        return $this->created_at !== null && $this->created_at->copy()->addHours($hours)->isPast()
            ? 'resolution'
            : 'answered';
    }

    public function slaLabel(): string
    {
        return match ($this->slaState()) {
            'overdue' => 'First response overdue',
            'awaited' => 'First response due',
            'answered' => 'First response sent',
            'resolution' => 'Resolution overdue',
            default => 'Within SLA',
        };
    }

    public function slaTone(): string
    {
        return match ($this->slaState()) {
            'overdue', 'resolution' => 'rose',
            'awaited' => 'amber',
            'answered' => 'sky',
            default => 'emerald',
        };
    }

    /**
     * Record the first staff reply exactly once.
     */
    public function markFirstResponse(): void
    {
        if ($this->first_responded_at === null) {
            $this->forceFill(['first_responded_at' => now()])->save();
        }
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'Open',
            self::STATUS_PENDING => 'Waiting on tenant',
            self::STATUS_RESOLVED => 'Resolved',
            self::STATUS_CLOSED => 'Closed',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'sky',
            self::STATUS_PENDING => 'amber',
            self::STATUS_RESOLVED => 'emerald',
            self::STATUS_CLOSED => 'slate',
            default => 'slate',
        };
    }

    public function priorityLabel(): string
    {
        return ucfirst((string) $this->priority);
    }

    public function priorityTone(): string
    {
        return match ($this->priority) {
            self::PRIORITY_URGENT => 'rose',
            self::PRIORITY_HIGH => 'amber',
            self::PRIORITY_LOW => 'slate',
            default => 'sky',
        };
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            self::CATEGORY_BILLING => 'Billing & subscription',
            self::CATEGORY_TECHNICAL => 'Technical issue',
            self::CATEGORY_ACCOUNT => 'Account & access',
            self::CATEGORY_TRAINING => 'Training & how-to',
            default => 'Other',
        };
    }
}

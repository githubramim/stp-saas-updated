<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A per-tenant snapshot of a published platform announcement. The row tracks
 * whether the tenant was emailed and whether the tenant has read the message.
 */
class PlatformAnnouncementDelivery extends Model
{
    protected $fillable = [
        'announcement_id', 'institute_id', 'emailed_at', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'emailed_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(PlatformAnnouncement::class, 'announcement_id');
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}

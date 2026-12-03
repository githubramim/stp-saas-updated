<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A public "book a demo" enquiry. Deliberately not tenant-scoped: the platform
 * team reads every request from the operator console.
 */
class DemoRequest extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'name', 'institute_name', 'email', 'phone', 'role',
        'message', 'status', 'source', 'ip', 'contacted_at',
    ];

    protected function casts(): array
    {
        return [
            'contacted_at' => 'datetime',
        ];
    }

    public function scopeNew(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_NEW);
    }

    public function markContacted(): void
    {
        $this->forceFill([
            'status' => self::STATUS_CONTACTED,
            'contacted_at' => $this->contacted_at ?? now(),
        ])->save();
    }
}

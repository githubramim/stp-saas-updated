<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Immutable record of a tenant deletion. The institute row is gone, so this
 * table is the only audit trail proving what was removed and by whom.
 */
class TenantDeletion extends Model
{
    protected $fillable = [
        'institute_id', 'institute_name', 'institute_code', 'institute_email',
        'deleted_by', 'summary', 'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'deleted_at' => 'datetime',
        ];
    }

    public function deletedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}

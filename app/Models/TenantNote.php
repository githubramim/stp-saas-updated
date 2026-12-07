<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Platform-internal note about a tenant.
 *
 * Tenancy inherits through institute_id so the central isolation scope covers
 * it during the model sweep. There is no tenant-facing route for notes; only
 * the platform console reads or writes them.
 */
class TenantNote extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id',
        'user_id',
        'body',
    ];

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A database override for one platform setting.
 *
 * The catalog (type, group, config target, default) lives in
 * config/platform_settings.php; this row only stores the operator's value.
 */
class PlatformSetting extends Model
{
    protected $fillable = [
        'key', 'group', 'type', 'value', 'is_encrypted',
        'description', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

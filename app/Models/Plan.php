<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A platform (SaaS) pricing plan. Plans are global, not tenant-owned.
 */
class Plan extends Model
{
    protected $fillable = [
        'name', 'code', 'description', 'price', 'currency', 'billing_interval',
        'trial_days', 'max_students', 'max_branches', 'max_users', 'features',
        'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'trial_days' => 'integer',
            'max_students' => 'integer',
            'max_branches' => 'integer',
            'max_users' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}

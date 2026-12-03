<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Institute extends Model
{
    protected $fillable = [
        'name', 'name_bn', 'code', 'mobile', 'email', 'address', 'logo', 'status',
        'onboarding_completed_at', 'onboarding_step', 'settings',
    ];

    protected function casts(): array
    {
        return [
            'onboarding_completed_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    public function isOnboarded(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The first administrator is the tenant owner used for platform
     * impersonation and billing correspondence.
     */
    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', 'admin')->orderBy('id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The current subscription. Use Subscription::active()/status checks for
     * lifecycle logic; this relation is a convenience for dashboards.
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function platformInvoices(): HasMany
    {
        return $this->hasMany(PlatformInvoice::class);
    }

    public function usageRecords(): HasMany
    {
        return $this->hasMany(UsageRecord::class);
    }
}

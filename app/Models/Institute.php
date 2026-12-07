<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Institute extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'name_bn', 'code', 'subdomain', 'custom_domain', 'domain_verified_at',
        'mobile', 'email', 'address', 'logo', 'status',
        'onboarding_completed_at', 'onboarding_step', 'settings', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'onboarding_completed_at' => 'datetime',
            'domain_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'purge_after' => 'datetime',
            'deleted_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    public function isOnboarded(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    /**
     * A platform-level suspension. Independent from the subscription status.
     */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function isPurgeEligible(): bool
    {
        return $this->trashed()
            && $this->purge_after !== null
            && $this->purge_after->isPast();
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

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    /**
     * Platform-internal operator notes. Never exposed to tenant routes.
     */
    public function notes(): HasMany
    {
        return $this->hasMany(TenantNote::class)->latest('id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(PlatformAuditLog::class)->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The configured workspace host for this tenant, if host-based tenancy is
     * enabled. Custom domains win over the generated subdomain.
     */
    public function workspaceHost(): ?string
    {
        if ($this->custom_domain) {
            return $this->custom_domain;
        }

        $base = strtolower(trim((string) config('tenancy.base_domain', '')));

        if ($base === '' || ! $this->subdomain) {
            return null;
        }

        return strtolower($this->subdomain).'.'.rtrim($base, '.');
    }
}

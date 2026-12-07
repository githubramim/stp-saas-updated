<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// Tenancy and privilege columns (institute_id, role, is_super_admin) are
// intentionally NOT mass assignable. Trusted code must set them explicitly or
// with forceFill(); user input can never promote an account.
#[Fillable(['name', 'email', 'password', 'phone', 'designation', 'photo_path', 'monthly_salary'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use BelongsToInstitute, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'monthly_salary' => 'decimal:2',
            'is_super_admin' => 'boolean',
            'terms_accepted_at' => 'datetime',
            'invited_at' => 'datetime',
            'last_login_at' => 'datetime',
            'platform_suspended_at' => 'datetime',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    public function trainerBatches(): HasMany
    {
        return $this->hasMany(Batch::class, 'trainer_id');
    }

    public function trainerSchedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'trainer_id');
    }

    public function salarySheets(): HasMany
    {
        return $this->hasMany(SalarySheet::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(EmployeeLeave::class);
    }

    public function isTrainer(): bool
    {
        return $this->role === 'trainer';
    }

    public function isInstituteAdmin(): bool
    {
        return $this->role === 'admin' && $this->institute_id !== null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin ?? false;
    }

    /**
     * The platform console role. A legacy super admin without an explicit role
     * is treated as an owner so no access is lost after the RBAC upgrade.
     */
    public function platformRole(): ?string
    {
        if (! $this->isSuperAdmin()) {
            return null;
        }

        $role = trim((string) $this->platform_role);

        return $role !== '' ? $role : 'owner';
    }

    public function hasPlatformRole(string $role): bool
    {
        return $this->platformRole() === $role;
    }

    public function canOnPlatform(string $ability): bool
    {
        return \App\Support\PlatformPermissions::allows($this, $ability);
    }

    /**
     * Whether the operator may currently sign in to the platform console.
     * Legacy rows without an explicit status are treated as active.
     */
    public function isPlatformActive(): bool
    {
        return ($this->platform_status ?? 'active') !== 'suspended';
    }

    public function isPlatformOwner(): bool
    {
        return $this->platformRole() === \App\Support\PlatformPermissions::DEFAULT_ROLE;
    }

    public function platformInviter(): BelongsTo
    {
        return $this->belongsTo(self::class, 'platform_invited_by');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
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
}

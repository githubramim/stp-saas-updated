<?php

namespace App\Services\Platform;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Platform operator (access) lifecycle.
 *
 * Every mutation is written inside the same transaction as its audit row. The
 * service enforces the two guardrails that keep the console usable:
 *
 *  1. an operator can never suspend or demote their own account, and
 *  2. the platform must always keep at least one active owner.
 *
 * Accounts are never hard-deleted here; revoking console access is a status
 * change so the audit trail and billing history stay intact.
 */
class PlatformOperatorService
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public function __construct(private readonly PlatformAuditService $audit) {}

    /**
     * @param  array{name: string, email: string, phone?: string|null, role: string}  $data
     */
    public function invite(array $data, User $actor): User
    {
        $role = $this->normalizeRole($data['role']);

        $operator = DB::transaction(function () use ($data, $role, $actor) {
            $operator = User::forceCreate([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make(Str::random(40)),
                'phone' => $data['phone'] ?? null,
                'role' => 'admin',
                'is_super_admin' => true,
                'platform_role' => $role,
                'platform_status' => self::STATUS_ACTIVE,
                'platform_invited_by' => $actor->id,
                'invited_at' => now(),
            ]);

            $this->audit->record(
                'platform.user.invited',
                null,
                'Platform operator invited as '.$role.'.',
                newValues: [
                    'name' => $operator->name,
                    'email' => $operator->email,
                    'platform_role' => $role,
                    'platform_status' => self::STATUS_ACTIVE,
                ],
                targetType: 'user',
                targetId: $operator->id,
            );

            return $operator;
        });

        // Email delivery is best-effort: the account already exists and an
        // owner can resend the invitation if the mail server is unavailable.
        $this->sendInvitation($operator);

        return $operator;
    }

    public function updateRole(User $operator, string $role, User $actor): User
    {
        $this->assertOperator($operator);
        $role = $this->normalizeRole($role);
        $oldRole = $operator->platformRole();

        if ($oldRole === $role) {
            return $operator;
        }

        $this->assertNotSelf($operator, $actor, 'change the role of');
        $this->assertOwnerRemains($operator, $role, $operator->platform_status ?? self::STATUS_ACTIVE);

        DB::transaction(function () use ($operator, $role, $oldRole) {
            $operator->forceFill(['platform_role' => $role])->save();

            $this->audit->record(
                'platform.user.role_changed',
                null,
                'Platform role changed from '.$oldRole.' to '.$role.'.',
                ['platform_role' => $oldRole],
                ['platform_role' => $role],
                'user',
                $operator->id,
            );
        });

        return $operator->refresh();
    }

    public function updateStatus(User $operator, string $status, User $actor, ?string $reason = null): User
    {
        $this->assertOperator($operator);
        $status = $this->normalizeStatus($status);
        $oldStatus = $operator->platform_status ?? self::STATUS_ACTIVE;

        if ($oldStatus === $status) {
            return $operator;
        }

        $this->assertNotSelf($operator, $actor, 'change the access status of');
        $this->assertOwnerRemains($operator, $operator->platformRole(), $status);

        DB::transaction(function () use ($operator, $status, $oldStatus, $reason) {
            $operator->forceFill([
                'platform_status' => $status,
                'platform_suspended_at' => $status === self::STATUS_SUSPENDED ? now() : null,
                'platform_suspended_reason' => $status === self::STATUS_SUSPENDED
                    ? ($reason !== null && trim($reason) !== '' ? trim($reason) : null)
                    : null,
            ])->save();

            $this->audit->record(
                'platform.user.status_changed',
                null,
                'Platform access changed from '.$oldStatus.' to '.$status.'.',
                ['platform_status' => $oldStatus],
                ['platform_status' => $status, 'reason' => $reason],
                'user',
                $operator->id,
            );
        });

        return $operator->refresh();
    }

    /**
     * Re-send the first-login password link without touching the account.
     */
    public function resendInvitation(User $operator, User $actor): User
    {
        $this->assertOperator($operator);

        $operator->forceFill(['invited_at' => now()])->save();

        $this->audit->record(
            'platform.user.invitation_resent',
            null,
            'Platform invitation email re-sent.',
            targetType: 'user',
            targetId: $operator->id,
        );

        $this->sendInvitation($operator);

        return $operator;
    }

    private function sendInvitation(User $operator): void
    {
        try {
            $token = Password::broker()->createToken($operator);
            $operator->notify(new ResetPassword($token));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function assertOperator(User $operator): void
    {
        if (! $operator->isSuperAdmin()) {
            throw ValidationException::withMessages([
                'user' => __('That account is not a platform operator.'),
            ]);
        }
    }

    private function assertNotSelf(User $operator, User $actor, string $action): void
    {
        if ((int) $operator->id === (int) $actor->id) {
            throw ValidationException::withMessages([
                'user' => __('You cannot :action your own account. This prevents locking yourself out of the platform.', [
                    'action' => $action,
                ]),
            ]);
        }
    }

    /**
     * Refuse a change that would leave the platform without an active owner.
     */
    private function assertOwnerRemains(User $operator, ?string $newRole, string $newStatus): void
    {
        if ($operator->platformRole() !== 'owner') {
            return;
        }

        $remainsOwner = $newRole === 'owner' && $newStatus === self::STATUS_ACTIVE;

        if ($remainsOwner) {
            return;
        }

        $otherOwners = User::withoutGlobalScope('institute')
            ->where('is_super_admin', true)
            ->whereKeyNot($operator->getKey())
            ->where(function ($query) {
                $query->whereNull('platform_status')
                    ->orWhere('platform_status', '!=', self::STATUS_SUSPENDED);
            })
            ->where(function ($query) {
                $query->whereNull('platform_role')
                    ->orWhere('platform_role', 'owner');
            })
            ->count();

        if ($otherOwners < 1) {
            throw ValidationException::withMessages([
                'user' => __('The platform must keep at least one active owner. Assign another owner before changing this account.'),
            ]);
        }
    }

    private function normalizeRole(string $role): string
    {
        $roles = array_keys((array) config('platform_permissions.roles', []));

        if (! in_array($role, $roles, true)) {
            throw ValidationException::withMessages([
                'role' => __('Choose a valid platform role.'),
            ]);
        }

        return $role;
    }

    private function normalizeStatus(string $status): string
    {
        if (! in_array($status, [self::STATUS_ACTIVE, self::STATUS_SUSPENDED], true)) {
            throw ValidationException::withMessages([
                'status' => __('Choose a valid access status.'),
            ]);
        }

        return $status;
    }
}

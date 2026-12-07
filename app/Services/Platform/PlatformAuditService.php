<?php

namespace App\Services\Platform;

use App\Models\Institute;
use App\Models\PlatformAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Writes the immutable platform audit trail.
 *
 * Every privileged console action funnels through here so the actor, tenant,
 * request metadata and before/after values are recorded consistently. During
 * impersonation the original operator is recorded rather than the tenant user.
 */
class PlatformAuditService
{
    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function record(
        string $action,
        ?Institute $institute = null,
        string $description = '',
        array $oldValues = [],
        array $newValues = [],
        ?string $targetType = null,
        string|int|null $targetId = null,
        ?User $actor = null,
    ): PlatformAuditLog {
        $actor ??= $this->resolveActor();

        $request = app()->bound('request') ? request() : null;

        return PlatformAuditLog::create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'actor_email' => $actor?->email,
            'actor_role' => $actor?->platformRole(),
            'institute_id' => $institute?->id,
            'target_type' => $targetType,
            'target_id' => $targetId === null ? null : (string) $targetId,
            'action' => $action,
            'description' => $description !== '' ? $description : null,
            'old_values' => $this->clean($oldValues),
            'new_values' => $this->clean($newValues),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'request_id' => $request?->headers->get('X-Request-Id'),
        ]);
    }

    /**
     * Record an authentication/security event.
     *
     * These events happen before a session exists (failed login, pending
     * two-factor challenge) or while the user is being logged out, so the actor
     * is passed explicitly. A logging failure must never block sign-in, so this
     * variant reports the exception and returns null instead of throwing.
     *
     * @param  array<string, mixed>  $values
     */
    public function authEvent(
        string $action,
        string $description,
        ?User $actor = null,
        array $values = [],
        ?string $email = null,
    ): ?PlatformAuditLog {
        try {
            $request = app()->bound('request') ? request() : null;

            return PlatformAuditLog::create([
                'actor_id' => $actor?->id,
                'actor_name' => $actor?->name,
                'actor_email' => $actor?->email ?? $email,
                'actor_role' => $actor?->platformRole(),
                'action' => $action,
                'description' => $description !== '' ? $description : null,
                'new_values' => $values === [] ? null : $values,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'request_id' => $request?->headers->get('X-Request-Id'),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * The original platform operator when the action happens while
     * impersonating a tenant; otherwise the authenticated user.
     */
    private function resolveActor(): ?User
    {
        $request = app()->bound('request') ? request() : null;

        // Audit rows are also written from queued jobs, console commands and
        // tests before any HTTP request starts, where the resolved request has
        // no session store. Never assume a session is present.
        $impersonatorId = $request?->hasSession()
            ? $request->session()->get('impersonator_id')
            : null;

        if ($impersonatorId) {
            return User::withoutGlobalScope('institute')->find($impersonatorId);
        }

        return Auth::user();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>|null
     */
    private function clean(array $values): ?array
    {
        return $values === [] ? null : $values;
    }

    /**
     * Record an action inside an existing transaction (or start one).
     *
     * @param  callable():mixed  $callback
     */
    public function transactional(callable $callback): mixed
    {
        return DB::transaction($callback);
    }
}

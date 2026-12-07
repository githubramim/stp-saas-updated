<?php

namespace Tests\Feature;

use App\Mail\TwoFactorCode;
use App\Models\Institute;
use App\Models\PlatformAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

/**
 * MS5: immutable audit trail viewer, authentication auditing and retention.
 */
class PlatformAuditSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_viewer_is_restricted_to_roles_with_the_audit_ability(): void
    {
        $owner = $this->makeOperator('owner');
        $developer = $this->makeOperator('developer');
        $support = $this->makeOperator('support');

        PlatformAuditLog::create([
            'action' => 'tenant.created',
            'description' => 'A tenant was provisioned.',
            'actor_name' => $owner->name,
            'actor_email' => $owner->email,
            'actor_role' => 'owner',
            'created_at' => now(),
        ]);

        $this->actingAs($support)->get(route('platform.audit.index'))->assertForbidden();

        $this->actingAs($developer)->get(route('platform.audit.index'))
            ->assertOk()
            ->assertSee('Audit &amp; security', false)
            ->assertSee('Tenant created');

        $this->actingAs($owner)->get(route('platform.audit.index'))
            ->assertOk()
            ->assertSee('Tenant created');
    }

    public function test_audit_viewer_can_filter_by_search_category_actor_tenant_and_date(): void
    {
        $owner = $this->makeOperator('owner');
        $developer = $this->makeOperator('developer');
        [$institute] = $this->makeTenant('Filter Academy');

        $tenantLog = PlatformAuditLog::create([
            'action' => 'tenant.created',
            'description' => 'Alpha academy was provisioned.',
            'actor_id' => $owner->id,
            'actor_name' => $owner->name,
            'actor_email' => $owner->email,
            'actor_role' => 'owner',
            'institute_id' => $institute->id,
            'created_at' => now(),
        ]);

        $authLog = PlatformAuditLog::forceCreate([
            'action' => 'platform.auth.login',
            'description' => 'Platform operator signed in.',
            'actor_id' => $developer->id,
            'actor_name' => $developer->name,
            'actor_email' => $developer->email,
            'actor_role' => 'developer',
            'created_at' => now()->subDays(10),
        ]);

        $this->actingAs($owner)->get(route('platform.audit.index', ['category' => 'tenants']))
            ->assertOk()
            ->assertSee('tenant.created')
            ->assertDontSee('platform.auth.login');

        $this->actingAs($owner)->get(route('platform.audit.index', ['q' => 'Alpha academy']))
            ->assertOk()
            ->assertSee('tenant.created')
            ->assertDontSee('platform.auth.login');

        $this->actingAs($owner)->get(route('platform.audit.index', ['actor' => $developer->id]))
            ->assertOk()
            ->assertSee('platform.auth.login')
            ->assertDontSee('tenant.created');

        $this->actingAs($owner)->get(route('platform.audit.index', ['tenant' => $institute->id]))
            ->assertOk()
            ->assertSee('tenant.created')
            ->assertDontSee('platform.auth.login');

        $this->actingAs($owner)->get(route('platform.audit.index', [
            'from' => now()->subDays(2)->toDateString(),
            'to' => now()->addDay()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('tenant.created')
            ->assertDontSee('platform.auth.login');

        $this->actingAs($owner)->get(route('platform.audit.show', $tenantLog))
            ->assertOk()
            ->assertSee('Tenant created')
            ->assertSee('Alpha academy was provisioned.')
            ->assertSee($institute->name);

        $this->assertTrue($authLog->exists);
    }

    public function test_audit_detail_shows_before_and_after_values(): void
    {
        $owner = $this->makeOperator('owner');

        $log = PlatformAuditLog::create([
            'action' => 'platform.setting.updated',
            'description' => 'Platform setting billing.grace_days updated.',
            'actor_id' => $owner->id,
            'actor_name' => $owner->name,
            'actor_email' => $owner->email,
            'actor_role' => 'owner',
            'target_type' => 'platform_setting',
            'target_id' => 'billing.grace_days',
            'old_values' => ['value' => 7],
            'new_values' => ['value' => 14],
            'ip_address' => '127.0.0.1',
            'request_id' => 'req-123',
            'created_at' => now(),
        ]);

        $this->actingAs($owner)->get(route('platform.audit.show', $log))
            ->assertOk()
            ->assertSee('Platform setting updated')
            ->assertSee('billing.grace_days')
            ->assertSee('Before / after')
            ->assertSee('127.0.0.1')
            ->assertSee('req-123');
    }

    public function test_audit_rows_cannot_be_updated_or_deleted(): void
    {
        $log = PlatformAuditLog::create([
            'action' => 'tenant.created',
            'created_at' => now(),
        ]);

        try {
            $log->update(['description' => 'tampered']);
            $this->fail('Audit rows must reject updates.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Audit rows must reject deletes.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('immutable', $exception->getMessage());
        }

        $this->assertDatabaseHas('platform_audit_logs', ['id' => $log->id]);
    }

    public function test_successful_two_factor_login_is_audited(): void
    {
        Mail::fake();
        $operator = $this->makeOperator('owner');

        $this->post('/login', [
            'email' => $operator->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $code = null;
        Mail::assertSent(TwoFactorCode::class, function (TwoFactorCode $mail) use ($operator, &$code) {
            $code = $mail->code;

            return $mail->hasTo($operator->email);
        });

        $this->post(route('two-factor.verify'), ['code' => $code])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.auth.login',
            'actor_id' => $operator->id,
        ]);

        $log = PlatformAuditLog::where('action', 'platform.auth.login')->latest('id')->firstOrFail();
        $this->assertTrue((bool) $log->new_values['two_factor']);
    }

    public function test_failed_password_and_failed_two_factor_are_audited(): void
    {
        Mail::fake();
        $operator = $this->makeOperator('owner');

        $this->post('/login', [
            'email' => $operator->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors();

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.auth.login_failed',
            'actor_id' => $operator->id,
        ]);

        $this->post('/login', [
            'email' => $operator->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $code = null;
        Mail::assertSent(TwoFactorCode::class, function (TwoFactorCode $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $wrong = $code === '000000' ? '111111' : '000000';

        $this->from(route('two-factor.challenge'))
            ->post(route('two-factor.verify'), ['code' => $wrong])
            ->assertRedirect(route('two-factor.challenge'))
            ->assertSessionHasErrors('code');

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.auth.two_factor_failed',
            'actor_id' => $operator->id,
        ]);
    }

    public function test_operator_logout_is_audited_but_tenant_logout_is_not(): void
    {
        $operator = $this->makeOperator('owner');
        [$institute, $tenantAdmin] = $this->makeTenant('Quiet Academy');

        $this->actingAs($operator)->post('/logout')->assertRedirect('/');
        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.auth.logout',
            'actor_id' => $operator->id,
        ]);

        $this->actingAs($tenantAdmin)->post('/logout')->assertRedirect('/');
        $this->assertDatabaseMissing('platform_audit_logs', [
            'action' => 'platform.auth.logout',
            'actor_id' => $tenantAdmin->id,
        ]);
    }

    public function test_platform_audit_retention_is_enforced_and_audited(): void
    {
        $old = PlatformAuditLog::forceCreate([
            'action' => 'tenant.created',
            'created_at' => now()->subDays(90),
        ]);

        $recent = PlatformAuditLog::forceCreate([
            'action' => 'tenant.restored',
            'created_at' => now(),
        ]);

        $this->artisan('compliance:prune-audit-logs', ['--days' => 30])->assertExitCode(0);

        $this->assertDatabaseMissing('platform_audit_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('platform_audit_logs', ['id' => $recent->id]);
        $this->assertDatabaseHas('platform_audit_logs', ['action' => 'platform.audit.pruned']);
    }

    public function test_platform_audit_retention_zero_keeps_rows_forever(): void
    {
        config(['compliance.platform_audit_retention_days' => 0]);

        $old = PlatformAuditLog::forceCreate([
            'action' => 'tenant.created',
            'created_at' => now()->subDays(900),
        ]);

        $this->artisan('compliance:prune-audit-logs')->assertExitCode(0);

        $this->assertDatabaseHas('platform_audit_logs', ['id' => $old->id]);
    }

    public function test_security_summary_reflects_failed_events_and_retention(): void
    {
        $owner = $this->makeOperator('owner');

        PlatformAuditLog::create([
            'action' => 'platform.auth.login_failed',
            'actor_id' => $owner->id,
            'actor_email' => $owner->email,
            'created_at' => now()->subDay(),
        ]);

        $this->actingAs($owner)->get(route('platform.audit.index'))
            ->assertOk()
            ->assertSee('Failed sign-ins (7 days)')
            ->assertSee('Two-factor enforcement')
            ->assertSee('Retention windows');
    }

    public function test_direct_tenant_access_by_a_super_admin_is_audited_once_per_session(): void
    {
        $operator = $this->makeOperator('owner');

        $this->actingAs($operator)->get(route('dashboard'))->assertOk();

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.security.tenant_bypass',
            'actor_id' => $operator->id,
        ]);

        // Throttled: a second tenant request in the same session does not add
        // another row.
        $this->actingAs($operator)->get(route('dashboard'))->assertOk();
        $this->assertSame(
            1,
            PlatformAuditLog::where('action', 'platform.security.tenant_bypass')->count()
        );

        // Console access is not a tenant bypass and must not create one.
        $this->actingAs($operator)->get(route('platform.audit.index'))->assertOk();
        $this->assertSame(
            1,
            PlatformAuditLog::where('action', 'platform.security.tenant_bypass')->count()
        );
    }

    public function test_suspended_operator_loses_the_tenant_bypass(): void
    {
        $operator = $this->makeOperator('owner');
        $operator->forceFill(['platform_status' => 'suspended'])->save();

        $this->assertFalse(\App\Support\Permissions::allows($operator, 'accounts.manage'));
        $this->assertTrue(\Illuminate\Support\Facades\Gate::forUser($operator)->denies('anything'));
    }

    private function makeOperator(string $role = 'owner'): User
    {
        $suffix = Str::upper(Str::random(6));

        $hq = Institute::create([
            'name' => 'Audit HQ '.$suffix,
            'code' => 'AHQ-'.$suffix,
            'mobile' => '01700000000',
            'email' => 'audit.hq.'.Str::lower($suffix).'@example.test',
            'status' => 'active',
        ]);

        return User::forceCreate([
            'name' => 'Audit '.ucfirst($role).' '.$suffix,
            'email' => 'audit.'.$role.'.'.Str::lower($suffix).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $hq->id,
            'role' => 'admin',
            'is_super_admin' => true,
            'platform_role' => $role,
            'platform_status' => 'active',
        ]);
    }

    /**
     * @return array{0: Institute, 1: User}
     */
    private function makeTenant(string $name): array
    {
        $suffix = Str::upper(Str::random(6));

        $institute = Institute::create([
            'name' => $name.' '.$suffix,
            'code' => 'T-'.$suffix,
            'mobile' => '01700000001',
            'email' => 'tenant.'.Str::lower($suffix).'@example.test',
            'status' => 'active',
        ]);

        $admin = User::forceCreate([
            'name' => 'Tenant Admin '.$suffix,
            'email' => 'tenant.admin.'.Str::lower($suffix).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => 'admin',
            'is_super_admin' => false,
        ]);

        return [$institute, $admin];
    }
}

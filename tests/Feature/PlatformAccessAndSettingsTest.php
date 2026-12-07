<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\PlatformAuditLog;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Platform\PlatformOperatorService;
use App\Services\Platform\PlatformSettingService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * MS3 (platform users/access) and MS4 (platform settings).
 */
class PlatformAccessAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_list_and_invite_a_platform_operator(): void
    {
        Notification::fake();

        $owner = $this->makeOperator('owner');
        $email = 'new.operator.'.Str::lower(Str::random(6)).'@example.test';

        $this->actingAs($owner)->get(route('platform.users.index'))
            ->assertOk()
            ->assertSee($owner->email);

        $this->actingAs($owner)->post(route('platform.users.store'), [
            'name' => 'New Operator',
            'email' => $email,
            'phone' => '01700000099',
            'role' => 'support',
        ])->assertRedirect(route('platform.users.index'));

        $operator = User::withoutGlobalScope('institute')->where('email', $email)->firstOrFail();

        $this->assertTrue($operator->isSuperAdmin());
        $this->assertSame('support', $operator->platformRole());
        $this->assertSame(PlatformOperatorService::STATUS_ACTIVE, $operator->platform_status);
        $this->assertSame($owner->id, $operator->platform_invited_by);
        $this->assertNotNull($operator->invited_at);

        Notification::assertSentTo($operator, ResetPassword::class);

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.user.invited',
            'target_type' => 'user',
            'target_id' => (string) $operator->id,
        ]);
    }

    public function test_owner_can_change_an_operator_role_and_the_change_is_audited(): void
    {
        $owner = $this->makeOperator('owner');
        $operator = $this->makeOperator('support');

        $this->actingAs($owner)
            ->put(route('platform.users.role', $operator), ['role' => 'billing'])
            ->assertRedirect();

        $this->assertSame('billing', $operator->fresh()->platformRole());
        $this->assertTrue($operator->fresh()->canOnPlatform('platform.billing.manage'));
        $this->assertFalse($operator->fresh()->canOnPlatform('platform.tenants.delete'));

        $log = PlatformAuditLog::where('action', 'platform.user.role_changed')->latest('id')->firstOrFail();
        $this->assertSame('support', $log->old_values['platform_role']);
        $this->assertSame('billing', $log->new_values['platform_role']);
    }

    public function test_suspending_an_operator_blocks_the_console_until_restored(): void
    {
        $owner = $this->makeOperator('owner');
        $operator = $this->makeOperator('support');

        $this->actingAs($owner)->post(route('platform.users.status', $operator), [
            'status' => 'suspended',
            'reason' => 'Left the company',
        ])->assertRedirect();

        $operator->refresh();
        $this->assertFalse($operator->isPlatformActive());
        $this->assertSame('Left the company', $operator->platform_suspended_reason);
        $this->assertDatabaseHas('platform_audit_logs', ['action' => 'platform.user.status_changed']);

        $this->actingAs($operator)->get(route('platform.dashboard'))->assertForbidden();

        $this->actingAs($owner)->post(route('platform.users.status', $operator), [
            'status' => 'active',
        ])->assertRedirect();

        $this->assertTrue($operator->fresh()->isPlatformActive());
        $this->actingAs($operator->fresh())->get(route('platform.dashboard'))->assertOk();
    }

    public function test_operator_cannot_lock_themselves_out(): void
    {
        $owner = $this->makeOperator('owner');

        $this->actingAs($owner)
            ->put(route('platform.users.role', $owner), ['role' => 'support'])
            ->assertRedirect()
            ->assertSessionHasErrors('user');

        $this->actingAs($owner)
            ->post(route('platform.users.status', $owner), ['status' => 'suspended'])
            ->assertRedirect()
            ->assertSessionHasErrors('user');

        $this->assertSame('owner', $owner->fresh()->platformRole());
        $this->assertTrue($owner->fresh()->isPlatformActive());
    }

    public function test_service_refuses_to_remove_the_last_active_owner(): void
    {
        $onlyOwner = $this->makeOperator('owner');
        $supportActor = $this->makeOperator('support');
        $service = app(PlatformOperatorService::class);

        try {
            $service->updateStatus($onlyOwner, 'suspended', $supportActor, 'test');
            $this->fail('The last active owner should not be suspendable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('user', $exception->errors());
        }

        try {
            $service->updateRole($onlyOwner, 'support', $supportActor);
            $this->fail('The last active owner should not be demoted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('user', $exception->errors());
        }

        $this->assertTrue($onlyOwner->fresh()->isPlatformOwner());
        $this->assertTrue($onlyOwner->fresh()->isPlatformActive());
    }

    public function test_resend_invitation_is_audited(): void
    {
        Notification::fake();

        $owner = $this->makeOperator('owner');
        $operator = $this->makeOperator('developer');

        $this->actingAs($owner)
            ->post(route('platform.users.invite', $operator))
            ->assertRedirect();

        Notification::assertSentTo($operator, ResetPassword::class);

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.user.invitation_resent',
            'target_id' => (string) $operator->id,
        ]);
    }

    public function test_settings_are_restricted_and_saved_as_audited_overrides(): void
    {
        $owner = $this->makeOperator('owner');
        $support = $this->makeOperator('support');
        $original = config('billing.grace_days');

        $this->actingAs($support)->get(route('platform.settings.index'))->assertForbidden();

        $this->actingAs($owner)->get(route('platform.settings.index'))
            ->assertOk()
            ->assertSee('Platform settings');

        $this->actingAs($owner)->put(route('platform.settings.update'), [
            'settings' => ['billing__grace_days' => 14],
        ])->assertRedirect(route('platform.settings.index'));

        $this->assertDatabaseHas('platform_settings', [
            'key' => 'billing.grace_days',
            'group' => 'billing',
            'type' => 'integer',
        ]);

        $this->assertSame(14, config('billing.grace_days'));
        $this->assertSame(14, app(PlatformSettingService::class)->get('billing.grace_days'));

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.setting.updated',
            'target_type' => 'platform_setting',
            'target_id' => 'billing.grace_days',
        ]);

        // Reset restores the code default and audits the removal.
        $this->actingAs($owner)->post(route('platform.settings.reset'), [
            'key' => 'billing.grace_days',
        ])->assertRedirect(route('platform.settings.index'));

        $this->assertDatabaseMissing('platform_settings', ['key' => 'billing.grace_days']);
        $this->assertSame($original, config('billing.grace_days'));
        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.setting.reset',
            'target_id' => 'billing.grace_days',
        ]);
    }

    public function test_module_toggle_disables_a_module_globally_and_reset_restores_it(): void
    {
        $owner = $this->makeOperator('owner');
        $settings = app(PlatformSettingService::class);

        $this->actingAs($owner)->put(route('platform.settings.update'), [
            'settings' => ['modules__finance' => '0'],
        ])->assertRedirect();

        $this->assertFalse($settings->moduleEnabled('finance'));
        $this->assertFalse(config('platform_modules.finance'));

        $this->actingAs($owner)->post(route('platform.settings.reset'), [
            'key' => 'modules.finance',
        ])->assertRedirect();

        $this->assertTrue($settings->moduleEnabled('finance'));
    }

    public function test_disabled_module_blocks_tenant_routes_via_middleware(): void
    {
        $owner = $this->makeOperator('owner');
        $suffix = Str::upper(Str::random(6));

        $institute = Institute::create([
            'name' => 'Tenant '.$suffix,
            'code' => 'T-'.$suffix,
            'mobile' => '01700000001',
            'email' => 'tenant.'.Str::lower($suffix).'@example.test',
            'status' => 'active',
        ]);

        $tenantAdmin = User::forceCreate([
            'name' => 'Tenant Admin '.$suffix,
            'email' => 'tenant.admin.'.Str::lower($suffix).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => 'admin',
            'is_super_admin' => false,
        ]);

        app(PlatformSettingService::class)->set('modules.payroll', false, $owner);

        $this->actingAs($tenantAdmin)
            ->get(route('hr.dashboard'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        app(PlatformSettingService::class)->set('modules.payroll', true, $owner);

        $this->actingAs($tenantAdmin)
            ->get(route('hr.dashboard'))
            ->assertOk();
    }

    public function test_limits_cap_is_read_from_platform_settings(): void
    {
        $owner = $this->makeOperator('owner');
        $settings = app(PlatformSettingService::class);

        $this->assertNull($settings->limitCap('students'));

        $this->actingAs($owner)->put(route('platform.settings.update'), [
            'settings' => ['limits__max_students' => 5],
        ])->assertRedirect();

        $this->assertSame(5, $settings->limitCap('students'));
    }

    public function test_secret_settings_are_encrypted_and_redacted_from_audit(): void
    {
        $owner = $this->makeOperator('owner');
        $settings = app(PlatformSettingService::class);

        $this->actingAs($owner)->put(route('platform.settings.update'), [
            'settings' => ['security__support_webhook_secret' => 'top-secret-value'],
        ])->assertRedirect();

        $row = PlatformSetting::where('key', 'security.support_webhook_secret')->firstOrFail();

        $this->assertTrue($row->is_encrypted);
        $this->assertNotSame('top-secret-value', $row->value);
        $this->assertSame('top-secret-value', $settings->get('security.support_webhook_secret'));

        $log = PlatformAuditLog::where('action', 'platform.setting.updated')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('top-secret-value', (string) json_encode($log->new_values));
    }

    private function makeOperator(string $role = 'owner', string $status = 'active'): User
    {
        $suffix = Str::upper(Str::random(6));

        $hq = Institute::create([
            'name' => 'Platform HQ '.$suffix,
            'code' => 'HQ-'.$suffix,
            'mobile' => '01700000000',
            'email' => 'hq.'.Str::lower($suffix).'@example.test',
            'status' => 'active',
        ]);

        return User::forceCreate([
            'name' => 'Platform '.ucfirst($role).' '.$suffix,
            'email' => $role.'.'.Str::lower($suffix).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $hq->id,
            'role' => 'admin',
            'is_super_admin' => true,
            'platform_role' => $role,
            'platform_status' => $status,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Institute;
use App\Models\TenantDeletion;
use App\Models\TenantNote;
use App\Models\User;
use App\Services\Platform\TenantLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * MS1: platform tenant management.
 *
 * Covers the tenant directory filters, provisioning, lifecycle transitions,
 * soft-delete retention/restore/purge, internal notes, per-tenant audit trail,
 * locale switching and platform-role enforcement.
 */
class PlatformTenantManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_directory_can_be_filtered_by_search_and_lifecycle(): void
    {
        [$alpha] = $this->makeTenant('Alpha Academy');
        [$beta] = $this->makeTenant('Beta Institute');
        $owner = $this->makeSuperAdmin();

        $this->actingAs($owner)->get(route('platform.tenants.index', ['q' => 'Alpha']))
            ->assertOk()
            ->assertSee($alpha->name)
            ->assertDontSee($beta->name);

        $this->actingAs($owner)
            ->delete(route('platform.tenants.destroy', $beta), ['confirm_code' => $beta->code]);

        $this->actingAs($owner)->get(route('platform.tenants.index', ['lifecycle' => 'trashed']))
            ->assertOk()
            ->assertSee($beta->name)
            ->assertDontSee($alpha->name);
    }

    public function test_platform_operator_can_provision_a_tenant_and_audit_it(): void
    {
        $owner = $this->makeSuperAdmin();

        $this->actingAs($owner)->post(route('platform.tenants.store'), [
            'institute_name' => 'Provisioned Academy',
            'institute_code' => 'PROV-'.Str::upper(Str::random(4)),
            'mobile' => '01700000001',
            'email' => 'provisioned.'.Str::lower(Str::random(4)).'@example.test',
            'admin_name' => 'Provisioned Owner',
            'password' => 'secret-password',
        ])->assertRedirect();

        $institute = Institute::withoutGlobalScopes()->where('name', 'Provisioned Academy')->firstOrFail();

        $this->assertSame($owner->id, $institute->created_by);
        $this->assertDatabaseHas('users', [
            'institute_id' => $institute->id,
            'name' => 'Provisioned Owner',
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('platform_audit_logs', [
            'institute_id' => $institute->id,
            'action' => 'tenant.created',
        ]);
    }

    public function test_suspending_a_tenant_blocks_tenant_access_until_reactivated(): void
    {
        [$institute, $tenantOwner] = $this->makeTenant('Blocked Academy');
        $operator = $this->makeSuperAdmin();

        $this->actingAs($operator)
            ->post(route('platform.tenants.suspend', $institute), ['reason' => 'Chargeback investigation'])
            ->assertRedirect();

        $institute->refresh();
        $this->assertTrue($institute->isSuspended());
        $this->assertSame('Chargeback investigation', $institute->suspended_reason);

        $this->actingAs($tenantOwner)->get(route('dashboard'))
            ->assertForbidden()
            ->assertSee('This workspace is suspended.');

        $this->actingAs($operator)
            ->post(route('platform.tenants.reactivate', $institute))
            ->assertRedirect();

        $this->assertFalse($institute->refresh()->isSuspended());

        $this->actingAs($tenantOwner)->get(route('dashboard'))->assertOk();
    }

    public function test_soft_delete_retains_data_and_can_be_restored(): void
    {
        [$institute] = $this->makeTenant('Recoverable Academy');
        $owner = $this->makeSuperAdmin();
        $tenantNote = TenantNote::create([
            'institute_id' => $institute->id,
            'body' => 'Retained during the retention window.',
        ]);

        $this->actingAs($owner)->delete(route('platform.tenants.destroy', $institute), ['confirm_code' => 'WRONG'])
            ->assertRedirect();
        $this->assertDatabaseHas('institutes', ['id' => $institute->id, 'deleted_at' => null]);

        $this->actingAs($owner)->delete(route('platform.tenants.destroy', $institute), ['confirm_code' => $institute->code])
            ->assertRedirect(route('platform.tenants.index'));

        $this->assertSoftDeleted('institutes', ['id' => $institute->id]);
        $this->assertDatabaseHas('branches', ['institute_id' => $institute->id]);
        $this->assertDatabaseHas('tenant_notes', ['id' => $tenantNote->id]);

        $trashed = Institute::withTrashed()->findOrFail($institute->id);
        $this->assertNotNull($trashed->purge_after);
        $this->assertTrue($trashed->purge_after->greaterThan(now()));

        $this->actingAs($owner)->get(route('platform.tenants.show', $trashed))
            ->assertOk()
            ->assertSee('retention window');

        $this->actingAs($owner)->post(route('platform.tenants.restore', $trashed))
            ->assertRedirect(route('platform.tenants.show', $trashed));

        $restored = Institute::findOrFail($institute->id);
        $this->assertNull($restored->deleted_at);
        $this->assertNull($restored->purge_after);
        $this->assertDatabaseHas('platform_audit_logs', ['action' => 'tenant.restored']);
    }

    public function test_owner_can_purge_after_the_retention_window_but_support_cannot(): void
    {
        [$institute] = $this->makeTenant('Purgeable Academy');
        $owner = $this->makeSuperAdmin();
        $support = $this->makeSuperAdmin('support');

        $this->actingAs($owner)->delete(route('platform.tenants.destroy', $institute), ['confirm_code' => $institute->code]);
        $trashed = Institute::withTrashed()->findOrFail($institute->id);

        // Not eligible yet, even for the owner.
        $this->actingAs($owner)
            ->delete(route('platform.tenants.purge', $trashed), ['confirm_code' => $institute->code])
            ->assertRedirect();
        $this->assertDatabaseHas('institutes', ['id' => $institute->id]);

        $trashed->forceFill(['purge_after' => now()->subMinute()])->save();

        // Support has no purge ability even once the window has elapsed.
        $this->actingAs($support)
            ->delete(route('platform.tenants.purge', $trashed), ['confirm_code' => $institute->code])
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('platform.tenants.purge', $trashed), ['confirm_code' => $institute->code])
            ->assertRedirect(route('platform.tenants.index'));

        $this->assertDatabaseMissing('institutes', ['id' => $institute->id]);
        $this->assertDatabaseHas('platform_audit_logs', ['action' => 'tenant.purged']);

        $deletion = TenantDeletion::where('institute_id', $institute->id)->firstOrFail();
        $this->assertSame($owner->id, $deletion->deleted_by);
    }

    public function test_internal_notes_are_private_and_excluded_from_tenant_export(): void
    {
        [$institute] = $this->makeTenant('Notes Academy');
        $support = $this->makeSuperAdmin('support');

        $this->actingAs($support)->post(route('platform.tenants.notes.store', $institute), [
            'body' => 'Customer asked for a custom domain next month.',
        ])->assertRedirect();

        $note = TenantNote::where('institute_id', $institute->id)->firstOrFail();
        $this->assertSame($support->id, $note->user_id);

        $this->actingAs($support)->get(route('platform.tenants.show', $institute))
            ->assertOk()
            ->assertSee('Customer asked for a custom domain next month.');

        $response = $this->actingAs($support)->get(route('platform.tenants.export', $institute));
        $response->assertOk();

        $payload = json_decode($response->getContent(), true);

        $this->assertArrayNotHasKey('tenant_notes', $payload['tables']);
        $this->assertArrayNotHasKey('platform_audit_logs', $payload['tables']);
    }

    public function test_support_role_can_manage_tenants_but_cannot_delete_or_create_them(): void
    {
        [$institute] = $this->makeTenant('Role Academy');
        $support = $this->makeSuperAdmin('support');

        $this->actingAs($support)->get(route('platform.tenants.index'))->assertOk();
        $this->actingAs($support)->post(route('platform.tenants.suspend', $institute))->assertRedirect();

        $this->actingAs($support)->delete(route('platform.tenants.destroy', $institute), ['confirm_code' => $institute->code])
            ->assertForbidden();

        $this->actingAs($support)->post(route('platform.tenants.store'), [
            'institute_name' => 'Not Allowed',
            'institute_code' => 'NOPE',
            'mobile' => '01700000002',
            'email' => 'nope@example.test',
            'admin_name' => 'Nope',
        ])->assertForbidden();
    }

    public function test_purge_command_only_erases_tenants_after_the_retention_window(): void
    {
        [$institute] = $this->makeTenant('Scheduled Purge Academy');
        $owner = $this->makeSuperAdmin();

        $this->actingAs($owner)->delete(route('platform.tenants.destroy', $institute), ['confirm_code' => $institute->code]);

        $this->artisan('tenants:purge')->assertExitCode(0);
        $this->assertDatabaseHas('institutes', ['id' => $institute->id]);

        $this->travel(31)->days();

        $this->artisan('tenants:purge')->assertExitCode(0);

        $this->assertDatabaseMissing('institutes', ['id' => $institute->id]);
        $this->assertDatabaseHas('platform_audit_logs', ['action' => 'tenant.purged']);
    }

    public function test_platform_ui_can_switch_to_bangla(): void
    {
        [$institute] = $this->makeTenant('Bilingual Academy');
        $owner = $this->makeSuperAdmin();

        $this->actingAs($owner)->post(route('locale.update'), ['locale' => 'bn'])
            ->assertRedirect();

        $this->actingAs($owner)->get(route('platform.tenants.index'))
            ->assertOk()
            ->assertSee('প্রতিষ্ঠান');

        $this->actingAs($owner)->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect();

        $this->actingAs($owner)->get(route('platform.tenants.index'))
            ->assertOk()
            ->assertSee('Tenants');
    }

    public function test_lifecycle_service_rejects_invalid_transitions(): void
    {
        [$institute] = $this->makeTenant('Invalid Transition Academy');
        $lifecycle = app(TenantLifecycleService::class);

        $this->expectException(\RuntimeException::class);

        $lifecycle->purge($institute);
    }

    /**
     * @return array{0: Institute, 1: User, 2: Branch}
     */
    private function makeTenant(string $name): array
    {
        $suffix = Str::upper(Str::random(5));

        $institute = Institute::create([
            'name' => $name,
            'code' => 'TEN-'.$suffix,
            'mobile' => '01700000000',
            'email' => 'tenant.'.Str::lower($suffix).'@example.test',
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'institute_id' => $institute->id,
            'name' => 'Main Branch',
            'status' => 'active',
        ]);

        $owner = User::forceCreate([
            'name' => 'Owner '.$name,
            'email' => 'owner.'.Str::lower($suffix).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'role' => 'admin',
        ]);

        return [$institute, $owner, $branch];
    }

    private function makeSuperAdmin(string $platformRole = 'owner'): User
    {
        $suffix = Str::upper(Str::random(5));

        $hq = Institute::create([
            'name' => 'Platform HQ '.$suffix,
            'code' => 'HQ-'.$suffix,
            'mobile' => '01700000000',
            'email' => 'hq.'.Str::lower($suffix).'@example.test',
            'status' => 'active',
        ]);

        return User::forceCreate([
            'name' => 'Platform '.ucfirst($platformRole),
            'email' => $platformRole.'.'.Str::lower($suffix).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $hq->id,
            'role' => 'admin',
            'is_super_admin' => true,
            'platform_role' => $platformRole,
        ]);
    }
}

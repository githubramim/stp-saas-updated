<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Institute;
use App\Models\PlatformAuditLog;
use App\Models\TenantDeletion;
use App\Models\User;
use App\Services\Ops\DatabaseBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class Part3OperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_reports_ok_when_dependencies_are_healthy(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local']);

        Cache::put(config('ops.health.heartbeat_key'), now()->toIso8601String(), now()->addDay());

        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database.status', 'ok')
            ->assertJsonPath('checks.cache.status', 'ok')
            ->assertJsonPath('checks.storage.status', 'ok')
            ->assertJsonPath('checks.scheduler.status', 'ok');
    }

    public function test_health_endpoint_can_be_protected_by_a_token(): void
    {
        Storage::fake('local');
        config([
            'filesystems.default' => 'local',
            'ops.health.token' => 'top-secret',
        ]);

        $this->getJson('/health')->assertForbidden();
        $this->getJson('/health?token=top-secret')->assertOk();
        $this->getJson('/health', ['X-Health-Token' => 'top-secret'])->assertOk();
    }

    public function test_scheduler_heartbeat_command_records_a_timestamp(): void
    {
        $this->artisan('ops:heartbeat')->assertExitCode(0);

        $this->assertNotNull(Cache::get(config('ops.health.heartbeat_key')));
    }

    public function test_backup_service_verifies_a_valid_archive(): void
    {
        Storage::fake('local');
        config(['ops.backup.disk' => 'local', 'ops.backup.path' => 'backups']);

        $sql = "CREATE TABLE users (id integer);\nINSERT INTO users VALUES (1);";
        Storage::disk('local')->put('backups/stp-test.sql.gz', gzencode($sql));

        $result = app(DatabaseBackupService::class)->verify('backups/stp-test.sql.gz');

        $this->assertSame('backups/stp-test.sql.gz', $result['path']);
        $this->assertSame(strlen($sql), $result['bytes']);
        $this->assertSame('backups/stp-test.sql.gz', app(DatabaseBackupService::class)->latest());
    }

    public function test_backup_service_rejects_a_corrupt_archive(): void
    {
        Storage::fake('local');
        config(['ops.backup.disk' => 'local']);

        Storage::disk('local')->put('backups/broken.sql.gz', 'not gzip');

        $this->expectException(RuntimeException::class);

        app(DatabaseBackupService::class)->verify('backups/broken.sql.gz');
    }

    public function test_audit_retention_command_prunes_old_rows(): void
    {
        DB::table('finance_audit_logs')->insert([
            'auditable_type' => 'App\\Models\\FinanceInvoice',
            'auditable_id' => 1,
            'action' => 'created',
            'created_at' => now()->subDays(90),
        ]);

        $this->assertSame(1, DB::table('finance_audit_logs')->count());

        $this->artisan('compliance:prune-audit-logs', ['--days' => 30])->assertExitCode(0);

        $this->assertSame(0, DB::table('finance_audit_logs')->count());
    }

    public function test_platform_can_export_a_tenant_without_leaking_secrets(): void
    {
        [$institute, $owner] = $this->makeTenant();
        $super = $this->makeSuperAdmin();

        $response = $this->actingAs($super)->get(route('platform.tenants.export', $institute));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json');

        $payload = json_decode($response->getContent(), true);
        $this->assertSame($institute->id, $payload['institute']['id']);
        $this->assertNotEmpty($payload['tables']['branches']);
        $this->assertSame($owner->email, $payload['users'][0]['email']);
        $this->assertArrayNotHasKey('password', $payload['users'][0]);
        $this->assertArrayNotHasKey('remember_token', $payload['users'][0]);
    }

    public function test_deleting_a_tenant_requires_the_matching_code_and_uses_a_retention_window(): void
    {
        [$institute] = $this->makeTenant();
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->delete(route('platform.tenants.destroy', $institute), ['confirm_code' => 'WRONG'])
            ->assertRedirect();

        $this->assertDatabaseHas('institutes', ['id' => $institute->id, 'deleted_at' => null]);

        $this->actingAs($super)
            ->delete(route('platform.tenants.destroy', $institute), ['confirm_code' => $institute->code])
            ->assertRedirect(route('platform.tenants.index'));

        // The tenant is soft-deleted: the row, its users and data are retained
        // for the configured window and can still be restored.
        $this->assertSoftDeleted('institutes', ['id' => $institute->id]);
        $this->assertDatabaseHas('users', ['institute_id' => $institute->id]);
        $this->assertDatabaseHas('platform_audit_logs', [
            'institute_id' => $institute->id,
            'action' => 'tenant.deleted',
        ]);

        $trashed = Institute::withTrashed()->findOrFail($institute->id);
        $this->assertNotNull($trashed->purge_after);

        // Purging before the retention window elapses is refused.
        $this->actingAs($super)
            ->delete(route('platform.tenants.purge', $trashed), ['confirm_code' => $institute->code])
            ->assertRedirect();
        $this->assertDatabaseHas('institutes', ['id' => $institute->id]);

        // After the window an owner can erase it permanently.
        $this->travel(31)->days();

        $this->actingAs($super)
            ->delete(route('platform.tenants.purge', $trashed), ['confirm_code' => $institute->code])
            ->assertRedirect(route('platform.tenants.index'));

        $this->assertDatabaseMissing('institutes', ['id' => $institute->id]);
        $this->assertDatabaseMissing('users', ['institute_id' => $institute->id]);
        $this->assertDatabaseHas('platform_audit_logs', ['action' => 'tenant.purged']);

        $audit = TenantDeletion::where('institute_id', $institute->id)->firstOrFail();
        $this->assertSame($institute->code, $audit->institute_code);
        $this->assertSame($super->id, $audit->deleted_by);
    }

    public function test_tenant_audit_rows_are_immutable(): void
    {
        [$institute] = $this->makeTenant();
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->delete(route('platform.tenants.destroy', $institute), ['confirm_code' => $institute->code]);

        $log = PlatformAuditLog::where('action', 'tenant.deleted')->firstOrFail();

        $this->expectException(\LogicException::class);

        $log->update(['description' => 'tampered']);
    }

    /**
     * @return array{0: Institute, 1: User, 2: Branch}
     */
    private function makeTenant(): array
    {
        $institute = Institute::create([
            'name' => 'Delete Me Institute',
            'code' => 'DEL001',
            'mobile' => '01700000000',
            'email' => 'delete@example.test',
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'institute_id' => $institute->id,
            'name' => 'Main Branch',
            'status' => 'active',
        ]);

        $owner = User::forceCreate([
            'name' => 'Owner',
            'email' => 'owner.delete@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'role' => 'admin',
        ]);

        return [$institute, $owner, $branch];
    }

    private function makeSuperAdmin(): User
    {
        return User::forceCreate([
            'name' => 'Platform Operator',
            'email' => 'operator@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_super_admin' => true,
        ]);
    }
}

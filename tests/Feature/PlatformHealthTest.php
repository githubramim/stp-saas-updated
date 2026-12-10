<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Institute;
use App\Models\User;
use App\Services\Ops\DatabaseBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class PlatformHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_health_page_is_restricted_to_health_roles(): void
    {
        $owner = $this->makeOperator('owner');
        $developer = $this->makeOperator('developer');
        $support = $this->makeOperator('support');
        $billing = $this->makeOperator('billing');
        [, $tenantUser] = $this->makeTenant('HEALTH');

        $this->actingAs($support)->get(route('platform.health.index'))->assertForbidden();
        $this->actingAs($billing)->get(route('platform.health.index'))->assertForbidden();
        $this->actingAs($tenantUser)->get(route('platform.health.index'))->assertForbidden();

        foreach ([$owner, $developer] as $operator) {
            $this->actingAs($operator)
                ->get(route('platform.health.index'))
                ->assertOk()
                ->assertSee('System health')
                ->assertSee('Overall platform readiness')
                ->assertSee('Queue &amp; scheduler', false)
                ->assertSee('Database backups')
                ->assertSee('Runtime information');
        }
    }

    public function test_manual_backup_creates_an_archive_and_records_an_audit_entry(): void
    {
        $developer = $this->makeOperator('developer');

        $this->mock(DatabaseBackupService::class, function (MockInterface $mock) {
            $mock->shouldReceive('create')->once()->andReturn([
                'path' => 'backups/stp-20261209-120000.sql.gz',
                'bytes' => 2048,
                'driver' => 'pgsql',
                'created_at' => now()->toIso8601String(),
            ]);
        });

        $this->actingAs($developer)
            ->post(route('platform.health.backup'))
            ->assertRedirect(route('platform.health.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.health.backup_created',
            'target_type' => 'platform_backup',
            'target_id' => 'backups/stp-20261209-120000.sql.gz',
            'actor_id' => $developer->id,
        ]);
    }

    public function test_backup_failure_is_reported_and_audited(): void
    {
        $owner = $this->makeOperator('owner');

        $this->mock(DatabaseBackupService::class, function (MockInterface $mock) {
            $mock->shouldReceive('create')->once()->andThrow(new RuntimeException('pg_dump is unavailable.'));
        });

        $this->actingAs($owner)
            ->post(route('platform.health.backup'))
            ->assertRedirect(route('platform.health.index'))
            ->assertSessionHasErrors('backup');

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.health.backup_failed',
            'actor_id' => $owner->id,
        ]);
    }

    public function test_restore_drill_verifies_the_latest_archive_and_caches_the_result(): void
    {
        $owner = $this->makeOperator('owner');
        Cache::forget('ops:backup:last_drill');

        $this->mock(DatabaseBackupService::class, function (MockInterface $mock) {
            $mock->shouldReceive('verifyLatest')->once()->andReturn([
                'path' => 'backups/stp-20261209-120000.sql.gz',
                'bytes' => 4096,
                'verified_at' => now()->toIso8601String(),
            ]);
        });

        $this->actingAs($owner)
            ->post(route('platform.health.drill'))
            ->assertRedirect(route('platform.health.index'))
            ->assertSessionHas('success');

        $drill = Cache::get('ops:backup:last_drill');

        $this->assertSame('passed', $drill['status']);
        $this->assertSame('backups/stp-20261209-120000.sql.gz', $drill['path']);

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.health.drill_passed',
            'target_id' => 'backups/stp-20261209-120000.sql.gz',
            'actor_id' => $owner->id,
        ]);
    }

    public function test_restore_drill_failure_is_cached_and_audited(): void
    {
        $owner = $this->makeOperator('owner');
        Cache::forget('ops:backup:last_drill');

        $this->mock(DatabaseBackupService::class, function (MockInterface $mock) {
            $mock->shouldReceive('verifyLatest')->once()->andThrow(new RuntimeException('No backups have been created yet.'));
        });

        $this->actingAs($owner)
            ->post(route('platform.health.drill'))
            ->assertRedirect(route('platform.health.index'))
            ->assertSessionHasErrors('backup');

        $this->assertSame('failed', Cache::get('ops:backup:last_drill')['status']);

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'platform.health.drill_failed',
            'actor_id' => $owner->id,
        ]);
    }

    private function makeOperator(string $role): User
    {
        $institute = Institute::create([
            'name' => 'Platform HQ',
            'code' => 'HQ-'.Str::upper(Str::random(5)),
            'mobile' => '01700000000',
            'email' => 'hq.'.Str::lower(Str::random(5)).'@example.test',
            'status' => 'active',
        ]);

        return User::forceCreate([
            'name' => 'Platform Operator',
            'email' => 'operator.'.Str::lower(Str::random(6)).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => 'admin',
            'is_super_admin' => true,
            'platform_role' => $role,
        ]);
    }

    /**
     * @return array{0: Institute, 1: User}
     */
    private function makeTenant(string $code): array
    {
        $suffix = Str::upper(Str::random(5));

        $institute = Institute::create([
            'name' => 'Tenant '.$code.' '.$suffix,
            'code' => $code.'-'.$suffix,
            'mobile' => '01700000000',
            'email' => strtolower($code).'.'.strtolower($suffix).'@example.test',
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'institute_id' => $institute->id,
            'name' => 'Main Branch',
            'status' => 'active',
        ]);

        $user = User::forceCreate([
            'name' => 'Owner '.$code,
            'email' => strtolower($code).'.owner.'.strtolower($suffix).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'role' => 'admin',
        ]);

        return [$institute, $user];
    }
}

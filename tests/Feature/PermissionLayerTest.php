<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_matrix_is_enforced(): void
    {
        [$institute, $admin] = $this->makeUser('admin');
        $accountant = $this->makeUser('accountant', $institute)[1];
        $staff = $this->makeUser('staff', $institute)[1];
        $trainer = $this->makeUser('trainer', $institute)[1];

        $this->assertTrue(Permissions::allows($admin, 'accounts.manage'));
        $this->assertTrue(Permissions::allows($accountant, 'accounts.manage'));
        $this->assertFalse(Permissions::allows($staff, 'accounts.manage'));
        $this->assertFalse(Permissions::allows($trainer, 'accounts.manage'));

        $this->assertTrue(Permissions::allows($staff, 'crm.manage'));
        $this->assertFalse(Permissions::allows($trainer, 'crm.manage'));

        $this->assertTrue(Permissions::allows($trainer, 'attendance.manage'));
        $this->assertFalse(Permissions::allows($trainer, 'payroll.manage'));
    }

    public function test_accounts_routes_require_the_accounts_ability(): void
    {
        [$institute] = $this->makeUser('admin');
        $accountant = $this->makeUser('accountant', $institute)[1];
        $trainer = $this->makeUser('trainer', $institute)[1];

        $this->actingAs($trainer)->get('/accounts')->assertForbidden();
        $this->actingAs($accountant)->get('/accounts')->assertOk();
    }

    public function test_branch_routes_require_the_branch_ability(): void
    {
        [$institute] = $this->makeUser('admin');
        $staff = $this->makeUser('staff', $institute)[1];
        $admin = $this->makeUser('admin', $institute)[1];

        $this->actingAs($staff)->get('/branches')->assertForbidden();
        $this->actingAs($admin)->get('/branches')->assertOk();
    }

    public function test_super_admin_bypasses_permission_checks(): void
    {
        $institute = Institute::create([
            'name' => 'Platform Tenant',
            'code' => 'PLATFORM',
            'mobile' => '01700000001',
            'email' => 'platform@example.test',
            'status' => 'active',
        ]);

        $super = User::forceCreate([
            'name' => 'Operator',
            'email' => 'operator@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            // A role that is denied finance access for normal users.
            'role' => 'staff',
            'is_super_admin' => true,
        ]);

        $this->assertTrue(Permissions::allows($super, 'accounts.manage'));
        $this->assertTrue(Permissions::allows($super, 'anything.at.all'));

        $this->actingAs($super)->get('/accounts')->assertOk();
    }

    /**
     * @return array{0: Institute, 1: User}
     */
    private function makeUser(string $role, ?Institute $institute = null): array
    {
        $institute ??= Institute::create([
            'name' => 'Perm '.strtoupper($role),
            'code' => 'PERM'.strtoupper(substr(md5($role.microtime()), 0, 6)),
            'mobile' => '01700000000',
            'email' => strtolower($role).'.'.substr(md5((string) microtime()), 0, 6).'@example.test',
            'status' => 'active',
        ]);

        $user = User::forceCreate([
            'name' => ucfirst($role),
            'email' => strtolower($role).'.'.substr(md5((string) microtime()), 0, 6).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => $role,
        ]);

        return [$institute, $user];
    }
}

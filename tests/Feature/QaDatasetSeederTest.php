<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\PlatformInvoice;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\QaDatasetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Guards the repeatable QA dataset used for manual end-to-end testing.
 */
class QaDatasetSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_three_tenants_with_full_module_data(): void
    {
        $this->seed(QaDatasetSeeder::class);

        $tenants = Institute::where('code', 'like', 'QA%')->orderBy('code')->get();

        $this->assertCount(3, $tenants);
        $this->assertSame(['QAGROW', 'QASTART', 'QATRIAL'], $tenants->pluck('code')->all());

        $this->assertSame(5, User::acrossInstitutes()->where('institute_id', $tenants[0]->id)->count());
        $this->assertSame(60, Student::acrossInstitutes()->where('reference_no', 'like', 'QA-%')->count());
        $this->assertSame(3, PlatformInvoice::whereIn(
            'institute_id',
            $tenants->pluck('id')->all()
        )->where('status', PlatformInvoice::STATUS_OPEN)->count());
    }

    public function test_seeding_twice_does_not_duplicate_rows(): void
    {
        $this->seed(QaDatasetSeeder::class);
        $first = $this->snapshot();

        $this->seed(QaDatasetSeeder::class);

        $this->assertSame($first, $this->snapshot());
    }

    public function test_every_tenant_admin_can_authenticate(): void
    {
        $this->seed(QaDatasetSeeder::class);

        foreach (['qa.growth.admin@stp.test', 'qa.starter.admin@stp.test', 'qa.trial.admin@stp.test'] as $email) {
            $user = User::acrossInstitutes()->where('email', $email)->firstOrFail();

            $this->assertTrue(Hash::check('password123', $user->password), $email.' password hash mismatch');

            $this->post('/login', [
                'email' => $email,
                'password' => 'password123',
            ])->assertRedirect(route('two-factor.challenge'));

            $this->post('/logout');
        }
    }

    public function test_platform_operators_carry_the_expected_roles(): void
    {
        $this->seed(QaDatasetSeeder::class);

        $expected = [
            'qa.owner@stp.test' => 'owner',
            'qa.support@stp.test' => 'support',
            'qa.billing@stp.test' => 'billing',
            'qa.developer@stp.test' => 'developer',
        ];

        foreach ($expected as $email => $role) {
            $user = User::acrossInstitutes()->where('email', $email)->firstOrFail();

            $this->assertTrue($user->isSuperAdmin());
            $this->assertSame($role, $user->platformRole());
        }
    }

    public function test_qa_reset_removes_every_qa_row(): void
    {
        $this->seed(QaDatasetSeeder::class);

        $this->artisan('qa:reset', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, Institute::withTrashed()->where('code', 'like', 'QA%')->count());
        $this->assertSame(0, User::acrossInstitutes()->where('email', 'like', 'qa.%@stp.test')->count());
        $this->assertSame(0, Student::acrossInstitutes()->where('reference_no', 'like', 'QA-%')->count());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function snapshot(): array
    {
        return Institute::where('code', 'like', 'QA%')
            ->orderBy('code')
            ->get()
            ->map(fn (Institute $institute) => [
                'code' => $institute->code,
                'users' => User::acrossInstitutes()->where('institute_id', $institute->id)->count(),
                'students' => Student::acrossInstitutes()->where('institute_id', $institute->id)->count(),
                'invoices' => PlatformInvoice::where('institute_id', $institute->id)->count(),
            ])
            ->all();
    }
}

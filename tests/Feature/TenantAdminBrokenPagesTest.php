<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Certificate;
use App\Models\Institute;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression coverage for tenant pages that were reachable from the menu and
 * routes but crashed for a regular tenant admin (STP Admin) during the manual
 * end-to-end pass.
 */
class TenantAdminBrokenPagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenant(string $tag = 'a'): array
    {
        $institute = Institute::create([
            'name' => 'QA Institute '.$tag,
            'code' => 'QA'.$tag,
            'mobile' => '0171111'.$tag,
            'email' => "qa{$tag}@test.com",
            'status' => 'active',
        ]);

        $user = User::forceCreate([
            'name' => 'Admin '.$tag,
            'email' => "admin.qa{$tag}@test.com",
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => 'admin',
        ]);

        return [$institute, $user];
    }

    public function test_profit_loss_page_renders_category_rows(): void
    {
        [$institute, $user] = $this->makeTenant('pl');

        Transaction::create([
            'institute_id' => $institute->id,
            'type' => 'income',
            'category' => 'QA Tuition',
            'amount' => 1500,
            'transaction_date' => now()->toDateString(),
        ]);

        Transaction::create([
            'institute_id' => $institute->id,
            'type' => 'expense',
            'category' => 'QA Utilities',
            'amount' => 400,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->actingAs($user)
            ->get('/accounts/profit-loss')
            ->assertOk()
            ->assertSee('QA Tuition')
            ->assertSee('QA Utilities');
    }

    public function test_accounts_salaries_page_renders_summary(): void
    {
        [, $user] = $this->makeTenant('sal');

        $this->actingAs($user)
            ->get('/accounts/salaries')
            ->assertOk()
            ->assertSee(__('Salary Sheet'));
    }

    public function test_branch_edit_page_renders(): void
    {
        [$institute, $user] = $this->makeTenant('br');

        $branch = Branch::create([
            'institute_id' => $institute->id,
            'name' => 'QA Branch Edit',
            'code' => 'QABR',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get("/branches/{$branch->id}/edit")
            ->assertOk()
            ->assertSee('QA Branch Edit');

        $this->actingAs($user)
            ->put("/branches/{$branch->id}", [
                'name' => 'QA Branch Updated',
                'code' => 'QABR',
                'status' => 'active',
            ])
            ->assertRedirect(route('branches.index'));

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'name' => 'QA Branch Updated',
        ]);
    }

    public function test_certificate_show_and_edit_pages_render(): void
    {
        [$institute, $user] = $this->makeTenant('cert');

        $certificate = Certificate::create([
            'institute_id' => $institute->id,
            'certificate_no' => 'QA-CERT-001',
            'title' => 'QA Certificate Of Completion',
            'issued_date' => now()->toDateString(),
            'verification_code' => 'QA-VERIFY-001',
        ]);

        $this->actingAs($user)
            ->get("/certificates/{$certificate->id}")
            ->assertOk()
            ->assertSee('QA Certificate Of Completion')
            ->assertSee('QA-CERT-001');

        $this->actingAs($user)
            ->get("/certificates/{$certificate->id}/edit")
            ->assertOk()
            ->assertSee('QA Certificate Of Completion');
    }
}

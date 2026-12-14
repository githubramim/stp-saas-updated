<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\QaDatasetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * End-to-end smoke crawl over the repeatable QA dataset. Proves that every
 * module page renders for the full-feature tenant and that the restricted
 * Starter plan is redirected to billing for paid modules.
 */
class QaTenantSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_growth_tenant_renders_every_module_page(): void
    {
        $this->seed(QaDatasetSeeder::class);

        $user = $this->tenantAdmin('qa.growth.admin@stp.test');

        $pages = [
            '/dashboard',
            '/students',
            '/applications',
            '/attendance',
            '/attendance/monthly-report',
            '/schedules',
            '/exams',
            '/assessment',
            '/assessment/question-bank',
            '/assessment/evaluations',
            '/assessment/results',
            '/fees',
            '/fees/plans',
            '/transactions',
            '/accounts',
            '/branches',
            '/hr',
            '/pbtm',
            '/pbtm/reports',
            '/crm',
            '/crm/leads',
            '/notifications',
            '/notices',
            '/support',
            '/resources',
            '/study-materials',
            '/certificates',
            '/id-cards',
            '/evaluations',
            '/billing',
            '/billing/plans',
        ];

        foreach ($pages as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk();
        }
    }

    public function test_starter_tenant_can_use_its_modules_and_is_redirected_from_paid_ones(): void
    {
        $this->seed(QaDatasetSeeder::class);

        $user = $this->tenantAdmin('qa.starter.admin@stp.test');

        // Included in the Starter plan.
        foreach (['/attendance', '/exams', '/fees', '/applications', '/notifications'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        // Growth-only modules redirect to the upgrade page.
        $paid = [
            '/crm',
            '/branches',
            '/transactions',
            '/accounts',
            '/hr',
            '/assessment/question-bank',
        ];

        foreach ($paid as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertRedirect(route('billing.plans'));
        }
    }

    public function test_growth_tenant_secondary_pages_and_exports_render(): void
    {
        $this->seed(QaDatasetSeeder::class);

        $user = $this->tenantAdmin('qa.growth.admin@stp.test');

        $pages = [
            '/profile',
            '/projects',
            '/institute/edit',
            '/accounts/accounts',
            '/accounts/assets-liabilities',
            '/accounts/audit',
            '/accounts/categories',
            '/accounts/coa',
            '/accounts/expenses',
            '/accounts/expenses/export',
            '/accounts/income',
            '/accounts/income/export',
            '/accounts/invoices',
            '/accounts/journals',
            '/accounts/profit-loss',
            '/accounts/profit-loss.csv',
            '/accounts/reports',
            '/accounts/reports/export',
            '/accounts/salaries',
            '/accounts/tax',
            '/assessment/question-bank/export',
            '/assessment/question-bank/template',
            '/attendance/monthly-report.csv',
            '/attendance/project-report',
            '/attendance/project-report.csv',
            '/certificates/bulk-template',
            '/crm/reminders',
            '/crm/leads/export',
            '/evaluations/report',
            '/fees/adjustments',
            '/fees/installments',
            '/fees/reminders',
            '/fees/students',
            '/hr/attendance',
            '/hr/employees',
            '/hr/employees/create',
            '/hr/leaves',
            '/hr/payroll',
            '/hr/performance',
            '/id-cards/editor',
            '/id-cards/print',
            '/pbtm/assets',
            '/pbtm/placements',
            '/pbtm/reports',
            '/pbtm/reports.csv',
            '/pbtm/stipends',
            '/pbtm/trainees',
            '/schedules/print',
            '/study-materials',
            '/transactions/export',
            '/billing/invoices',
        ];

        foreach ($pages as $url) {
            $response = $this->actingAs($user)->get($url);

            $this->assertLessThan(
                400,
                $response->getStatusCode(),
                $url.' returned HTTP '.$response->getStatusCode()
            );
        }
    }

    private function tenantAdmin(string $email): User
    {
        return User::acrossInstitutes()->where('email', $email)->firstOrFail();
    }
}

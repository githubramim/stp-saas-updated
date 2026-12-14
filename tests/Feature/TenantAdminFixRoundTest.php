<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Branch;
use App\Models\ChartOfAccount;
use App\Models\Course;
use App\Models\FeePlan;
use App\Models\FinanceCategory;
use App\Models\FinanceInvoice;
use App\Models\FinanceInvoicePayment;
use App\Models\Institute;
use App\Models\InternalEvaluation;
use App\Models\JournalEntry;
use App\Models\Notice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression coverage for the second round of tenant issues found while
 * exercising the app as a regular institute admin.
 */
class TenantAdminFixRoundTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenant(string $tag = 'x'): array
    {
        $institute = Institute::create([
            'name' => 'Fix Institute '.$tag,
            'code' => 'FIX'.$tag,
            'mobile' => '0172222'.$tag,
            'email' => "fix{$tag}@test.com",
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'institute_id' => $institute->id,
            'name' => 'Fix Branch '.$tag,
            'code' => 'BR'.$tag,
            'status' => 'active',
        ]);

        $user = User::forceCreate([
            'name' => 'Fix Admin '.$tag,
            'email' => "fix.admin{$tag}@test.com",
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'role' => 'admin',
        ]);

        return [$institute, $branch, $user];
    }

    public function test_notice_show_and_edit_pages_render(): void
    {
        [$institute, $branch, $user] = $this->makeTenant('notice');

        $notice = Notice::create([
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'created_by' => $user->id,
            'title' => 'Fix QA Notice',
            'body' => 'Notice body for the regression test.',
            'is_pinned' => true,
        ]);

        $this->actingAs($user)
            ->get("/notices/{$notice->id}")
            ->assertOk()
            ->assertSee('Fix QA Notice');

        $this->actingAs($user)
            ->get("/notices/{$notice->id}/edit")
            ->assertOk()
            ->assertSee('Fix QA Notice');

        $this->actingAs($user)
            ->put("/notices/{$notice->id}", [
                'title' => 'Fix QA Notice Updated',
                'body' => 'Updated body.',
            ])
            ->assertRedirect(route('notices.index'));

        $this->assertDatabaseHas('notices', [
            'id' => $notice->id,
            'title' => 'Fix QA Notice Updated',
        ]);
    }

    public function test_evaluation_edit_page_and_update_work(): void
    {
        [$institute, $branch, $user] = $this->makeTenant('eval');

        $project = Project::create([
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'name' => 'Fix Evaluation Project',
            'status' => 'active',
        ]);

        $course = Course::create([
            'institute_id' => $institute->id,
            'project_id' => $project->id,
            'name' => 'Fix Evaluation Course',
            'fee' => 0,
            'seat_capacity' => 30,
        ]);

        $batch = Batch::create([
            'institute_id' => $institute->id,
            'project_id' => $project->id,
            'course_id' => $course->id,
            'name' => 'Fix Evaluation Batch',
            'seat_capacity' => 20,
        ]);

        $trainer = User::forceCreate([
            'name' => 'Fix Trainer',
            'email' => 'fix.trainer@test.com',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'role' => 'trainer',
        ]);

        $evaluation = InternalEvaluation::forceCreate([
            'institute_id' => $institute->id,
            'batch_id' => $batch->id,
            'trainer_id' => $trainer->id,
            'rating_score' => 3,
            'review_comments' => 'Old comment',
            'is_anonymous' => false,
        ]);

        $this->actingAs($user)
            ->get("/evaluations/{$evaluation->id}/edit")
            ->assertOk()
            ->assertSee('Old comment');

        $this->actingAs($user)
            ->put("/evaluations/{$evaluation->id}", [
                'batch_id' => $batch->id,
                'trainer_id' => $trainer->id,
                'rating_score' => 5,
                'review_comments' => 'Updated comment',
            ])
            ->assertRedirect(route('evaluations.index'));

        $this->assertDatabaseHas('internal_evaluations', [
            'id' => $evaluation->id,
            'rating_score' => 5,
            'review_comments' => 'Updated comment',
        ]);
    }

    public function test_fee_plan_can_be_updated_and_deleted(): void
    {
        [$institute, $branch, $user] = $this->makeTenant('fee');

        $plan = FeePlan::forceCreate([
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'name' => 'Fix QA Fee Plan',
            'duration_months' => 3,
            'total_amount' => 3000,
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->put("/fees/plans/{$plan->id}", [
                'name' => 'Fix QA Fee Plan Updated',
                'duration_months' => 6,
                'total_amount' => 6000,
                'status' => 'inactive',
            ])
            ->assertRedirect(route('fees.plans'));

        $this->assertDatabaseHas('fee_plans', [
            'id' => $plan->id,
            'name' => 'Fix QA Fee Plan Updated',
            'duration_months' => 6,
            'status' => 'inactive',
        ]);

        $this->actingAs($user)
            ->delete("/fees/plans/{$plan->id}")
            ->assertRedirect(route('fees.plans'));

        $this->assertDatabaseMissing('fee_plans', ['id' => $plan->id]);
    }

    public function test_chart_of_account_can_be_updated(): void
    {
        [$institute, $branch, $user] = $this->makeTenant('coa');

        $account = ChartOfAccount::forceCreate([
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'code' => 'QA-5000',
            'name' => 'Fix QA Expense',
            'type' => 'expense',
            'normal_balance' => 'debit',
            'is_system' => false,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put("/accounts/coa/{$account->id}", [
                'code' => 'QA-5001',
                'name' => 'Fix QA Expense Updated',
                'type' => 'expense',
                'normal_balance' => 'debit',
                'is_active' => 1,
            ])
            ->assertRedirect(route('accounts.coa'));

        $this->assertDatabaseHas('chart_of_accounts', [
            'id' => $account->id,
            'code' => 'QA-5001',
            'name' => 'Fix QA Expense Updated',
        ]);
    }

    public function test_accounting_defaults_are_not_duplicated_across_branches(): void
    {
        [$institute, $branch, $user] = $this->makeTenant('coabranch');

        $secondBranch = Branch::create([
            'institute_id' => $institute->id,
            'name' => 'Fix Second Branch',
            'code' => 'BR2',
            'status' => 'active',
        ]);

        $service = app(\App\Services\AccountingService::class);

        // Seed the institute-wide defaults while the first branch is active.
        $service->ensureDefaults($institute->id, $branch->id);

        $count = ChartOfAccount::withoutGlobalScope('branch')
            ->where('institute_id', $institute->id)
            ->count();
        $this->assertSame(11, $count);

        // Switch the top-bar branch context and seed again. Chart of accounts is
        // institute-wide (unique on institute_id + code), so this used to retry
        // the insert under the second branch and hit the unique index.
        $this->actingAs($user);

        app()->instance('branch.scope.id', $secondBranch->id);

        $service->ensureDefaults($institute->id, $secondBranch->id);

        $this->assertSame(
            $count,
            ChartOfAccount::withoutGlobalScope('branch')
                ->where('institute_id', $institute->id)
                ->count()
        );
    }

    public function test_finance_category_kind_can_be_updated(): void
    {
        [$institute, $branch, $user] = $this->makeTenant('cat');

        $category = FinanceCategory::forceCreate([
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'kind' => 'income',
            'name' => 'Fix QA Category',
            'is_system' => false,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put("/accounts/categories/{$category->id}", [
                'kind' => 'expense',
                'name' => 'Fix QA Category Updated',
                'is_active' => 1,
            ])
            ->assertRedirect(route('accounts.categories'));

        $this->assertDatabaseHas('finance_categories', [
            'id' => $category->id,
            'kind' => 'expense',
            'name' => 'Fix QA Category Updated',
        ]);
    }

    public function test_project_update_without_status_keeps_the_existing_status(): void
    {
        [$institute, $branch, $user] = $this->makeTenant('proj');

        $project = Project::forceCreate([
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'name' => 'Fix QA Project',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->patch("/projects/{$project->id}", [
                'name' => 'Fix QA Project Updated',
            ])
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Fix QA Project Updated',
            'status' => 'active',
        ]);
    }

    public function test_validation_errors_return_to_an_ajax_loaded_form_not_the_dashboard(): void
    {
        [, , $user] = $this->makeTenant('ajax');

        // Simulate the form page being opened through an XHR navigation. This
        // used to leave the "previous URL" pointing at the dashboard, so a
        // failed POST bounced the user there and hid the validation errors.
        $this->actingAs($user)
            ->get('/accounts/income', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        $this->actingAs($user)
            ->post('/accounts/income', [])
            ->assertRedirect('/accounts/income')
            ->assertSessionHasErrors(['category', 'amount', 'transaction_date']);
    }

    public function test_finance_and_evaluation_list_pages_render(): void
    {
        [, , $user] = $this->makeTenant('pages');

        foreach ([
            '/fees/plans',
            '/accounts/coa',
            '/accounts/categories',
            '/evaluations',
        ] as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk();
        }
    }

    public function test_transaction_can_be_edited_from_the_index(): void
    {
        [$institute, $branch, $user] = $this->makeTenant('txn');

        $transaction = \App\Models\Transaction::forceCreate([
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'type' => 'income',
            'category' => 'Fix QA Fee',
            'amount' => 500,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->actingAs($user)
            ->get("/transactions/{$transaction->id}/edit")
            ->assertOk()
            ->assertSee('Fix QA Fee');

        $this->actingAs($user)
            ->put("/transactions/{$transaction->id}", [
                'type' => 'income',
                'category' => 'Fix QA Fee Updated',
                'amount' => 750,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'category' => 'Fix QA Fee Updated',
            'amount' => 750,
        ]);
    }

    public function test_voiding_a_partially_paid_invoice_clears_balances_and_reverses_entries(): void
    {
        [$institute, $branch, $user] = $this->makeTenant('invoice');

        $this->actingAs($user)
            ->post('/accounts/invoices', [
                'customer_name' => 'Fix QA Customer',
                'invoice_date' => now()->toDateString(),
                'items' => [
                    ['description' => 'Fix QA Service', 'quantity' => 1, 'unit_price' => 1000],
                ],
            ])
            ->assertRedirect();

        $invoice = FinanceInvoice::where('institute_id', $institute->id)->firstOrFail();
        $this->assertSame('1000.00', (string) $invoice->total_amount);

        $this->actingAs($user)
            ->post("/accounts/invoices/{$invoice->id}/payments", [
                'payment_date' => now()->toDateString(),
                'amount' => 500,
                'payment_method' => 'Cash',
            ])
            ->assertRedirect();

        $invoice->refresh();
        $this->assertSame('500.00', (string) $invoice->paid_amount);
        $this->assertSame('500.00', (string) $invoice->due_amount);
        $this->assertSame('partial', $invoice->status);

        $invoiceEntryId = $invoice->journal_entry_id;
        $paymentEntryId = FinanceInvoicePayment::where('invoice_id', $invoice->id)->value('journal_entry_id');
        $this->assertNotNull($invoiceEntryId);
        $this->assertNotNull($paymentEntryId);

        $this->actingAs($user)
            ->post("/accounts/invoices/{$invoice->id}/void")
            ->assertRedirect(route('accounts.invoices'));

        $invoice->refresh();
        $this->assertSame('void', $invoice->status);
        $this->assertSame('0.00', (string) $invoice->paid_amount);
        $this->assertSame('0.00', (string) $invoice->due_amount);

        $this->assertSame('reversed', JournalEntry::withoutGlobalScope('branch')->findOrFail($invoiceEntryId)->status);
        $this->assertSame('reversed', JournalEntry::withoutGlobalScope('branch')->findOrFail($paymentEntryId)->status);

        // A voided invoice must refuse further payments and stay at zero.
        $this->actingAs($user)
            ->post("/accounts/invoices/{$invoice->id}/payments", [
                'payment_date' => now()->toDateString(),
                'amount' => 100,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('0.00', (string) $invoice->fresh()->paid_amount);
    }
}

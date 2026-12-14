<?php

namespace Tests\Feature;

use App\Models\EmployeeLeave;
use App\Models\FeeInstallment;
use App\Models\Lead;
use App\Models\LeadFollowUp;
use App\Models\PlatformInvoice;
use App\Models\Plan;
use App\Models\SalarySheet;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\QaDatasetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Functional walk-throughs for the tenant modules that previously only had
 * page-render coverage: HR, CRM and finance transactions. Uses the repeatable
 * QA dataset so the numbers match the manual Q4 checks.
 */
class QaTenantWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $instituteId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QaDatasetSeeder::class);

        $this->admin = User::acrossInstitutes()
            ->where('email', 'qa.growth.admin@stp.test')
            ->firstOrFail();
        $this->instituteId = (int) $this->admin->institute_id;
    }

    public function test_hr_employee_attendance_leave_and_payroll_flow(): void
    {
        $email = 'qa.hr.'.Str::lower(Str::random(8)).'@stp.test';

        $this->actingAs($this->admin)->post('/hr/employees', [
            'name' => 'QA HR Employee',
            'email' => $email,
            'phone' => '01711111111',
            'role' => 'staff',
            'designation' => 'QA Officer',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'joining_date' => now()->toDateString(),
            'employment_type' => 'full_time',
            'department' => 'QA',
            'basic_salary' => 20000,
            'house_allowance' => 2000,
            'transport_allowance' => 1000,
            'other_allowance' => 0,
            'annual_leave_entitlement' => 12,
            'status' => 'active',
        ])->assertRedirect(route('hr.employees'));

        $employee = User::acrossInstitutes()->where('email', $email)->firstOrFail();
        $this->assertSame($this->instituteId, (int) $employee->institute_id);
        $this->assertSame((int) $this->admin->branch_id, (int) $employee->branch_id);
        $this->assertSame(23000.0, (float) $employee->monthly_salary);

        $today = now()->toDateString();

        $this->actingAs($this->admin)->post('/hr/attendance', [
            'date' => $today,
            'statuses' => [$employee->id => 'present'],
        ])->assertRedirect();

        $this->assertDatabaseHas('employee_attendances', [
            'user_id' => $employee->id,
            'date' => $today.' 00:00:00',
            'status' => 'present',
        ]);

        $this->actingAs($this->admin)->post('/hr/leaves', [
            'user_id' => $employee->id,
            'leave_type' => 'casual',
            'start_date' => $today,
            'end_date' => now()->addDay()->toDateString(),
            'reason' => 'QA leave request',
        ])->assertRedirect();

        $leave = EmployeeLeave::withoutGlobalScope('institute')
            ->where('user_id', $employee->id)
            ->firstOrFail();
        $this->assertSame(EmployeeLeave::STATUS_PENDING, $leave->status);
        $this->assertSame(2.0, (float) $leave->days);

        $this->actingAs($this->admin)
            ->put('/hr/leaves/'.$leave->id.'/status', ['status' => 'approved'])
            ->assertRedirect();

        $this->assertSame(EmployeeLeave::STATUS_APPROVED, $leave->fresh()->status);

        $month = now()->format('Y-m');

        $this->actingAs($this->admin)
            ->post('/hr/payroll/generate', ['month' => $month])
            ->assertRedirect();

        $this->assertDatabaseHas('salary_sheets', [
            'institute_id' => $this->instituteId,
            'user_id' => $employee->id,
            'month' => $month,
            'status' => SalarySheet::STATUS_DRAFT,
        ]);
    }

    public function test_crm_lead_without_project_or_assignee_stays_reachable_and_converts(): void
    {
        $phone = '018'.random_int(10000000, 99999999);

        // Regression: the create form allows no project and no assignee. Such a
        // lead used to 404 on every show/convert action because it could not
        // resolve to the active branch.
        $this->actingAs($this->admin)->post('/crm/leads', [
            'name' => 'QA Lead No Owner',
            'phone' => $phone,
            'source' => 'website',
            'interest' => 'QA course',
        ])->assertRedirect(route('crm.leads'));

        $lead = Lead::withoutGlobalScope('institute')->where('phone', $phone)->firstOrFail();
        $this->assertSame((int) $this->admin->id, (int) $lead->assigned_to);

        $this->actingAs($this->admin)->get('/crm/leads/'.$lead->id)->assertOk();

        $this->actingAs($this->admin)->post('/crm/leads/'.$lead->id.'/follow-ups', [
            'type' => 'call',
            'scheduled_at' => now()->addDay()->toDateTimeString(),
            'notes' => 'QA follow up',
        ])->assertRedirect(route('crm.leads.show', $lead));

        $followUp = LeadFollowUp::withoutGlobalScope('institute')
            ->where('lead_id', $lead->id)
            ->firstOrFail();

        $this->actingAs($this->admin)
            ->post('/crm/follow-ups/'.$followUp->id.'/complete', ['outcome' => 'Interested'])
            ->assertRedirect(route('crm.leads.show', $lead));

        $this->assertSame(LeadFollowUp::STATUS_DONE, $followUp->fresh()->status);

        $this->actingAs($this->admin)->post('/crm/leads/'.$lead->id.'/convert', [
            'name_en' => 'QA Converted Student',
            'contact' => $phone,
            'father_name_en' => 'QA Father',
            'mother_name_en' => 'QA Mother',
            'dob' => now()->subYears(20)->toDateString(),
            'gender' => 'Male',
            'id_type' => 'NID',
            'id_no' => 'QA-'.random_int(100000, 999999),
            'guardian_contact' => '01911111111',
            'guardian_relation' => 'Father',
        ])->assertRedirect(route('crm.leads.show', $lead));

        $lead->refresh();
        $this->assertSame(Lead::STATUS_CONVERTED, $lead->status);

        $student = Student::withoutGlobalScope('institute')
            ->findOrFail($lead->converted_student_id);
        $this->assertSame('applied', $student->status);
        $this->assertSame($phone, $student->contact);
        $this->assertSame($this->instituteId, (int) $student->institute_id);

        $this->actingAs($this->admin)->get('/crm/leads/export')->assertOk();
    }

    public function test_fee_installment_payment_posts_an_income_transaction(): void
    {
        $installment = FeeInstallment::withoutGlobalScope('institute')
            ->where('institute_id', $this->instituteId)
            ->where('branch_id', $this->admin->branch_id)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->firstOrFail();

        $this->actingAs($this->admin)->post('/fees/installments/'.$installment->id.'/payments', [
            'amount' => 100,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'Cash',
        ])->assertRedirect();

        $this->assertDatabaseHas('fee_payments', [
            'fee_installment_id' => $installment->id,
            'amount' => 100,
        ]);

        $this->assertDatabaseHas('transactions', [
            'institute_id' => $this->instituteId,
            'student_id' => $installment->student_id,
            'type' => 'income',
            'category' => 'Course Fees',
            'amount' => 100,
        ]);

        $this->assertGreaterThan(0, (float) $installment->fresh()->paid_amount);
    }

    public function test_finance_transaction_is_created_and_editable(): void
    {
        $this->actingAs($this->admin)->post('/transactions', [
            'type' => 'income',
            'category' => 'QA Tuition',
            'amount' => 1500,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'Cash',
        ])->assertRedirect(route('transactions.index'));

        $transaction = Transaction::withoutGlobalScope('institute')
            ->where('category', 'QA Tuition')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($this->instituteId, (int) $transaction->institute_id);
        $this->assertSame(1500.0, (float) $transaction->amount);

        $this->actingAs($this->admin)
            ->get('/transactions/'.$transaction->id.'/edit')
            ->assertOk()
            ->assertSee('QA Tuition');

        $this->actingAs($this->admin)
            ->put('/transactions/'.$transaction->id, [
                'type' => 'income',
                'category' => 'QA Tuition Revised',
                'amount' => 1750,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'category' => 'QA Tuition Revised',
            'amount' => 1750,
        ]);
    }

    public function test_starter_tenant_upgrades_to_growth_through_manual_billing(): void
    {
        $starterAdmin = User::acrossInstitutes()
            ->where('email', 'qa.starter.admin@stp.test')
            ->firstOrFail();
        $starterId = (int) $starterAdmin->institute_id;

        $subscription = Subscription::withoutGlobalScope('institute')
            ->where('institute_id', $starterId)
            ->firstOrFail();
        $starterPlan = Plan::where('code', 'starter')->firstOrFail();
        $growth = Plan::where('code', 'growth')->firstOrFail();

        $this->assertSame((int) $starterPlan->id, (int) $subscription->plan_id);

        // Choosing a plan with the offline gateway creates a payable invoice
        // and sends the tenant to it rather than straight to the gateway.
        $this->actingAs($starterAdmin)->post('/billing/plans/'.$growth->id.'/subscribe', [
            'gateway' => 'manual',
        ])->assertRedirect();

        $invoice = PlatformInvoice::withoutGlobalScope('institute')
            ->where('institute_id', $starterId)
            ->where('plan_id', $growth->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(PlatformInvoice::STATUS_OPEN, $invoice->status);
        $this->assertSame((float) $growth->priceForInterval('month'), (float) $invoice->total);

        // Another tenant must not be able to open or pay this invoice.
        $trialAdmin = User::acrossInstitutes()
            ->where('email', 'qa.trial.admin@stp.test')
            ->firstOrFail();
        $crossTenant = $this->actingAs($trialAdmin)->get(route('billing.invoice', $invoice));
        $this->assertSame(404, $crossTenant->status(), 'cross tenant invoice page');

        // The platform owner settles it, which is the only path that flips the
        // subscription onto the new plan. The container keeps the previous
        // request's tenant binding inside a single test process, so clear it
        // before switching operators (a real request starts with a fresh one).
        app()->forgetInstance('institute.scope.id');
        $owner = User::acrossInstitutes()->where('email', 'qa.owner@stp.test')->firstOrFail();
        $paid = $this->actingAs($owner)->post(route('platform.invoices.paid', $invoice));
        $this->assertContains($paid->status(), [201, 301, 302, 303, 307, 308], 'platform mark paid');

        $invoice->refresh();
        $this->assertSame(PlatformInvoice::STATUS_PAID, $invoice->status);
        $this->assertSame('manual', $invoice->gateway);
        $this->assertNotNull($invoice->paid_at);

        $subscription->refresh();
        $this->assertSame((int) $growth->id, (int) $subscription->plan_id);
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);

        // The academy modules that Starter blocked are now reachable.
        $this->assertSame(200, $this->actingAs($starterAdmin)->get('/accounts')->status(), 'accounts after upgrade');
        $this->assertSame(200, $this->actingAs($starterAdmin)->get('/hr/payroll')->status(), 'payroll after upgrade');
    }

    public function test_cancelling_and_resuming_a_subscription_keeps_access_until_period_end(): void
    {
        $subscription = Subscription::withoutGlobalScope('institute')
            ->where('institute_id', $this->instituteId)
            ->firstOrFail();

        $this->actingAs($this->admin)->post('/billing/cancel')->assertRedirect(route('billing.index'));

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_CANCELLED, $subscription->status);
        $this->assertTrue((bool) $subscription->cancel_at_period_end);
        $this->assertTrue($subscription->allowsAccess());

        $this->actingAs($this->admin)->post('/billing/resume')->assertRedirect(route('billing.index'));

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertFalse((bool) $subscription->cancel_at_period_end);
    }
}

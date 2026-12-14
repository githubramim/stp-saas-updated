<?php

namespace Tests\Feature;

use App\Mail\Billing\RenewalUpcomingMail;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Course;
use App\Models\Institute;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\PlatformInvoice;
use App\Models\Project;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Regression coverage for the MS2 platform gaps found during QA:
 * feature flags on every tiered module, user/student limit bypasses,
 * storage metering, plan-interval pricing and renewal notices.
 */
class PlanEnforcementTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_feature_flags_gate_every_tiered_module(): void
    {
        [$institute, $user] = $this->makeTenant();
        $plan = $this->makePlan(['features' => [Plan::FEATURE_EXAMS]]);
        $this->subscribe($institute, $plan);

        $blocked = [
            ['get', '/applications'],
            ['get', '/attendance'],
            ['get', '/attendance/monthly-report'],
            ['get', '/fees'],
            ['get', '/branches'],
            ['get', '/transactions'],
            ['get', '/accounts'],
        ];

        foreach ($blocked as [$method, $url]) {
            $this->actingAs($user)->{$method}($url)
                ->assertRedirect(route('billing.plans'))
                ->assertSessionHas('error');
        }

        // SMS sending is a plan feature too, not just a UI hint.
        $this->actingAs($user)
            ->post('/notifications/send-single')
            ->assertRedirect(route('billing.plans'))
            ->assertSessionHas('error');

        // The enabled feature keeps working.
        $this->actingAs($user)->get('/exams')->assertOk();
    }

    public function test_sidebar_hides_modules_outside_the_plan(): void
    {
        [$institute, $user] = $this->makeTenant();
        $plan = $this->makePlan([
            'features' => [
                Plan::FEATURE_ADMISSIONS,
                Plan::FEATURE_ATTENDANCE,
                Plan::FEATURE_FEES,
            ],
        ]);
        $this->subscribe($institute, $plan);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('href="'.route('attendance.index').'"', false)
            ->assertSee('href="'.route('fees.dashboard').'"', false)
            ->assertDontSee('href="'.route('crm.dashboard').'"', false)
            ->assertDontSee('href="'.route('branches.index').'"', false)
            ->assertDontSee('href="'.route('transactions.index').'"', false)
            ->assertDontSee('href="'.route('exams.index').'"', false);
    }

    public function test_onboarding_invite_respects_the_user_limit(): void
    {
        [$institute, $user] = $this->makeTenant();
        $plan = $this->makePlan(['max_users' => 1]);
        $this->subscribe($institute, $plan);

        $this->actingAs($user)
            ->post(route('onboarding.staff.invite'), [
                'name' => 'Blocked Staff',
                'email' => 'blocked.staff@example.test',
                'role' => 'trainer',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['email' => 'blocked.staff@example.test']);
    }

    public function test_crm_conversion_respects_the_student_limit(): void
    {
        [$institute, $user, $branch] = $this->makeTenant();
        $plan = $this->makePlan([
            'max_students' => 1,
            'features' => [Plan::FEATURE_CRM, Plan::FEATURE_ADMISSIONS],
        ]);
        $this->subscribe($institute, $plan);
        $project = Project::create([
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'name' => 'QA Project',
            'status' => 'active',
        ]);

        $course = Course::create([
            'institute_id' => $institute->id,
            'project_id' => $project->id,
            'name' => 'QA Course',
            'fee' => 1000,
            'seat_capacity' => 30,
            'status' => 'active',
        ]);

        $batch = Batch::create([
            'institute_id' => $institute->id,
            'project_id' => $project->id,
            'course_id' => $course->id,
            'name' => 'QA Batch',
            'seat_capacity' => 30,
            'status' => 'active',
        ]);

        Student::create([
            'institute_id' => $institute->id,
            'project_id' => $project->id,
            'branch_id' => $branch->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'name_en' => 'Existing Student',
            'father_name_en' => 'Father',
            'mother_name_en' => 'Mother',
            'contact' => '01711111111',
            'dob' => '2000-01-15',
            'gender' => 'male',
            'id_type' => 'nid',
            'id_no' => '1990123456',
            'guardian_contact' => '01722222222',
            'guardian_relation' => 'father',
            'reference_no' => 'QA-0001',
            'status' => 'admitted',
        ]);

        $lead = Lead::create([
            'institute_id' => $institute->id,
            'project_id' => $project->id,
            'name' => 'Blocked Lead',
            'phone' => '01733333333',
            'source' => Lead::SOURCE_WEBSITE,
            'status' => Lead::STATUS_QUALIFIED,
        ]);

        $this->actingAs($user)
            ->post(route('crm.leads.convert', $lead), [
                'name_en' => 'Blocked Lead',
                'contact' => '01733333333',
                'email' => 'blocked.lead@example.test',
                'father_name_en' => 'Father',
                'mother_name_en' => 'Mother',
                'dob' => '2000-01-15',
                'gender' => 'Male',
                'id_type' => 'NID',
                'id_no' => '1990999999',
                'guardian_contact' => '01744444444',
                'guardian_relation' => 'father',
                'course_id' => $course->id,
                'batch_id' => $batch->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($lead->fresh()->converted_student_id);
    }

    public function test_storage_quota_blocks_uploads_once_the_plan_is_full(): void
    {
        Storage::fake('public');

        [$institute, $user] = $this->makeTenant();
        $plan = $this->makePlan(['max_storage_mb' => 1]);
        $this->subscribe($institute, $plan);

        // Push the tenant just over its 1 MB quota before the request.
        Storage::disk('public')->put(
            'institutes/'.$institute->id.'/existing.bin',
            str_repeat('a', 1024 * 1024 + 1)
        );

        $this->actingAs($user)
            ->post('/notices', [
                'title' => 'Over quota',
                'body' => 'Should not be stored.',
                'attachment' => UploadedFile::fake()->create('notice.pdf', 50),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('notices', 0);
    }

    public function test_storage_quota_allows_uploads_under_the_limit(): void
    {
        Storage::fake('public');

        [$institute, $user] = $this->makeTenant();
        $plan = $this->makePlan(['max_storage_mb' => 10]);
        $this->subscribe($institute, $plan);

        $this->actingAs($user)
            ->post('/notices', [
                'title' => 'Inside quota',
                'body' => 'This upload fits.',
                'attachment' => UploadedFile::fake()->create('notice.pdf', 50),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('notices', 1);
    }

    public function test_price_for_interval_honours_the_plans_configured_interval(): void
    {
        config(['billing.annual_multiplier' => 10]);

        $monthly = $this->makePlan(['price' => 1000, 'billing_interval' => 'month']);
        $this->assertSame(1000.0, $monthly->priceForInterval('month'));
        $this->assertSame(10000.0, $monthly->priceForInterval('year'));

        $annual = $this->makePlan(['price' => 12000, 'billing_interval' => 'year']);
        $this->assertSame(12000.0, $annual->priceForInterval('year'));
        $this->assertSame(1000.0, $annual->priceForInterval('month'));
    }

    public function test_subscribe_defaults_to_the_plans_own_billing_interval(): void
    {
        [$institute, $user] = $this->makeTenant();
        $plan = $this->makePlan([
            'price' => 12000,
            'billing_interval' => 'year',
            'features' => [],
        ]);

        $this->actingAs($user)
            ->post(route('billing.subscribe', $plan), ['gateway' => 'manual'])
            ->assertRedirect();

        $invoice = PlatformInvoice::withoutGlobalScope('institute')->latest('id')->firstOrFail();

        $this->assertSame('year', $invoice->billing_interval);
        $this->assertSame(12000.0, (float) $invoice->total);
    }

    public function test_lifecycle_sends_one_renewal_notice_before_the_period_ends(): void
    {
        Mail::fake();

        [$institute] = $this->makeTenant();
        $plan = $this->makePlan();
        $this->subscribe($institute, $plan, [
            'current_period_end' => now()->addDay()->toDateString(),
        ]);

        $subscriptions = app(SubscriptionService::class);

        $first = $subscriptions->runLifecycle(notify: true);
        $this->assertSame(1, $first['notices']);
        Mail::assertSent(RenewalUpcomingMail::class, 1);

        // Re-running the lifecycle must not spam the tenant.
        $second = $subscriptions->runLifecycle(notify: true);
        $this->assertSame(0, $second['notices']);
        Mail::assertSent(RenewalUpcomingMail::class, 1);
    }

    /**
     * @return array{0: Institute, 1: User, 2: Branch}
     */
    private function makeTenant(): array
    {
        $suffix = Str::upper(Str::random(5));

        $institute = Institute::create([
            'name' => 'Enforcement Tenant',
            'code' => 'ENF-'.$suffix,
            'mobile' => '01700000000',
            'email' => 'tenant.'.strtolower($suffix).'@example.test',
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'institute_id' => $institute->id,
            'name' => 'Main Branch',
            'status' => 'active',
        ]);

        $user = User::forceCreate([
            'name' => 'Tenant Admin',
            'email' => 'admin.'.strtolower($suffix).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'role' => 'admin',
        ]);

        return [$institute, $user, $branch];
    }

    private function makePlan(array $overrides = []): Plan
    {
        return Plan::create(array_merge([
            'name' => 'Enforcement Plan',
            'code' => 'plan-'.Str::lower(Str::random(8)),
            'description' => 'Test plan',
            'price' => 1500,
            'currency' => 'BDT',
            'billing_interval' => 'month',
            'trial_days' => 14,
            'max_students' => 500,
            'max_branches' => 1,
            'max_users' => 5,
            'max_storage_mb' => 1024,
            'sms_credits' => 100,
            'features' => [],
            'is_active' => true,
        ], $overrides));
    }

    private function subscribe(Institute $institute, Plan $plan, array $overrides = []): Subscription
    {
        return Subscription::create(array_merge([
            'institute_id' => $institute->id,
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_start' => now()->toDateString(),
            'current_period_end' => now()->addMonth()->toDateString(),
        ], $overrides));
    }
}

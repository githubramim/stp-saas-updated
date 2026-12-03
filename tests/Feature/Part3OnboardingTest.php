<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Branch;
use App\Models\ChartOfAccount;
use App\Models\Course;
use App\Models\Institute;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\TaxRate;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Part3OnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_provisions_a_complete_tenant(): void
    {
        $this->seed(PlanSeeder::class);

        $this->post('/register', $this->registrationPayload())->assertRedirect('/dashboard');

        $institute = Institute::where('code', 'ONB001')->firstOrFail();
        $owner = User::where('email', 'owner@example.test')->firstOrFail();

        $this->assertSame($institute->id, $owner->institute_id);
        $this->assertSame('admin', $owner->role);
        $this->assertNotNull($owner->terms_accepted_at);

        $branch = Branch::where('institute_id', $institute->id)->firstOrFail();
        $this->assertSame($branch->id, $owner->branch_id);

        $this->assertDatabaseHas('chart_of_accounts', ['institute_id' => $institute->id, 'code' => '1000']);
        $this->assertDatabaseHas('finance_accounts', ['institute_id' => $institute->id, 'name' => 'Cash in Hand']);
        $this->assertSame(3, TaxRate::where('institute_id', $institute->id)->count());
        $this->assertDatabaseHas('tax_rates', ['institute_id' => $institute->id, 'name' => 'No Tax', 'is_default' => true]);

        $subscription = Subscription::withoutGlobalScope('institute')
            ->where('institute_id', $institute->id)
            ->firstOrFail();
        $this->assertSame(Subscription::STATUS_TRIALING, $subscription->status);

        $this->assertNull($institute->onboarding_completed_at);
    }

    public function test_dashboard_shows_the_setup_banner_until_onboarding_is_complete(): void
    {
        $this->seed(PlanSeeder::class);
        $this->post('/register', $this->registrationPayload())->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk()->assertSee('Finish setting up');

        $this->post('/onboarding/complete')->assertRedirect(route('dashboard'));

        $institute = Institute::where('code', 'ONB001')->firstOrFail();
        $this->assertNotNull($institute->onboarding_completed_at);

        $this->get('/dashboard')->assertOk()->assertDontSee('Finish setting up');
    }

    public function test_onboarding_page_renders_for_the_owner(): void
    {
        $this->seed(PlanSeeder::class);
        $this->post('/register', $this->registrationPayload());

        $this->get('/onboarding')
            ->assertOk()
            ->assertSee('First course')
            ->assertSee('First batch')
            ->assertSee('Invite staff');
    }

    public function test_owner_can_add_a_course_then_a_batch(): void
    {
        $this->seed(PlanSeeder::class);
        $this->post('/register', $this->registrationPayload());

        $institute = Institute::where('code', 'ONB001')->firstOrFail();

        $this->post('/onboarding/courses', [
            'name' => 'Electrical Installation',
            'duration' => '3 months',
            'fee' => 5000,
            'seat_capacity' => 30,
        ])->assertRedirect();

        $course = Course::where('institute_id', $institute->id)->firstOrFail();
        $this->assertSame('Electrical Installation', $course->name);
        $this->assertNotNull($course->project_id);

        $this->post('/onboarding/batches', [
            'course_id' => $course->id,
            'name' => 'EIM-01',
            'shift' => 'Morning',
            'seat_capacity' => 25,
            'start_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertSame(1, Batch::where('institute_id', $institute->id)->count());
        $this->assertSame(1, Project::where('institute_id', $institute->id)->count());
    }

    public function test_owner_can_invite_a_staff_member_by_email(): void
    {
        Notification::fake();

        $this->seed(PlanSeeder::class);
        $this->post('/register', $this->registrationPayload());

        $this->post('/onboarding/staff', [
            'name' => 'Trainer One',
            'email' => 'trainer@example.test',
            'role' => 'trainer',
            'designation' => 'Instructor',
        ])->assertRedirect();

        $invited = User::where('email', 'trainer@example.test')->firstOrFail();
        $this->assertSame('trainer', $invited->role);
        $this->assertNotNull($invited->invited_at);

        Notification::assertSentTo($invited, ResetPassword::class);
    }

    public function test_non_admin_cannot_open_the_onboarding_wizard(): void
    {
        $institute = Institute::create([
            'name' => 'Isolated Institute',
            'code' => 'ISO001',
            'mobile' => '01700000000',
            'email' => 'iso@example.test',
            'status' => 'active',
        ]);

        $staff = User::forceCreate([
            'name' => 'Staff Member',
            'email' => 'staff@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => 'staff',
        ]);

        $this->actingAs($staff)->get('/onboarding')->assertForbidden();
    }

    private function registrationPayload(): array
    {
        return [
            'institute_name' => 'Onboarding Institute',
            'institute_code' => 'ONB001',
            'mobile' => '01712345678',
            'admin_name' => 'Owner User',
            'email' => 'owner@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => true,
        ];
    }
}

<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Course;
use App\Models\Lead;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\QaDatasetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cross-tenant sweep against the seeded QA dataset: a tenant admin must not
 * reach another tenant's records through guessed URLs, and tenant-wide model
 * queries must only return their own rows.
 */
class QaCrossTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $growthAdmin;

    private User $starterAdmin;

    private int $growthId;

    private int $starterId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QaDatasetSeeder::class);

        $this->growthAdmin = User::acrossInstitutes()
            ->where('email', 'qa.growth.admin@stp.test')
            ->firstOrFail();
        $this->starterAdmin = User::acrossInstitutes()
            ->where('email', 'qa.starter.admin@stp.test')
            ->firstOrFail();

        $this->growthId = (int) $this->growthAdmin->institute_id;
        $this->starterId = (int) $this->starterAdmin->institute_id;
    }

    public function test_tenant_queries_never_return_another_tenants_rows(): void
    {
        $this->actingAs($this->growthAdmin);

        $this->assertSame(0, Student::where('institute_id', $this->starterId)->count());
        $this->assertSame(0, Course::where('institute_id', $this->starterId)->count());
        $this->assertSame(0, Batch::where('institute_id', $this->starterId)->count());
        $this->assertSame(0, Transaction::where('institute_id', $this->starterId)->count());

        // The active tenant's own rows remain visible.
        $this->assertGreaterThan(0, Student::where('institute_id', $this->growthId)->count());
        $this->assertGreaterThan(0, Course::where('institute_id', $this->growthId)->count());
    }

    public function test_growth_admin_cannot_open_starter_records_by_guessing_urls(): void
    {
        $starterCourse = Course::withoutGlobalScope('institute')
            ->where('institute_id', $this->starterId)
            ->firstOrFail();
        $starterBatch = Batch::withoutGlobalScope('institute')
            ->where('institute_id', $this->starterId)
            ->firstOrFail();
        $starterStudent = Student::withoutGlobalScope('institute')
            ->where('institute_id', $this->starterId)
            ->firstOrFail();
        $starterTransaction = Transaction::withoutGlobalScope('institute')
            ->where('institute_id', $this->starterId)
            ->firstOrFail();

        $this->actingAs($this->growthAdmin);

        $this->get('/courses/'.$starterCourse->id.'/edit')->assertNotFound();
        $this->get('/batches/'.$starterBatch->id.'/edit')->assertNotFound();
        $this->get('/applications/'.$starterStudent->id.'/print')->assertNotFound();
        $this->get('/transactions/'.$starterTransaction->id.'/edit')->assertNotFound();
    }

    public function test_starter_admin_cannot_open_growth_records_by_guessing_urls(): void
    {
        $growthCourse = Course::withoutGlobalScope('institute')
            ->where('institute_id', $this->growthId)
            ->firstOrFail();
        $growthBatch = Batch::withoutGlobalScope('institute')
            ->where('institute_id', $this->growthId)
            ->firstOrFail();
        $growthLead = Lead::withoutGlobalScope('institute')
            ->where('institute_id', $this->growthId)
            ->firstOrFail();

        $this->actingAs($this->starterAdmin);

        $this->get('/courses/'.$growthCourse->id.'/edit')->assertNotFound();
        $this->get('/batches/'.$growthBatch->id.'/edit')->assertNotFound();

        // CRM is not on the Starter plan at all; the lead also belongs to
        // another tenant, so binding rejects it before the plan gate runs.
        $this->get('/crm/leads/'.$growthLead->id)->assertNotFound();
    }

    public function test_listing_pages_only_show_the_active_tenants_data(): void
    {
        $starterCourse = Course::withoutGlobalScope('institute')
            ->where('institute_id', $this->starterId)
            ->firstOrFail();
        $growthCourse = Course::withoutGlobalScope('institute')
            ->where('institute_id', $this->growthId)
            ->firstOrFail();

        // Course names can repeat across tenants (both use TAM occupations),
        // so compare the tenant-scoped course codes instead.
        $this->actingAs($this->growthAdmin)
            ->get('/courses')
            ->assertOk()
            ->assertSee($growthCourse->course_code)
            ->assertDontSee($starterCourse->course_code);
    }
}

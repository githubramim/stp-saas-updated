<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AssessmentCriterion;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\Certificate;
use App\Models\ChartOfAccount;
use App\Models\Concerns\BelongsToInstitute;
use App\Models\Course;
use App\Models\EmployeeProfile;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamQuestion;
use App\Models\ExamResult;
use App\Models\FeePlan;
use App\Models\FinanceAccount;
use App\Models\FinanceInvoice;
use App\Models\FinanceInvoiceItem;
use App\Models\GradeScale;
use App\Models\Institute;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Lead;
use App\Models\Notice;
use App\Models\Notification;
use App\Models\Project;
use App\Models\Resource;
use App\Models\SalarySheet;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudyMaterial;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use LogicException;
use ReflectionClass;
use Tests\TestCase;

/**
 * Proves the tenant boundary from both directions:
 *
 *  - a user of institute A can never read a row that belongs to institute B,
 *  - a user of institute A can never create/update data owned by institute B,
 *  - every model that opts into BelongsToInstitute is actually constrained
 *    (the "no tenant predicate" regression guard),
 *  - the platform super admin is the only account that can cross tenants.
 */
class InstituteIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Institute $instituteA;

    private Institute $instituteB;

    private User $adminA;

    private User $adminB;

    /** @var array<string, Model> */
    private array $dataA = [];

    /** @var array<string, Model> */
    private array $dataB = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->instituteA = $this->makeInstitute('a');
        $this->instituteB = $this->makeInstitute('b');

        $this->adminA = $this->makeUser($this->instituteA, 'a');
        $this->adminB = $this->makeUser($this->instituteB, 'b');

        // Seed before authenticating: the tenant scope intentionally blocks
        // writes into another institute once a tenant user is active.
        $this->dataA = $this->seedTenant($this->instituteA, $this->adminA, 'a');
        $this->dataB = $this->seedTenant($this->instituteB, $this->adminB, 'b');
    }

    // ------------------------------------------------------------------ Reads

    public function test_tenant_rows_are_invisible_to_other_institutes(): void
    {
        $this->actingAs($this->adminA);

        foreach ($this->tenantRows() as $key => $class) {
            $own = $this->dataA[$key]->getKey();
            $foreign = $this->dataB[$key]->getKey();

            $visible = $class::query()
                ->pluck($class::make()->getKeyName())
                ->map(fn ($id) => (int) $id)
                ->all();

            $this->assertContains($own, $visible, class_basename($class).' hid its own tenant row.');
            $this->assertNotContains($foreign, $visible, class_basename($class).' leaked another tenant row.');
        }

        $this->actingAs($this->adminB);

        foreach ($this->tenantRows() as $key => $class) {
            $own = $this->dataB[$key]->getKey();
            $foreign = $this->dataA[$key]->getKey();

            $visible = $class::query()
                ->pluck($class::make()->getKeyName())
                ->map(fn ($id) => (int) $id)
                ->all();

            $this->assertContains($own, $visible, class_basename($class).' hid its own tenant row.');
            $this->assertNotContains($foreign, $visible, class_basename($class).' leaked another tenant row.');
        }
    }

    /**
     * Regression guard for new models: every model using the trait must add a
     * tenant predicate, even if a developer forgets to add a test for it.
     */
    public function test_every_tenant_model_query_is_scoped(): void
    {
        $this->actingAs($this->adminA);

        $checked = [];

        foreach ($this->tenantModelClasses() as $class) {
            $query = $class::query();
            $sql = strtolower($query->toSql());
            $bindings = array_map('intval', $query->getBindings());
            $name = class_basename($class);

            $this->assertTrue(
                str_contains($sql, 'institute_id') || str_contains($sql, ' exists '),
                "{$name} does not apply any tenant predicate: {$sql}"
            );

            $this->assertContains(
                $this->instituteA->id,
                $bindings,
                "{$name} is not bound to the active institute: {$sql}"
            );

            $checked[] = $name;
        }

        $this->assertGreaterThan(50, count($checked), 'Expected the isolation suite to scan every tenant model.');
    }

    public function test_global_grade_scales_stay_visible_without_exposing_overrides(): void
    {
        $global = GradeScale::forceCreate([
            'institute_id' => null,
            'min_percentage' => 0,
            'max_percentage' => 39.99,
            'grade_point' => 0,
            'grade_letter' => 'F-'.$this->instituteA->id,
        ]);

        $own = GradeScale::forceCreate([
            'institute_id' => $this->instituteA->id,
            'min_percentage' => 40,
            'max_percentage' => 59.99,
            'grade_point' => 2,
            'grade_letter' => 'D-'.$this->instituteA->id,
        ]);

        $foreign = GradeScale::forceCreate([
            'institute_id' => $this->instituteB->id,
            'min_percentage' => 60,
            'max_percentage' => 79.99,
            'grade_point' => 3,
            'grade_letter' => 'B-'.$this->instituteB->id,
        ]);

        $this->actingAs($this->adminA);

        $visible = GradeScale::query()->pluck('id')->map(fn ($id) => (int) $id)->all();

        $this->assertContains($global->id, $visible);
        $this->assertContains($own->id, $visible);
        $this->assertNotContains($foreign->id, $visible);
    }

    public function test_user_without_institute_fails_closed(): void
    {
        $orphan = User::forceCreate([
            'name' => 'Orphan Staff',
            'email' => 'orphan@test.com',
            'password' => bcrypt('password'),
            'institute_id' => null,
            'role' => 'staff',
        ]);

        $this->actingAs($orphan);

        $this->assertSame(0, Course::query()->count());
        $this->assertSame(0, Student::query()->count());
        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_super_admin_can_cross_institutes(): void
    {
        $super = User::forceCreate([
            'name' => 'Platform Owner',
            'email' => 'platform@test.com',
            'password' => bcrypt('password'),
            'institute_id' => null,
            'role' => 'admin',
            'is_super_admin' => true,
        ]);

        $this->actingAs($super);

        $this->assertSame(2, Course::query()->count());
        $this->assertNotNull(Course::query()->find($this->dataA['course']->id));
        $this->assertNotNull(Course::query()->find($this->dataB['course']->id));
    }

    // ----------------------------------------------------------------- Writes

    public function test_create_auto_fills_the_active_institute(): void
    {
        $this->actingAs($this->adminA);

        $course = Course::create([
            'name' => 'Auto Filled Course',
            'fee' => 1000,
            'seat_capacity' => 10,
        ]);

        $this->assertSame($this->instituteA->id, (int) $course->institute_id);
    }

    public function test_create_cannot_write_into_another_institute(): void
    {
        $this->actingAs($this->adminA);

        $this->expectException(LogicException::class);

        Course::create([
            'institute_id' => $this->instituteB->id,
            'name' => 'Injected Course',
        ]);
    }

    public function test_update_cannot_move_a_row_into_another_institute(): void
    {
        $this->actingAs($this->adminA);

        $course = Course::query()->findOrFail($this->dataA['course']->id);

        $this->expectException(LogicException::class);

        $course->update(['institute_id' => $this->instituteB->id]);
    }

    public function test_update_cannot_touch_a_row_loaded_through_the_bypass(): void
    {
        $this->actingAs($this->adminA);

        $foreign = Course::acrossInstitutes()->findOrFail($this->dataB['course']->id);

        $this->expectException(LogicException::class);

        $foreign->update(['name' => 'Hijacked']);
    }

    public function test_child_rows_must_reference_a_parent_in_the_active_institute(): void
    {
        $this->actingAs($this->adminA);

        $this->expectException(LogicException::class);

        ExamQuestion::create([
            'exam_id' => $this->dataB['exam']->id,
            'question' => 'Injected question',
        ]);
    }

    public function test_child_rows_can_reference_a_parent_in_the_same_institute(): void
    {
        $this->actingAs($this->adminA);

        $question = ExamQuestion::create([
            'exam_id' => $this->dataA['exam']->id,
            'question' => 'A legitimate question',
        ]);

        $this->assertDatabaseHas('exam_questions', ['id' => $question->id]);
    }

    public function test_child_rows_cannot_be_reparented_to_another_institute(): void
    {
        $this->actingAs($this->adminA);

        $answer = ExamAnswer::acrossInstitutes()
            ->where('exam_result_id', $this->dataA['result']->id)
            ->firstOrFail();

        $this->expectException(LogicException::class);

        $answer->update(['exam_result_id' => $this->dataB['result']->id]);
    }

    public function test_http_writes_ignore_an_injected_institute_id(): void
    {
        $this->actingAs($this->adminA)
            ->post('/courses', [
                'name' => 'HTTP Course',
                'fee' => 1500,
                'seat_capacity' => 12,
                'institute_id' => $this->instituteB->id,
            ])
            ->assertRedirect(route('courses.index'));

        $this->assertDatabaseHas('courses', [
            'name' => 'HTTP Course',
            'institute_id' => $this->instituteA->id,
        ]);

        $this->assertDatabaseMissing('courses', [
            'name' => 'HTTP Course',
            'institute_id' => $this->instituteB->id,
        ]);
    }

    public function test_http_requests_cannot_open_another_institutes_records(): void
    {
        $this->actingAs($this->adminA);

        $this->get('/courses/'.$this->dataB['course']->id.'/edit')->assertNotFound();
        $this->get('/batches/'.$this->dataB['batch']->id.'/edit')->assertNotFound();
        $this->get('/transactions/'.$this->dataB['transaction']->id.'/receipt')->assertNotFound();

        $this->get('/courses/'.$this->dataA['course']->id.'/edit')->assertOk();
    }

    // ---------------------------------------------------------------- Helpers

    /**
     * The representative row from each module family asserted at data level.
     * Child models with no institute_id column are included on purpose.
     *
     * @return array<string, class-string<Model>>
     */
    private function tenantRows(): array
    {
        return [
            'project' => Project::class,
            'course' => Course::class,
            'batch' => Batch::class,
            'student' => Student::class,
            'user' => User::class,
            'branch' => Branch::class,
            'schedule' => Schedule::class,
            'exam' => Exam::class,
            'result' => ExamResult::class,
            'question' => ExamQuestion::class,
            'answer' => ExamAnswer::class,
            'criterion' => AssessmentCriterion::class,
            'activity' => ActivityLog::class,
            'feePlan' => FeePlan::class,
            'transaction' => Transaction::class,
            'salary' => SalarySheet::class,
            'financeAccount' => FinanceAccount::class,
            'chartAccount' => ChartOfAccount::class,
            'journalEntry' => JournalEntry::class,
            'journalLine' => JournalLine::class,
            'invoice' => FinanceInvoice::class,
            'invoiceItem' => FinanceInvoiceItem::class,
            'lead' => Lead::class,
            'notice' => Notice::class,
            'notification' => Notification::class,
            'material' => StudyMaterial::class,
            'resource' => Resource::class,
            'certificate' => Certificate::class,
            'profile' => EmployeeProfile::class,
        ];
    }

    /**
     * @return array<int, class-string<Model>>
     */
    private function tenantModelClasses(): array
    {
        $classes = [];

        foreach (File::files(app_path('Models')) as $file) {
            $class = 'App\\Models\\'.pathinfo($file->getFilename(), PATHINFO_FILENAME);

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if (! $reflection->isInstantiable() || ! $reflection->isSubclassOf(Model::class)) {
                continue;
            }

            if (! in_array(BelongsToInstitute::class, class_uses_recursive($class), true)) {
                continue;
            }

            $classes[] = $class;
        }

        return $classes;
    }

    private function makeInstitute(string $tag): Institute
    {
        return Institute::create([
            'name' => 'Isolation Institute '.strtoupper($tag),
            'code' => 'ISO-'.strtoupper($tag),
            'mobile' => '01710000'.($tag === 'a' ? '01' : '02'),
            'email' => "isolation{$tag}@test.com",
            'status' => 'active',
        ]);
    }

    private function makeUser(Institute $institute, string $tag): User
    {
        return User::forceCreate([
            'name' => 'Admin '.strtoupper($tag),
            'email' => "admin.iso{$tag}@test.com",
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => 'admin',
        ]);
    }

    /**
     * @return array<string, Model>
     */
    private function seedTenant(Institute $institute, User $user, string $tag): array
    {
        $instituteId = $institute->id;
        $suffix = strtoupper($tag);

        $branch = Branch::forceCreate([
            'institute_id' => $instituteId,
            'name' => 'Branch '.$suffix,
            'code' => 'BR-'.$suffix,
        ]);

        $project = Project::forceCreate([
            'institute_id' => $instituteId,
            'branch_id' => $branch->id,
            'name' => 'Project '.$suffix,
            'code' => 'PROJ-'.$suffix,
            'status' => 'active',
        ]);

        $course = Course::forceCreate([
            'institute_id' => $instituteId,
            'project_id' => $project->id,
            'name' => 'Course '.$suffix,
            'fee' => 1000,
            'seat_capacity' => 30,
        ]);

        $batch = Batch::forceCreate([
            'institute_id' => $instituteId,
            'project_id' => $project->id,
            'course_id' => $course->id,
            'name' => 'Batch '.$suffix,
            'seat_capacity' => 30,
        ]);

        $student = Student::forceCreate([
            'institute_id' => $instituteId,
            'project_id' => $project->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'name_en' => 'Student '.$suffix,
            'father_name_en' => 'Father',
            'mother_name_en' => 'Mother',
            'contact' => '01711111111',
            'dob' => '2000-01-15',
            'gender' => 'male',
            'id_type' => 'nid',
            'id_no' => '1990'.$suffix,
            'guardian_contact' => '01722222222',
            'guardian_relation' => 'father',
            'reference_no' => 'STU-'.$suffix,
            'status' => 'admitted',
        ]);

        $schedule = Schedule::forceCreate([
            'institute_id' => $instituteId,
            'project_id' => $project->id,
            'batch_id' => $batch->id,
            'day_of_week' => 0,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'subject' => 'PHP '.$suffix,
        ]);

        $exam = Exam::forceCreate([
            'institute_id' => $instituteId,
            'project_id' => $project->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'title' => 'Exam '.$suffix,
            'exam_date' => '2026-10-03',
            'total_marks' => 100,
            'pass_marks' => 40,
            'created_by' => $user->id,
        ]);

        $question = ExamQuestion::forceCreate([
            'exam_id' => $exam->id,
            'question_type' => 'written',
            'question' => 'Question '.$suffix,
            'marks' => 10,
        ]);

        $result = ExamResult::forceCreate([
            'institute_id' => $instituteId,
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'total_marks' => 100,
            'obtained_marks' => 70,
            'percentage' => 70,
            'grade_point' => 3.5,
            'grade_letter' => 'A',
            'is_pass' => true,
        ]);

        $answer = ExamAnswer::forceCreate([
            'exam_result_id' => $result->id,
            'exam_question_id' => $question->id,
            'given_answer' => 'Answer '.$suffix,
            'marks_awarded' => 7,
        ]);

        $criterion = AssessmentCriterion::forceCreate([
            'exam_id' => $exam->id,
            'exam_question_id' => $question->id,
            'title' => 'Criterion '.$suffix,
            'marks' => 10,
        ]);

        $activity = ActivityLog::forceCreate([
            'student_id' => $student->id,
            'action' => 'applied',
            'description' => 'Activity '.$suffix,
            'performed_by' => $user->id,
        ]);

        $feePlan = FeePlan::forceCreate([
            'institute_id' => $instituteId,
            'branch_id' => $branch->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'name' => 'Fee Plan '.$suffix,
            'duration_months' => 1,
            'total_amount' => 1000,
        ]);

        $transaction = Transaction::forceCreate([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'type' => 'income',
            'category' => 'Admission',
            'amount' => 1000,
            'transaction_date' => '2026-10-03',
            'receipt_number' => 'RCPT-'.$suffix,
        ]);

        $salary = SalarySheet::forceCreate([
            'institute_id' => $instituteId,
            'user_id' => $user->id,
            'month' => '2026-10',
            'basic_salary' => 1000,
            'net_salary' => 1000,
        ]);

        $financeAccount = FinanceAccount::forceCreate([
            'institute_id' => $instituteId,
            'branch_id' => $branch->id,
            'name' => 'Cash '.$suffix,
            'type' => 'cash',
        ]);

        $chartAccount = ChartOfAccount::forceCreate([
            'institute_id' => $instituteId,
            'branch_id' => $branch->id,
            'code' => 'COA-'.$suffix,
            'name' => 'Revenue '.$suffix,
            'type' => 'revenue',
            'normal_balance' => 'credit',
        ]);

        $journalEntry = JournalEntry::forceCreate([
            'institute_id' => $instituteId,
            'branch_id' => $branch->id,
            'entry_no' => 'JE-'.$suffix,
            'entry_date' => '2026-10-03',
        ]);

        $journalLine = JournalLine::forceCreate([
            'journal_entry_id' => $journalEntry->id,
            'account_id' => $chartAccount->id,
            'finance_account_id' => $financeAccount->id,
            'debit' => 1000,
            'credit' => 0,
        ]);

        $invoice = FinanceInvoice::forceCreate([
            'institute_id' => $instituteId,
            'branch_id' => $branch->id,
            'invoice_no' => 'INV-'.$suffix,
            'invoice_date' => '2026-10-03',
        ]);

        $invoiceItem = FinanceInvoiceItem::forceCreate([
            'invoice_id' => $invoice->id,
            'description' => 'Item '.$suffix,
            'unit_price' => 1000,
            'line_total' => 1000,
        ]);

        $lead = Lead::forceCreate([
            'institute_id' => $instituteId,
            'project_id' => $project->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'name' => 'Lead '.$suffix,
            'phone' => '01733334444',
        ]);

        $notice = Notice::forceCreate([
            'institute_id' => $instituteId,
            'title' => 'Notice '.$suffix,
            'body' => 'Body '.$suffix,
        ]);

        $notification = Notification::forceCreate([
            'institute_id' => $instituteId,
            'user_id' => $user->id,
            'message_body' => 'Message '.$suffix,
        ]);

        $material = StudyMaterial::forceCreate([
            'institute_id' => $instituteId,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'uploaded_by' => $user->id,
            'title' => 'Material '.$suffix,
            'file_path' => 'materials/'.$tag.'.pdf',
        ]);

        $resource = Resource::forceCreate([
            'institute_id' => $instituteId,
            'resource_name' => 'Resource '.$suffix,
            'resource_code' => 'RES-'.$suffix,
            'location_lab' => 'Lab '.$suffix,
        ]);

        $certificate = Certificate::forceCreate([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'exam_id' => $exam->id,
            'certificate_no' => 'CERT-'.$suffix,
            'verification_code' => 'VERIFY-'.$suffix,
            'issued_date' => '2026-10-03',
        ]);

        $profile = EmployeeProfile::forceCreate([
            'institute_id' => $instituteId,
            'user_id' => $user->id,
            'employee_code' => 'EMP-'.$suffix,
        ]);

        return compact(
            'project',
            'course',
            'batch',
            'student',
            'user',
            'branch',
            'schedule',
            'exam',
            'result',
            'question',
            'answer',
            'criterion',
            'activity',
            'feePlan',
            'transaction',
            'salary',
            'financeAccount',
            'chartAccount',
            'journalEntry',
            'journalLine',
            'invoice',
            'invoiceItem',
            'lead',
            'notice',
            'notification',
            'material',
            'resource',
            'certificate',
            'profile',
        );
    }
}

<?php

namespace Tests\Feature;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Course;
use App\Models\ExamQuestion;
use App\Models\Institute;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use LogicException;
use ReflectionClass;
use Tests\TestCase;

/**
 * Proves the Part 1 promise: one institute can never read or write another
 * institute's rows.
 *
 * The first test walks every Eloquent model that carries an institute_id
 * column, inserts a row for two tenants, and asserts the active tenant sees
 * only its own row. The second test covers child tables that inherit tenancy
 * through a parent (exam questions, journal lines, etc.).
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private int $dummyCounter = 0;

    private static bool $foreignKeysDisabled = false;

    /**
     * SQLite enforces foreign keys by default, but this sweep intentionally
     * inserts a row per table without building every parent graph. Disable
     * enforcement for this class and drop any in-memory connection cached by
     * an earlier test class (the cached PDO would otherwise keep enforcing).
     */
    protected function setUpTraits()
    {
        if (config('database.default') === 'sqlite') {
            config(['database.connections.sqlite.foreign_key_constraints' => false]);

            if (! static::$foreignKeysDisabled) {
                RefreshDatabaseState::$inMemoryConnections = [];
                RefreshDatabaseState::$migrated = false;
                static::$foreignKeysDisabled = true;
            }
        }

        return parent::setUpTraits();
    }

    protected function tearDown(): void
    {
        $sqlite = $this->app !== null && config('database.default') === 'sqlite';

        parent::tearDown();

        if ($sqlite) {
            // Do not leak an FK-disabled in-memory database into other tests.
            RefreshDatabaseState::$inMemoryConnections = [];
            RefreshDatabaseState::$migrated = false;
            static::$foreignKeysDisabled = false;
        }
    }

    public function test_every_tenant_model_filters_other_institutes(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('The generic tenant sweep uses SQLite without foreign key enforcement.');
        }

        [$instituteA, $userA] = $this->makeInstitute('A');
        [$instituteB] = $this->makeInstitute('B');

        $this->actingAs($userA);

        $models = $this->tenantModelsWithInstituteColumn();

        $this->assertNotEmpty($models, 'No tenant models were discovered.');

        foreach ($models as $modelClass) {
            $model = new $modelClass;
            $table = $model->getTable();

            $idA = $this->insertRow($table, ['institute_id' => $instituteA->id]);
            $idB = $this->insertRow($table, ['institute_id' => $instituteB->id]);

            $this->assertNotNull(
                $modelClass::withoutGlobalScope('institute')->find($idB),
                "{$modelClass}: the tenant row was not inserted."
            );

            $this->assertSame(
                0,
                $modelClass::query()->where('institute_id', $instituteB->id)->count(),
                "{$modelClass}: a row from another institute was visible."
            );

            $this->assertNull(
                $modelClass::query()->find($idB),
                "{$modelClass}: find() returned another institute's row."
            );

            $this->assertNotNull(
                $modelClass::query()->find($idA),
                "{$modelClass}: the active institute's own row disappeared."
            );
        }

        // Sanity check: the authenticated user itself is still resolvable.
        $this->assertSame($instituteA->id, auth()->user()->institute_id);
    }

    public function test_child_models_inherit_tenancy_from_their_parent(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('The generic tenant sweep uses SQLite without foreign key enforcement.');
        }

        [$instituteA, $userA] = $this->makeInstitute('A');
        [$instituteB] = $this->makeInstitute('B');

        $examA = $this->insertRow('exams', ['institute_id' => $instituteA->id]);
        $examB = $this->insertRow('exams', ['institute_id' => $instituteB->id]);

        $questionA = $this->insertRow('exam_questions', ['exam_id' => $examA]);
        $questionB = $this->insertRow('exam_questions', ['exam_id' => $examB]);

        $attemptA = $this->insertRow('exam_attempts', ['institute_id' => $instituteA->id, 'exam_id' => $examA]);
        $attemptB = $this->insertRow('exam_attempts', ['institute_id' => $instituteB->id, 'exam_id' => $examB]);

        $answerA = $this->insertRow('exam_answers', ['exam_attempt_id' => $attemptA, 'exam_question_id' => $questionA]);
        $answerB = $this->insertRow('exam_answers', ['exam_attempt_id' => $attemptB, 'exam_question_id' => $questionB]);

        $criterionA = $this->insertRow('assessment_criteria', ['exam_id' => $examA]);
        $criterionB = $this->insertRow('assessment_criteria', ['exam_id' => $examB]);

        $invoiceA = $this->insertRow('finance_invoices', ['institute_id' => $instituteA->id]);
        $invoiceB = $this->insertRow('finance_invoices', ['institute_id' => $instituteB->id]);
        $itemA = $this->insertRow('finance_invoice_items', ['invoice_id' => $invoiceA]);
        $itemB = $this->insertRow('finance_invoice_items', ['invoice_id' => $invoiceB]);

        $entryA = $this->insertRow('journal_entries', ['institute_id' => $instituteA->id]);
        $entryB = $this->insertRow('journal_entries', ['institute_id' => $instituteB->id]);
        $lineA = $this->insertRow('journal_lines', ['journal_entry_id' => $entryA]);
        $lineB = $this->insertRow('journal_lines', ['journal_entry_id' => $entryB]);

        $studentA = $this->insertRow('students', ['institute_id' => $instituteA->id]);
        $studentB = $this->insertRow('students', ['institute_id' => $instituteB->id]);
        $logA = $this->insertRow('activity_logs', ['student_id' => $studentA]);
        $logB = $this->insertRow('activity_logs', ['student_id' => $studentB]);

        $this->actingAs($userA);

        $this->assertSame(0, \App\Models\ExamQuestion::whereKey($questionB)->count());
        $this->assertSame(1, \App\Models\ExamQuestion::whereKey($questionA)->count());

        $this->assertSame(0, \App\Models\ExamAnswer::whereKey($answerB)->count());
        $this->assertSame(1, \App\Models\ExamAnswer::whereKey($answerA)->count());

        $this->assertSame(0, \App\Models\AssessmentCriterion::whereKey($criterionB)->count());
        $this->assertSame(1, \App\Models\AssessmentCriterion::whereKey($criterionA)->count());

        $this->assertSame(0, \App\Models\FinanceInvoiceItem::whereKey($itemB)->count());
        $this->assertSame(1, \App\Models\FinanceInvoiceItem::whereKey($itemA)->count());

        $this->assertSame(0, \App\Models\JournalLine::whereKey($lineB)->count());
        $this->assertSame(1, \App\Models\JournalLine::whereKey($lineA)->count());

        $this->assertSame(0, \App\Models\ActivityLog::whereKey($logB)->count());
        $this->assertSame(1, \App\Models\ActivityLog::whereKey($logA)->count());
    }

    public function test_cross_tenant_writes_are_rejected(): void
    {
        [$instituteA, $userA] = $this->makeInstitute('A');
        [$instituteB] = $this->makeInstitute('B');

        $this->actingAs($userA);

        try {
            Course::create([
                'institute_id' => $instituteB->id,
                'name' => 'Foreign course',
                'fee' => 0,
                'seat_capacity' => 10,
            ]);

            $this->fail('A cross-tenant Course write was not rejected.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('cross-tenant write', $exception->getMessage());
        }

        // Omitting the tenant must auto-fill the authenticated tenant.
        $course = Course::create([
            'name' => 'Own course',
            'fee' => 0,
            'seat_capacity' => 10,
        ]);

        $this->assertSame($instituteA->id, $course->institute_id);
    }

    public function test_child_writes_with_a_foreign_parent_are_rejected(): void
    {
        [$instituteA, $userA] = $this->makeInstitute('A');
        [$instituteB] = $this->makeInstitute('B');

        $examB = $this->insertRow('exams', ['institute_id' => $instituteB->id]);

        $this->actingAs($userA);

        $this->expectException(LogicException::class);

        ExamQuestion::create([
            'exam_id' => $examB,
            'question' => 'Foreign question',
            'question_type' => 'written',
            'marks' => 1,
        ]);
    }

    public function test_super_admin_sees_all_institutes_and_passes_gates(): void
    {
        [$instituteA] = $this->makeInstitute('A');
        [$instituteB] = $this->makeInstitute('B');

        Course::withoutEvents(function () use ($instituteA) {
            Course::create([
                'institute_id' => $instituteA->id,
                'name' => 'A course',
                'fee' => 0,
                'seat_capacity' => 10,
            ]);
        });

        Course::withoutEvents(function () use ($instituteB) {
            Course::create([
                'institute_id' => $instituteB->id,
                'name' => 'B course',
                'fee' => 0,
                'seat_capacity' => 10,
            ]);
        });

        $super = User::forceCreate([
            'name' => 'Platform Operator',
            'email' => 'operator@example.test',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
        ]);

        $this->actingAs($super);

        $this->assertSame(2, Course::query()->count());
        $this->assertTrue(Gate::forUser($super)->allows('anything'));
    }

    /**
     * @return array<int, class-string<Model>>
     */
    private function tenantModelsWithInstituteColumn(): array
    {
        $models = [];

        foreach (File::files(app_path('Models')) as $file) {
            $class = 'App\\Models\\'.pathinfo($file->getFilename(), PATHINFO_FILENAME);

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract() || ! $reflection->isSubclassOf(Model::class)) {
                continue;
            }

            if (! in_array(BelongsToInstitute::class, class_uses_recursive($class), true)) {
                continue;
            }

            $model = new $class;

            if (! Schema::hasColumn($model->getTable(), 'institute_id')) {
                continue;
            }

            $models[] = $class;
        }

        sort($models);

        return $models;
    }

    /**
     * Insert a minimal row that satisfies every NOT NULL column without a
     * default. Foreign keys are intentionally not populated; the pragma is
     * disabled for this sweep.
     */
    private function insertRow(string $table, array $overrides): int
    {
        $row = [];

        foreach (Schema::getColumns($table) as $column) {
            $name = $column['name'];

            if ($name === 'id' || array_key_exists($name, $overrides)) {
                continue;
            }

            if (($column['nullable'] ?? false) === true) {
                continue;
            }

            if (($column['auto_increment'] ?? false) === true) {
                continue;
            }

            if (($column['default'] ?? null) !== null) {
                continue;
            }

            $row[$name] = $this->dummyValue($name, $column, $table);
        }

        $row = array_merge($row, $overrides);

        if (Schema::hasColumn($table, 'created_at') && ! array_key_exists('created_at', $row)) {
            $row['created_at'] = now();
        }

        if (Schema::hasColumn($table, 'updated_at') && ! array_key_exists('updated_at', $row)) {
            $row['updated_at'] = now();
        }

        return DB::table($table)->insertGetId($row);
    }

    private function dummyValue(string $name, array $column, string $table): mixed
    {
        $counter = ++$this->dummyCounter;
        $unique = strtolower($table).'_'.$counter;
        $type = strtolower($column['type_name'] ?? $column['type'] ?? 'string');

        if (str_contains($name, 'email')) {
            return $unique.'@example.test';
        }

        if ($name === 'password') {
            return bcrypt('password');
        }

        if (in_array($name, ['phone', 'mobile', 'contact', 'guardian_contact'], true)) {
            return '017'.str_pad((string) ($counter % 100000000), 8, '0', STR_PAD_LEFT);
        }

        if ($name === 'status') {
            return 'active';
        }

        if ($name === 'kind') {
            return 'income';
        }

        if ($name === 'code') {
            return 'C'.strtoupper(substr(md5($unique), 0, 8));
        }

        if (str_contains($type, 'bool')) {
            return false;
        }

        if (str_contains($type, 'int')) {
            // A per-row value keeps composite unique indexes (which often use
            // two foreign keys) from colliding during the sweep.
            return $counter;
        }

        if (str_contains($type, 'numeric') || str_contains($type, 'decimal') || str_contains($type, 'float') || str_contains($type, 'double') || str_contains($type, 'real')) {
            return 0;
        }

        if (str_contains($type, 'date') || str_contains($type, 'time')) {
            return now();
        }

        if (str_contains($type, 'json')) {
            return '{}';
        }

        return $unique;
    }

    /**
     * @return array{0: Institute, 1: User}
     */
    private function makeInstitute(string $tag): array
    {
        $institute = Institute::create([
            'name' => 'Tenant '.$tag,
            'code' => 'TENANT'.$tag,
            'mobile' => '0170000000'.$tag,
            'email' => 'tenant'.strtolower($tag).'@example.test',
            'status' => 'active',
        ]);

        $user = User::forceCreate([
            'name' => 'Admin '.$tag,
            'email' => 'admin'.strtolower($tag).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => 'admin',
        ]);

        return [$institute, $user];
    }
}

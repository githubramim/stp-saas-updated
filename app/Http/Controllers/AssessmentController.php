<?php

namespace App\Http\Controllers;

use App\Models\AssessmentCriterion;
use App\Models\AssessmentCriterionGrade;
use App\Models\AssessmentGrade;
use App\Models\AssessmentQuestion;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamAuditLog;
use App\Models\ExamQuestion;
use App\Models\ExamResult;
use App\Models\Project;
use App\Services\AssessmentAuditService;
use App\Services\AssessmentService;
use App\Support\Spreadsheet\XlsxReader;
use App\Support\TenantContext;
use App\Support\Spreadsheet\XlsxWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AssessmentController extends Controller
{
    public function __construct(
        private readonly AssessmentService $assessments,
        private readonly AssessmentAuditService $audit
    ) {}

    public function dashboard(Request $request)
    {
        $instituteId = (int) Auth::user()->institute_id;

        $exams = Exam::query()
            ->where('institute_id', $instituteId)
            ->get()
            ->each(fn (Exam $exam) => $exam->syncLifecycleStatus());

        $attempts = ExamAttempt::query()
            ->with(['exam', 'student'])
            ->where('institute_id', $instituteId)
            ->latest('id')
            ->get();

        $results = ExamResult::query()
            ->with('exam')
            ->where('institute_id', $instituteId)
            ->get();

        $pending = $attempts
            ->where('status', ExamAttempt::STATUS_SUBMITTED)
            ->filter(fn (ExamAttempt $attempt) => $attempt->hasPendingManualEvaluation());

        $graded = $results->where('is_absent', false);
        $passed = $graded->filter(fn (ExamResult $result) => $result->is_pass)->count();

        $trend = collect(range(5, 0))->map(function (int $monthsAgo) use ($attempts) {
            $month = now()->subMonths($monthsAgo);

            return [
                'label' => $month->format('M Y'),
                'attempts' => $attempts->filter(fn (ExamAttempt $attempt) => $attempt->started_at
                    && $attempt->started_at->between($month->copy()->startOfMonth(), $month->copy()->endOfMonth()))->count(),
            ];
        });

        $activities = $this->auditLogQuery($instituteId)->latest('created_at')->take(10)->get();
        $upcoming = $exams
            ->whereIn('status', [Exam::STATUS_PUBLISHED, Exam::STATUS_ONGOING])
            ->filter(fn (Exam $exam) => ! $exam->windowEnd() || $exam->windowEnd()->greaterThanOrEqualTo(now()))
            ->sortBy(fn (Exam $exam) => $exam->windowStart() ?? now())
            ->take(8)
            ->values();

        return view('assessment.dashboard', [
            'stats' => [
                'exams' => $exams->count(),
                'published' => $exams->where('status', Exam::STATUS_PUBLISHED)->count(),
                'ongoing' => $exams->where('status', Exam::STATUS_ONGOING)->count(),
                'completed' => $exams->where('status', Exam::STATUS_COMPLETED)->count(),
                'archived' => $exams->where('status', Exam::STATUS_ARCHIVED)->count(),
                'participants' => $attempts->pluck('student_id')->unique()->count(),
                'attempts' => $attempts->count(),
                'pending' => $pending->count(),
                'average' => $graded->isEmpty() ? 0 : round($graded->avg(fn (ExamResult $result) => (float) $result->percentage), 2),
                'passed' => $passed,
                'failed' => $graded->count() - $passed,
                'pass_rate' => $graded->isEmpty() ? 0 : round(($passed / $graded->count()) * 100, 2),
            ],
            'trend' => $trend,
            'outcome' => [
                ['label' => 'Passed', 'value' => $passed],
                ['label' => 'Failed', 'value' => $graded->count() - $passed],
            ],
            'activities' => $activities,
            'upcoming' => $upcoming,
        ]);
    }

    public function examSettings(Exam $exam)
    {
        $this->scopedExam($exam);

        $questions = $this->manageableBankQuery()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        return view('assessment.exam-settings', [
            'exam' => $exam->load(['questions' => fn ($q) => $q->with('criteria')]),
            'questions' => $questions,
        ]);
    }

    public function updateExamSettings(Request $request, Exam $exam)
    {
        $this->scopedExam($exam);
        abort_if($exam->isPublished(), 403, 'Revert the exam to draft before changing assessment settings.');

        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'attempt_limit' => ['required', 'integer', 'min:1', 'max:10'],
            'negative_marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'online_enabled' => ['nullable', 'boolean'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'allow_resume' => ['nullable', 'boolean'],
            'auto_submit' => ['nullable', 'boolean'],
            'result_release' => ['required', Rule::in([
                Exam::RESULT_RELEASE_IMMEDIATE, Exam::RESULT_RELEASE_AFTER_PUBLISH, Exam::RESULT_RELEASE_MANUAL,
            ])],
            'criteria' => ['nullable', 'array'],
            'criteria.*.id' => ['nullable', 'integer'],
            'criteria.*.question_id' => ['required_with:criteria', 'integer'],
            'criteria.*.title' => ['required_with:criteria', 'string', 'max:255'],
            'criteria.*.marks' => ['required_with:criteria', 'numeric', 'min:0.25', 'max:1000'],
        ]);

        abort_if($exam->attempts()->exists() && ! empty($validated['criteria']), 422, 'Evaluation criteria cannot be changed after attempts have started.');

        $questionIds = $exam->questions()->pluck('id')->all();

        foreach ($validated['criteria'] ?? [] as $criterion) {
            abort_if(! in_array((int) $criterion['question_id'], $questionIds, true), 422, 'Invalid criterion question.');
        }

        $exam->update([
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'duration_minutes' => (int) $validated['duration_minutes'],
            'attempt_limit' => (int) $validated['attempt_limit'],
            'negative_marks' => round((float) ($validated['negative_marks'] ?? 0), 2),
            'online_enabled' => (bool) ($validated['online_enabled'] ?? false),
            'shuffle_questions' => (bool) ($validated['shuffle_questions'] ?? false),
            'shuffle_options' => (bool) ($validated['shuffle_options'] ?? false),
            'allow_resume' => (bool) ($validated['allow_resume'] ?? true),
            'auto_submit' => (bool) ($validated['auto_submit'] ?? true),
            'result_release' => $validated['result_release'],
        ]);

        if (empty($validated['criteria'])) {
            $exam->criteria()->delete();
        } else {
            $keepIds = [];
            foreach ($validated['criteria'] as $index => $criterion) {
                $data = [
                    'exam_question_id' => (int) $criterion['question_id'],
                    'title' => $criterion['title'],
                    'marks' => round((float) $criterion['marks'], 2),
                    'display_order' => $index,
                ];

                $existing = $exam->criteria()->find($criterion['id'] ?? null);
                if ($existing) {
                    $existing->update($data);
                    $keepIds[] = $existing->id;
                } else {
                    $keepIds[] = $exam->criteria()->create($data)->id;
                }
            }

            $exam->criteria()->whereNotIn('id', $keepIds)->delete();
        }

        $this->audit->log((int) $exam->institute_id, 'exam.settings.updated', [
            'exam_id' => $exam->id,
            'user_id' => Auth::id(),
            'metadata' => ['online_enabled' => (bool) $exam->online_enabled],
        ]);

        return redirect()->route('assessment.exam-settings', $exam)->with('success', 'Assessment settings saved.');
    }

    public function attachBankQuestions(Request $request, Exam $exam)
    {
        $this->scopedExam($exam);
        abort_if($exam->isPublished(), 403, 'Revert the exam to draft before adding questions.');

        $validated = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer'],
        ]);

        $ids = array_values(array_unique($validated['question_ids']));
        $questions = $this->manageableBankQuery()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        abort_if($questions->count() !== count($ids), 422, 'One or more selected questions are invalid.');

        DB::transaction(function () use ($exam, $ids, $questions) {
            $order = (int) $exam->questions()->max('display_order');
            foreach ($ids as $id) {
                $question = $questions[$id];
                $order++;
                ExamQuestion::create($this->snapshotFromBank($question, $exam->id, $order));
            }
            $this->recalculateExam($exam);
        });

        $this->audit->log((int) $exam->institute_id, 'exam.questions.attached', [
            'exam_id' => $exam->id,
            'user_id' => Auth::id(),
            'metadata' => ['questions' => $ids],
        ]);

        return redirect()->route('assessment.exam-settings', $exam)
            ->with('success', count($ids).' question(s) added from the bank.');
    }

    public function duplicateBankQuestion(AssessmentQuestion $question)
    {
        $this->scopedBankQuestion($question);
        $this->assertCanManageQuestion($question, true);

        $copy = $question->replicate([
            'question_hash', 'created_at', 'updated_at',
        ]);
        $copy->question = trim((string) $question->question).' (Copy)';
        $copy->created_by = Auth::id();
        $copy->updated_by = Auth::id();
        $copy->is_active = true;
        $copy->save();

        $this->audit->log((int) $copy->institute_id, 'question.duplicated', [
            'user_id' => Auth::id(),
            'metadata' => ['source_question_id' => $question->id, 'question_id' => $copy->id],
        ]);

        return redirect()->route('assessment.question-bank.index')->with('success', 'Question duplicated.');
    }

    public function detachQuestion(Exam $exam, ExamQuestion $question)
    {
        $this->scopedExam($exam);
        abort_unless($question->exam_id === $exam->id, 404);
        abort_if($exam->isPublished() || $exam->attempts()->exists(), 403, 'This question can no longer be removed.');

        $question->criteria()->delete();
        $question->delete();
        $this->recalculateExam($exam);

        return redirect()->route('assessment.exam-settings', $exam)->with('success', 'Question removed.');
    }

    public function archive(Exam $exam)
    {
        $this->scopedExam($exam);
        $this->assertManager();

        $exam->update(['status' => Exam::STATUS_ARCHIVED]);
        $this->audit->log((int) $exam->institute_id, 'exam.archived', [
            'exam_id' => $exam->id,
            'user_id' => Auth::id(),
        ]);

        return redirect()->route('exams.index')->with('success', 'Exam archived.');
    }

    public function questionBank(Request $request)
    {
        $instituteId = (int) Auth::user()->institute_id;
        $filters = $request->only(['type', 'difficulty', 'course_id', 'search', 'tag', 'module', 'sort', 'direction', 'per_page']);

        $query = $this->manageableBankQuery()->with(['course', 'project', 'creator']);
        $this->applyBankFilters($query, $request);

        $sort = in_array($request->sort, ['created_at', 'marks', 'difficulty', 'question_type', 'question'], true) ? $request->sort : 'created_at';
        $direction = strtolower((string) $request->direction) === 'asc' ? 'asc' : 'desc';
        $perPage = max(10, min((int) $request->integer('per_page', 15), 100));

        $questions = $query->orderBy($sort, $direction)->orderByDesc('id')->paginate($perPage)->withQueryString();

        $baseStats = AssessmentQuestion::query()->forInstitute($instituteId);
        $stats = [
            'total' => (clone $baseStats)->count(),
            'mcq' => (clone $baseStats)->whereIn('question_type', [AssessmentQuestion::TYPE_MCQ, AssessmentQuestion::TYPE_MCQ_SINGLE, AssessmentQuestion::TYPE_TRUE_FALSE])->count(),
            'written' => (clone $baseStats)->whereIn('question_type', [AssessmentQuestion::TYPE_WRITTEN, AssessmentQuestion::TYPE_SHORT_ANSWER, AssessmentQuestion::TYPE_DESCRIPTIVE, AssessmentQuestion::TYPE_PRACTICAL, AssessmentQuestion::TYPE_FILL_IN_BLANKS, AssessmentQuestion::TYPE_MATCHING])->count(),
            'easy' => (clone $baseStats)->where('difficulty', 'easy')->count(),
            'medium' => (clone $baseStats)->where('difficulty', 'medium')->count(),
            'hard' => (clone $baseStats)->where('difficulty', 'hard')->count(),
            'recent' => (clone $baseStats)->with(['course', 'creator'])->latest('id')->limit(6)->get(),
        ];

        $tags = AssessmentQuestion::query()->forInstitute($instituteId)
            ->whereNotNull('tags')
            ->pluck('tags')
            ->flatMap(fn ($t) => is_array($t) ? $t : [])
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('assessment.question-bank', [
            'questions' => $questions,
            'courses' => Course::where('institute_id', $instituteId)->orderBy('name')->get(),
            'filters' => $filters,
            'stats' => $stats,
            'tags' => $tags,
            'types' => AssessmentQuestion::creatableTypes(),
        ]);
    }

    public function storeBankQuestion(Request $request)
    {
        $this->assertCanAccessBank();
        $validated = $this->validateBankQuestion($request);
        $referencePath = $this->storeReferenceFile($request);

        $payload = array_merge($validated, [
            'institute_id' => Auth::user()->institute_id,
            'project_id' => $validated['project_id'] ?: $this->projectId(),
            'reference_file_path' => $referencePath,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        if ($this->isDuplicateBankPayload($payload)) {
            throw ValidationException::withMessages(['question' => 'A similar question already exists in the bank.']);
        }

        $question = AssessmentQuestion::create($payload);

        $this->audit->log((int) $question->institute_id, 'question.created', [
            'user_id' => Auth::id(),
            'metadata' => ['question_id' => $question->id],
        ]);

        return redirect()->route('assessment.question-bank.index')->with('success', 'Question added to the bank.');
    }

    public function updateBankQuestion(Request $request, AssessmentQuestion $question)
    {
        $this->scopedBankQuestion($question);
        $this->assertCanManageQuestion($question);

        $validated = $this->validateBankQuestion($request, $question);
        $referencePath = $this->storeReferenceFile($request) ?? $question->reference_file_path;

        $payload = array_merge($validated, [
            'reference_file_path' => $referencePath,
            'updated_by' => Auth::id(),
        ]);
        if ($this->isDuplicateBankPayload($payload, $question->id)) {
            throw ValidationException::withMessages(['question' => 'A similar question already exists in the bank.']);
        }

        $question->update($payload);

        return redirect()->route('assessment.question-bank.index')->with('success', 'Question updated.');
    }

    public function destroyBankQuestion(AssessmentQuestion $question)
    {
        $this->scopedBankQuestion($question);
        $this->assertCanManageQuestion($question);

        abort_if($question->isUsedInPublishedExam(), 423, 'This question is used in a published exam and cannot be deleted.');

        if ($question->reference_file_path && Storage::disk('local')->exists($question->reference_file_path)) {
            Storage::disk('local')->delete($question->reference_file_path);
        }

        $question->delete();

        return redirect()->route('assessment.question-bank.index')->with('success', 'Question deleted.');
    }

    public function exportBankQuestions(Request $request)
    {
        $this->assertCanAccessBank();
        $query = $this->manageableBankQuery()->with(['course', 'project', 'creator']);
        $this->applyBankFilters($query, $request);
        $questions = $query->orderBy('id')->get();

        $rows = [$this->bankExportHeader()];
        foreach ($questions as $question) {
            $rows[] = $this->bankExportRow($question);
        }

        return $this->xlsxDownload($rows, 'question-bank-export.xlsx', $this->bankExportWidths());
    }

    public function bankTemplate()
    {
        $this->assertCanAccessBank();
        $rows = [
            $this->bankExportHeader(),
            ['mcq_single', 'What is 2 + 2?', 'Choose the correct answer.', '2', '0.5', 'easy', 'Mathematics', 'Arithmetic', 'Unit 1', 'Addition', 'Number sense', 'Apply addition', 'math,addition', 'Option 4', 'Option 3', 'Option 2', 'Option 1', 'a', 'no', '', '4', '', 'yes'],
            ['true_false', 'The earth is flat.', '', '1', '0', 'easy', 'Science', 'Astronomy', '', '', 'Scientific facts', 'Identify facts', 'science', 'True', 'False', '', '', 'b', 'no', '', 'False', '', 'yes'],
            ['fill_in_blanks', 'Laravel uses the ____ pattern and ____ for templates.', 'Use pipe for alternate answers.', '2', '0', 'medium', 'Programming', 'Laravel', 'Module 1', 'MVC', 'Framework basics', 'Explain Laravel', 'laravel,php', '', '', '', '', '', 'no', '', '', 'MVC|Blade', 'yes'],
            ['matching', 'Match countries to capitals.', '', '2', '0', 'medium', 'Geography', 'Capitals', '', '', '', '', 'geography', '', '', '', '', '', 'no', '', '', 'France=>Paris;Japan=>Tokyo', 'yes'],
        ];

        return $this->xlsxDownload($rows, 'question-bank-template.xlsx', $this->bankExportWidths());
    }

    public function importBankQuestions(Request $request)
    {
        $this->assertCanAccessBank();
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
        ]);

        $file = $request->file('file');
        $extension = strtolower((string) $file->getClientOriginalExtension());

        try {
            $rows = match ($extension) {
                'xlsx', 'xls' => XlsxReader::rows($file->getRealPath()),
                default => $this->csvRows($file->getRealPath()),
            };
        } catch (RuntimeException $exception) {
            return redirect()->route('assessment.question-bank.index')->with('error', $exception->getMessage());
        }

        if ($rows === []) {
            return redirect()->route('assessment.question-bank.index')->with('error', 'The uploaded file is empty.');
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows));
        $header = $this->normalizeImportHeader($header);
        if (! in_array('question_type', $header, true) || ! in_array('question', $header, true)) {
            return redirect()->route('assessment.question-bank.index')->with('error', 'Invalid template header. Download the latest template.');
        }

        $summary = ['total' => 0, 'success' => 0, 'failed' => 0, 'duplicate' => 0];
        $errors = [];
        $seenHashes = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $index => $row) {
                $row = array_values($row);
                if (count(array_filter($row, fn ($cell) => trim((string) $cell) !== '')) === 0) {
                    continue;
                }
                $summary['total']++;
                $line = $index + 2;
                $mapped = [];
                foreach ($header as $i => $key) {
                    $mapped[$key] = isset($row[$i]) ? trim((string) $row[$i]) : '';
                }

                try {
                    $payload = $this->validateImportedBankRow($mapped, $line);
                    $hash = $payload['question_hash'];
                    if (isset($seenHashes[$hash])) {
                        $summary['duplicate']++;
                        $errors[] = "Row {$line}: duplicate in file (same as row {$seenHashes[$hash]}).";
                        continue;
                    }
                    if ($this->isDuplicateBankPayload($payload)) {
                        $summary['duplicate']++;
                        $errors[] = "Row {$line}: duplicate question already exists in bank.";
                        continue;
                    }

                    AssessmentQuestion::create($payload);
                    $seenHashes[$hash] = $line;
                    $summary['success']++;
                } catch (ValidationException $e) {
                    $summary['failed']++;
                    $msg = collect($e->errors())->flatten()->implode(' ');
                    $errors[] = "Row {$line}: {$msg}";
                } catch (\Throwable $e) {
                    $summary['failed']++;
                    $errors[] = "Row {$line}: {$e->getMessage()}";
                }
            }

            if ($summary['failed'] > 0) {
                DB::rollBack();
                return redirect()->route('assessment.question-bank.index')
                    ->with('error', 'Import failed. No rows were saved.')
                    ->with('import_summary', $summary)
                    ->with('import_errors', array_slice($errors, 0, 100));
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $message = "Import complete. Total: {$summary['total']}, Successful: {$summary['success']}, Failed: {$summary['failed']}, Duplicate: {$summary['duplicate']}.";
        $redirect = redirect()->route('assessment.question-bank.index')->with('success', $message)->with('import_summary', $summary);
        if ($errors !== []) {
            $redirect->with('import_errors', array_slice($errors, 0, 100));
        }
        return $redirect;
    }

    public function evaluations(Request $request)
    {
        $attempts = ExamAttempt::query()
            ->with(['exam', 'student'])
            ->where('institute_id', Auth::user()->institute_id)
            ->where('status', '!=', ExamAttempt::STATUS_IN_PROGRESS)
            ->when($request->exam_id, fn ($q) => $q->where('exam_id', $request->exam_id))
            ->latest('id')
            ->paginate(15);

        $exams = Exam::where('institute_id', Auth::user()->institute_id)
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('assessment.evaluations', [
            'attempts' => $attempts,
            'exams' => $exams,
            'pending' => $attempts->getCollection()->filter(fn (ExamAttempt $attempt) => $attempt->hasPendingManualEvaluation())->count(),
        ]);
    }

    public function evaluationShow(ExamAttempt $attempt)
    {
        $this->scopedAttempt($attempt);

        $attempt->load([
            'exam', 'student',
            'answers.question' => fn ($q) => $q->with('criteria'),
            'criterionGrades', 'grades.grader',
        ]);

        return view('assessment.evaluation-show', [
            'attempt' => $attempt,
            'answers' => $attempt->answers->sortBy('question_order')->values(),
            'criteriaByQuestion' => $attempt->exam->criteria()->get()->groupBy('exam_question_id'),
            'manualAnswers' => $attempt->answers->filter(fn (ExamAnswer $answer) => ! $answer->question?->isAutoGradable())->values(),
        ]);
    }

    public function saveManualGrade(Request $request, ExamAttempt $attempt, ExamAnswer $answer)
    {
        $this->scopedAttempt($attempt);
        abort_unless($answer->exam_attempt_id === $attempt->id, 404);
        abort_if($answer->question?->isAutoGradable(), 422, 'This question type is graded automatically.');

        $validated = $request->validate([
            'marks' => ['required', 'numeric', 'min:0', 'max:'.$answer->question->marks],
            'feedback' => ['nullable', 'string', 'max:3000'],
        ]);

        $marks = round((float) $validated['marks'], 2);

        DB::transaction(function () use ($attempt, $answer, $marks, $validated) {
            $answer->update([
                'manual_marks' => $marks,
                'marks_awarded' => $marks,
                'feedback' => $validated['feedback'] ?? null,
                'graded_by' => Auth::id(),
                'graded_at' => now(),
            ]);

            AssessmentGrade::create([
                'institute_id' => $attempt->institute_id,
                'exam_attempt_id' => $attempt->id,
                'exam_answer_id' => $answer->id,
                'action' => 'manual_graded',
                'marks' => $marks,
                'feedback' => $validated['feedback'] ?? null,
                'graded_by' => Auth::id(),
            ]);

            $this->assessments->finalizeAttempt($attempt->fresh());
        });

        $this->audit->log((int) $attempt->institute_id, 'exam.answer.graded', [
            'exam_id' => $attempt->exam_id,
            'attempt_id' => $attempt->id,
            'user_id' => Auth::id(),
            'student_id' => $attempt->student_id,
            'metadata' => ['answer_id' => $answer->id, 'marks' => $marks],
        ]);

        return redirect()->route('assessment.evaluations.show', $attempt)->with('success', 'Grade saved.');
    }

    public function saveCriterionGrade(Request $request, ExamAttempt $attempt, AssessmentCriterion $criterion)
    {
        $this->scopedAttempt($attempt);
        abort_unless($criterion->exam_id === $attempt->exam_id, 404);

        $validated = $request->validate([
            'answer_id' => ['required', 'integer'],
            'marks' => ['required', 'numeric', 'min:0', 'max:'.$criterion->marks],
            'feedback' => ['nullable', 'string', 'max:3000'],
        ]);

        $answer = ExamAnswer::where('exam_attempt_id', $attempt->id)
            ->where('exam_question_id', $criterion->exam_question_id)
            ->findOrFail($validated['answer_id']);

        $marks = round((float) $validated['marks'], 2);

        DB::transaction(function () use ($attempt, $answer, $criterion, $marks, $validated) {
            AssessmentCriterionGrade::updateOrCreate([
                'exam_attempt_id' => $attempt->id,
                'assessment_criterion_id' => $criterion->id,
            ], [
                'institute_id' => $attempt->institute_id,
                'exam_answer_id' => $answer->id,
                'marks' => $marks,
                'feedback' => $validated['feedback'] ?? null,
                'graded_by' => Auth::id(),
                'graded_at' => now(),
            ]);

            $criterionTotal = (float) AssessmentCriterionGrade::where('exam_attempt_id', $attempt->id)
                ->where('exam_answer_id', $answer->id)
                ->sum('marks');

            $answer->update([
                'manual_marks' => round($criterionTotal, 2),
                'marks_awarded' => round($criterionTotal, 2),
                'feedback' => $validated['feedback'] ?? $answer->feedback,
                'graded_by' => Auth::id(),
                'graded_at' => now(),
            ]);

            AssessmentGrade::create([
                'institute_id' => $attempt->institute_id,
                'exam_attempt_id' => $attempt->id,
                'exam_answer_id' => $answer->id,
                'action' => 'criterion_graded',
                'marks' => $marks,
                'feedback' => $validated['feedback'] ?? null,
                'graded_by' => Auth::id(),
            ]);

            $this->assessments->finalizeAttempt($attempt->fresh());
        });

        return redirect()->route('assessment.evaluations.show', $attempt)->with('success', 'Criterion grade saved.');
    }

    public function results(Request $request)
    {
        $exams = Exam::query()
            ->withCount(['results', 'attempts'])
            ->where('institute_id', Auth::user()->institute_id)
            ->when($request->exam_id, fn ($q) => $q->where('id', $request->exam_id))
            ->orderByDesc('exam_date')
            ->paginate(15);

        return view('assessment.results', [
            'exams' => $exams,
            'allExams' => Exam::where('institute_id', Auth::user()->institute_id)->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function resultAttempt(ExamAttempt $attempt)
    {
        $this->scopedAttempt($attempt);

        $attempt->load([
            'exam', 'student', 'answers.question', 'criterionGrades.criterion',
            'grades.grader', 'result',
        ]);

        return view('assessment.result-detail', ['attempt' => $attempt]);
    }

    public function resultsCsv(Exam $exam)
    {
        $this->scopedExam($exam);

        $rows = [['Attempt', 'Reference No', 'Student', 'Started', 'Submitted', 'Auto', 'Manual', 'Obtained', 'Total', '%', 'Result', 'Status']];

        foreach ($exam->attempts()->with('student')->orderBy('id')->get() as $attempt) {
            $rows[] = [
                $attempt->attempt_number,
                $attempt->student->reference_no,
                $attempt->student->name_en,
                $attempt->started_at?->format('Y-m-d H:i:s'),
                $attempt->submitted_at?->format('Y-m-d H:i:s'),
                $attempt->auto_score,
                $attempt->manual_score,
                $attempt->obtained_marks,
                $attempt->total_marks,
                $attempt->result?->percentage ?? 0,
                $attempt->is_pass ? 'Pass' : 'Fail',
                $attempt->status,
            ];
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'assessment-results-'.$exam->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function publishResults(Exam $exam)
    {
        $this->scopedExam($exam);
        $this->assertManager();

        $count = $this->assessments->publishResults($exam);

        return redirect()->route('exams.results', $exam)
            ->with('success', "Results published for {$count} student(s).");
    }

    public function answerFile(ExamAnswer $answer)
    {
        return $this->serveAnswerFile($answer, false);
    }

    public function answerDownload(ExamAnswer $answer)
    {
        return $this->serveAnswerFile($answer, true);
    }

    private function serveAnswerFile(ExamAnswer $answer, bool $download)
    {
        $answer->loadMissing('attempt.exam', 'attempt.student');
        $this->assertBranchContext($answer, ['attempt.student', 'attempt.exam.project']);

        abort_unless($answer->file_path && Storage::disk('local')->exists($answer->file_path), 404, 'File not found.');

        $name = $answer->file_name ?: basename($answer->file_path);

        return $download
            ? Storage::disk('local')->download($answer->file_path, $name)
            : Storage::disk('local')->response($answer->file_path, $name);
    }

    private function validateBankQuestion(Request $request, ?AssessmentQuestion $question = null): array
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer'],
            'course_id' => ['nullable', 'integer'],
            'subject' => ['nullable', 'string', 'max:100'],
            'module_name' => ['nullable', 'string', 'max:150'],
            'unit_name' => ['nullable', 'string', 'max:150'],
            'topic' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'competency' => ['nullable', 'string', 'max:255'],
            'learning_outcome' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable'],
            'question_type' => ['required', Rule::in(array_keys(AssessmentQuestion::creatableTypes()))],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'question' => ['required', 'string', 'max:5000'],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'marks' => ['required', 'numeric', 'min:0.25', 'max:1000'],
            'negative_marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'option_a' => ['nullable', 'string', 'max:1000'],
            'option_b' => ['nullable', 'string', 'max:1000'],
            'option_c' => ['nullable', 'string', 'max:1000'],
            'option_d' => ['nullable', 'string', 'max:1000'],
            'correct_option' => ['nullable', Rule::in(['a', 'b', 'c', 'd'])],
            'correct_options' => ['nullable', 'array'],
            'correct_options.*' => [Rule::in(['a', 'b', 'c', 'd'])],
            'multiple_correct' => ['nullable', 'boolean'],
            'correct_answer' => ['nullable', 'string', 'max:5000'],
            'answer_meta' => ['nullable'],
            'is_active' => ['nullable', 'boolean'],
            'reference_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        $validated['question_type'] = AssessmentQuestion::normalizeType($validated['question_type']);
        $validated['tags'] = AssessmentQuestion::normalizeTags($validated['tags'] ?? []);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);
        $validated['project_id'] = ($validated['project_id'] ?? null) ?: $this->projectId();
        $validated['negative_marks'] = max(0, (float) ($validated['negative_marks'] ?? 0));
        $validated['answer_meta'] = $this->normalizeAnswerMeta($validated['answer_meta'] ?? null, $validated['question_type'], $request);

        $this->validateTypeSpecificPayload($validated, $question);

        $model = $question ? $question->replicate() : new AssessmentQuestion();
        $model->fill($validated);
        $validated['question_hash'] = $model->computeHash();

        return $validated;
    }

    private function validateTypeSpecificPayload(array &$validated, ?AssessmentQuestion $question = null): void
    {
        $type = $validated['question_type'];

        if (in_array($type, [AssessmentQuestion::TYPE_MCQ_SINGLE, AssessmentQuestion::TYPE_MCQ], true)) {
            $options = array_filter([$validated['option_a'] ?? null, $validated['option_b'] ?? null, $validated['option_c'] ?? null, $validated['option_d'] ?? null], fn ($v) => trim((string) $v) !== '');
            if (count($options) < 2) {
                throw ValidationException::withMessages(['option_a' => 'Provide at least two answer options.']);
            }
            $multiple = (bool) ($validated['multiple_correct'] ?? false);
            $single = ! empty($validated['correct_option']);
            $multi = ! empty($validated['correct_options']);
            if (($multiple && ! $multi) || (! $multiple && ! $single)) {
                throw ValidationException::withMessages(['correct_option' => 'Select the correct option(s) for an MCQ.']);
            }
            if (! $multiple) {
                $validated['correct_options'] = null;
            } else {
                $validated['correct_option'] = null;
            }
            $validated['correct_answer'] = null;
            $validated['answer_meta'] = null;
            return;
        }

        if ($type === AssessmentQuestion::TYPE_TRUE_FALSE) {
            $validated['option_a'] = ($validated['option_a'] ?? null) ?: 'True';
            $validated['option_b'] = ($validated['option_b'] ?? null) ?: 'False';
            $validated['option_c'] = null;
            $validated['option_d'] = null;
            $validated['multiple_correct'] = false;
            $validated['correct_options'] = null;
            if (! in_array($validated['correct_option'] ?? null, ['a', 'b'], true)) {
                throw ValidationException::withMessages(['correct_option' => 'Select True or False as the correct answer.']);
            }
            $validated['correct_answer'] = $validated['correct_option'] === 'a' ? 'True' : 'False';
            $validated['answer_meta'] = null;
            return;
        }

        // Non-choice types
        $validated['option_a'] = $validated['option_b'] = $validated['option_c'] = $validated['option_d'] = null;
        $validated['correct_option'] = null;
        $validated['correct_options'] = null;
        $validated['multiple_correct'] = false;

        if ($type === AssessmentQuestion::TYPE_FILL_IN_BLANKS) {
            $blanks = $validated['answer_meta']['blanks'] ?? [];
            if (! is_array($blanks) || count(array_filter($blanks, fn ($b) => trim((string) (is_array($b) ? implode('', $b) : $b)) !== '')) === 0) {
                throw ValidationException::withMessages(['correct_answer' => 'Provide at least one blank answer.']);
            }
            $validated['correct_answer'] = collect($blanks)->map(fn ($b) => is_array($b) ? implode('||', array_map('trim', $b)) : trim((string) $b))->implode('|');
            return;
        }

        if ($type === AssessmentQuestion::TYPE_MATCHING) {
            $pairs = $validated['answer_meta']['pairs'] ?? [];
            $pairs = array_values(array_filter(is_array($pairs) ? $pairs : [], fn ($p) => trim((string) ($p['left'] ?? '')) !== '' && trim((string) ($p['right'] ?? '')) !== ''));
            if (count($pairs) < 2) {
                throw ValidationException::withMessages(['answer_meta' => 'Provide at least two matching pairs.']);
            }
            $validated['answer_meta'] = ['pairs' => $pairs];
            $validated['correct_answer'] = collect($pairs)->map(fn ($p) => trim($p['left']).'=>'.trim($p['right']))->implode('; ');
            return;
        }

        // Short answer/descriptive/practical - correct_answer/explanation optional
        $validated['answer_meta'] = null;
    }

    private function normalizeAnswerMeta(mixed $meta, string $type, Request $request): ?array
    {
        if (is_string($meta) && trim($meta) !== '') {
            $decoded = json_decode($meta, true);
            $meta = is_array($decoded) ? $decoded : null;
        }
        if (is_array($meta)) return $meta;

        if ($type === AssessmentQuestion::TYPE_FILL_IN_BLANKS) {
            $raw = $request->input('blank_answers', $request->input('correct_answer'));
            if (is_array($raw)) {
                $blanks = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $raw), fn ($v) => $v !== ''));
            } else {
                $raw = trim((string) $raw);
                $blanks = $raw === '' ? [] : preg_split('/\s*\|\s*/', $raw);
            }
            $blanks = array_map(function ($b) {
                $b = trim((string) $b);
                return str_contains($b, '||') ? array_map('trim', explode('||', $b)) : $b;
            }, array_filter($blanks ?? [], fn ($b) => trim((string) (is_array($b) ? implode('', $b) : $b)) !== ''));
            return $blanks ? ['blanks' => array_values($blanks)] : null;
        }

        if ($type === AssessmentQuestion::TYPE_MATCHING) {
            $lefts = $request->input('match_left', []);
            $rights = $request->input('match_right', []);
            $pairs = [];
            if (is_array($lefts) || is_array($rights)) {
                $count = max(count((array) $lefts), count((array) $rights));
                for ($i = 0; $i < $count; $i++) {
                    $l = trim((string) (($lefts[$i] ?? '')));
                    $r = trim((string) (($rights[$i] ?? '')));
                    if ($l !== '' && $r !== '') $pairs[] = ['left' => $l, 'right' => $r];
                }
            }
            if ($pairs === []) {
                $raw = trim((string) $request->input('correct_answer', ''));
                if ($raw !== '') {
                    foreach (preg_split('/\s*;\s*/', $raw) as $part) {
                        if (str_contains($part, '=>')) {
                            [$l, $r] = array_map('trim', explode('=>', $part, 2));
                            if ($l !== '' && $r !== '') $pairs[] = ['left' => $l, 'right' => $r];
                        }
                    }
                }
            }
            return $pairs ? ['pairs' => $pairs] : null;
        }

        return null;
    }

    private function storeReferenceFile(Request $request): ?string
    {
        if (! $request->hasFile('reference_file')) {
            return null;
        }

        return $request->file('reference_file')->store(TenantContext::path('assessment/reference'), 'local');
    }

    private function bankExportHeader(): array
    {
        return [
            'question_type', 'question', 'explanation', 'marks', 'negative_marks', 'difficulty',
            'subject', 'topic', 'module_name', 'unit_name', 'competency', 'learning_outcome', 'tags',
            'option_a', 'option_b', 'option_c', 'option_d',
            'correct_option', 'multiple_correct', 'correct_options', 'correct_answer', 'answer_meta', 'is_active',
        ];
    }

    private function bankExportWidths(): array
    {
        return [16, 60, 40, 8, 10, 10, 16, 16, 16, 16, 24, 24, 24, 20, 20, 20, 20, 12, 12, 20, 30, 30, 10];
    }

    private function bankExportRow(AssessmentQuestion $q): array
    {
        return [
            $q->question_type,
            $q->question,
            $q->explanation,
            $q->marks,
            $q->negative_marks,
            $q->difficulty,
            $q->subject,
            $q->topic,
            $q->module_name,
            $q->unit_name,
            $q->competency,
            $q->learning_outcome,
            is_array($q->tags) ? implode(',', $q->tags) : '',
            $q->option_a, $q->option_b, $q->option_c, $q->option_d,
            $q->correct_option,
            $q->multiple_correct ? 'yes' : 'no',
            is_array($q->correct_options) ? implode(',', $q->correct_options) : '',
            $q->correct_answer,
            $q->answer_meta ? json_encode($q->answer_meta, JSON_UNESCAPED_UNICODE) : '',
            $q->is_active ? 'yes' : 'no',
        ];
    }

    private function xlsxDownload(array $rows, string $filename, array $widths = [])
    {
        $path = tempnam(sys_get_temp_dir(), 'assessment-');
        XlsxWriter::write($path, $rows, $widths ?: $this->bankExportWidths());

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function csvRows(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('The uploaded CSV could not be read.');
        }

        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    private function recalculateExam(Exam $exam): void
    {
        $exam->refresh();
        $total = $exam->calculatedTotalMarks();
        $types = $exam->questions->pluck('question_type')->unique()->values();

        $examType = Exam::TYPE_WRITTEN;
        if ($types->count() === 1) {
            $examType = $types->first();
        } elseif ($types->intersect([ExamQuestion::TYPE_MCQ, ExamQuestion::TYPE_MCQ_SINGLE, ExamQuestion::TYPE_TRUE_FALSE, ExamQuestion::TYPE_FILL_IN_BLANKS, ExamQuestion::TYPE_MATCHING])->isNotEmpty()) {
            $examType = 'mixed';
        }

        $exam->update([
            'total_marks' => $total,
            'pass_marks' => $total > 0 && (float) $exam->pass_marks === 0.0 ? round($total * 0.4, 2) : $exam->pass_marks,
            'exam_type' => $examType,
        ]);
    }

    private function auditLogQuery(int $instituteId)
    {
        return ExamAuditLog::where('institute_id', $instituteId);
    }

    private function projectId(): int
    {
        return (int) (session('current_project_id')
            ?: optional(Project::where('institute_id', Auth::user()->institute_id)->first())->id
            ?: 0);
    }

    private function scopedExam(Exam $exam): Exam
    {
        $this->assertBranchContext($exam, ['project', 'batch.project']);

        return $exam;
    }

    private function scopedAttempt(ExamAttempt $attempt): ExamAttempt
    {
        $this->assertBranchContext($attempt, ['student', 'exam.project', 'batch.project']);

        return $attempt;
    }

    private function scopedBankQuestion(AssessmentQuestion $question): AssessmentQuestion
    {
        $this->assertBranchContext($question, ['project', 'course.project']);

        return $question;
    }

    private function assertManager(): void
    {
        abort_if(Auth::user()->isTrainer(), 403, 'This action is available to administrators and staff only.');
    }

    private function assertCanAccessBank(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->institute_id, 403);
    }

    private function assertCanManageQuestion(AssessmentQuestion $question, bool $allowSharedReadOnly = false): void
    {
        $user = Auth::user();
        abort_unless($user, 403);
        if ($user->isInstituteAdmin() || ($user->role === 'admin' && $user->institute_id)) {
            return;
        }
        if ($user->isTrainer()) {
            abort_unless($question->isOwnedBy($user), 403, 'Trainers can only manage their own question bank items.');
            return;
        }
        // other staff roles: allow by default if same institute
        abort_unless((int) $question->institute_id === (int) $user->institute_id, 403);
    }

    private function manageableBankQuery()
    {
        $user = Auth::user();
        $query = AssessmentQuestion::query()->where('institute_id', $user->institute_id);
        // Trainers can see active/shared questions and manage own; ownership enforced on mutations.
        return $query;
    }

    private function applyBankFilters($query, Request $request): void
    {
        $query
            ->when($request->filled('type'), function ($q) use ($request) {
                $type = $request->string('type')->toString();
                if ($type === 'mcq_group') {
                    $q->whereIn('question_type', [AssessmentQuestion::TYPE_MCQ, AssessmentQuestion::TYPE_MCQ_SINGLE, AssessmentQuestion::TYPE_TRUE_FALSE]);
                } elseif ($type === 'written_group') {
                    $q->whereIn('question_type', [AssessmentQuestion::TYPE_WRITTEN, AssessmentQuestion::TYPE_SHORT_ANSWER, AssessmentQuestion::TYPE_DESCRIPTIVE, AssessmentQuestion::TYPE_PRACTICAL, AssessmentQuestion::TYPE_FILL_IN_BLANKS, AssessmentQuestion::TYPE_MATCHING]);
                } else {
                    $q->where('question_type', $type);
                }
            })
            ->when($request->filled('difficulty'), fn ($q) => $q->where('difficulty', $request->difficulty))
            ->when($request->filled('course_id'), fn ($q) => $q->where('course_id', $request->course_id))
            ->when($request->filled('module'), fn ($q) => $q->where('module_name', 'like', '%'.$request->module.'%'))
            ->when($request->filled('tag'), function ($q) use ($request) {
                $tag = trim((string) $request->tag);
                $q->where(function ($inner) use ($tag) {
                    $inner->whereJsonContains('tags', $tag)
                        ->orWhere('tags', 'like', '%"'.$tag.'"%')
                        ->orWhere('tags', 'like', '%'.$tag.'%');
                });
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = trim((string) $request->search);
                $q->where(function ($inner) use ($s) {
                    $like = '%'.$s.'%';
                    $inner->where('question', 'like', $like)
                        ->orWhere('subject', 'like', $like)
                        ->orWhere('topic', 'like', $like)
                        ->orWhere('module_name', 'like', $like)
                        ->orWhere('unit_name', 'like', $like)
                        ->orWhere('competency', 'like', $like)
                        ->orWhere('learning_outcome', 'like', $like)
                        ->orWhere('category', 'like', $like)
                        ->orWhere('tags', 'like', $like);
                });
            });
    }

    private function isDuplicateBankPayload(array $payload, ?int $ignoreId = null): bool
    {
        $hash = $payload['question_hash'] ?? null;
        if (! $hash) {
            $model = new AssessmentQuestion($payload);
            $hash = $model->computeHash();
        }
        $query = AssessmentQuestion::query()
            ->where('institute_id', $payload['institute_id'] ?? Auth::user()->institute_id)
            ->where('question_hash', $hash);
        if ($ignoreId) $query->where('id', '!=', $ignoreId);
        return $query->exists();
    }

    private function snapshotFromBank(AssessmentQuestion $question, int $examId, int $displayOrder): array
    {
        return [
            'exam_id' => $examId,
            'question_bank_id' => $question->id,
            'source_question_hash' => $question->question_hash ?: $question->computeHash(),
            'question_type' => $question->question_type,
            'question' => $question->question,
            'explanation' => $question->explanation,
            'topic' => $question->topic,
            'module_name' => $question->module_name,
            'unit_name' => $question->unit_name,
            'competency' => $question->competency,
            'learning_outcome' => $question->learning_outcome,
            'category' => $question->category,
            'tags' => $question->tags,
            'difficulty' => $question->difficulty,
            'option_a' => $question->option_a,
            'option_b' => $question->option_b,
            'option_c' => $question->option_c,
            'option_d' => $question->option_d,
            'correct_option' => $question->correct_option,
            'correct_options' => $question->correct_options,
            'correct_answer' => $question->correct_answer,
            'answer_meta' => $question->answer_meta,
            'multiple_correct' => (bool) $question->multiple_correct,
            'negative_marks' => $question->negative_marks,
            'marks' => $question->marks,
            'reference_file_path' => $question->reference_file_path,
            'display_order' => $displayOrder,
        ];
    }

    private function normalizeImportHeader(array $header): array
    {
        $map = [
            'type' => 'question_type', 'question type' => 'question_type',
            'correct answer' => 'correct_answer', 'answer' => 'correct_answer',
            'learning outcome' => 'learning_outcome', 'module' => 'module_name', 'unit' => 'unit_name',
        ];
        return array_map(fn ($h) => $map[$h] ?? $h, $header);
    }

    private function validateImportedBankRow(array $row, int $line): array
    {
        $type = AssessmentQuestion::normalizeType($row['question_type'] ?? '');
        $allowed = array_merge(array_keys(AssessmentQuestion::creatableTypes()), ['mcq', 'written', 'practical']);
        if (! in_array($type, $allowed, true)) {
            throw ValidationException::withMessages(['question_type' => "Unsupported question_type '{$row['question_type']}'."]);
        }
        if (trim((string) ($row['question'] ?? '')) === '') {
            throw ValidationException::withMessages(['question' => 'Question is required.']);
        }

        $payload = [
            'institute_id' => Auth::user()->institute_id,
            'project_id' => $this->projectId(),
            'course_id' => is_numeric($row['course_id'] ?? null) ? (int) $row['course_id'] : null,
            'subject' => $row['subject'] ?: null,
            'module_name' => $row['module_name'] ?: null,
            'unit_name' => $row['unit_name'] ?: null,
            'topic' => $row['topic'] ?: null,
            'category' => $row['category'] ?: null,
            'competency' => $row['competency'] ?: null,
            'learning_outcome' => $row['learning_outcome'] ?: null,
            'tags' => AssessmentQuestion::normalizeTags($row['tags'] ?? []),
            'question_type' => $type,
            'difficulty' => in_array(strtolower($row['difficulty'] ?? 'medium'), ['easy', 'medium', 'hard'], true) ? strtolower($row['difficulty']) : 'medium',
            'question' => trim((string) $row['question']),
            'explanation' => ($row['explanation'] ?? '') !== '' ? $row['explanation'] : null,
            'marks' => max(0.25, (float) ($row['marks'] ?? 1)),
            'negative_marks' => max(0, (float) ($row['negative_marks'] ?? 0)),
            'option_a' => $row['option_a'] ?: null,
            'option_b' => $row['option_b'] ?: null,
            'option_c' => $row['option_c'] ?: null,
            'option_d' => $row['option_d'] ?: null,
            'correct_option' => in_array(strtolower($row['correct_option'] ?? ''), ['a','b','c','d'], true) ? strtolower($row['correct_option']) : null,
            'multiple_correct' => in_array(strtolower($row['multiple_correct'] ?? 'no'), ['yes','1','true'], true),
            'correct_options' => ($row['correct_options'] ?? '') !== '' ? array_values(array_filter(array_map('strtolower', array_map('trim', explode(',', $row['correct_options']))))) : null,
            'correct_answer' => ($row['correct_answer'] ?? '') !== '' ? $row['correct_answer'] : null,
            'answer_meta' => null,
            'is_active' => in_array(strtolower($row['is_active'] ?? 'yes'), ['yes','1','true',''], true),
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ];

        if (($row['answer_meta'] ?? '') !== '') {
            $decoded = json_decode($row['answer_meta'], true);
            if (is_array($decoded)) $payload['answer_meta'] = $decoded;
        }

        // synthesize meta from correct_answer for fill/matching
        if ($type === AssessmentQuestion::TYPE_FILL_IN_BLANKS && ! isset($payload['answer_meta']['blanks'])) {
            $raw = trim((string) ($payload['correct_answer'] ?? ''));
            $blanks = $raw === '' ? [] : array_map(function ($p) {
                $p = trim($p);
                return str_contains($p, '||') ? array_map('trim', explode('||', $p)) : $p;
            }, preg_split('/\s*\|\s*/', $raw));
            $payload['answer_meta'] = $blanks ? ['blanks' => $blanks] : null;
        }
        if ($type === AssessmentQuestion::TYPE_MATCHING && ! isset($payload['answer_meta']['pairs'])) {
            $raw = trim((string) ($payload['correct_answer'] ?? ''));
            $pairs = [];
            foreach (preg_split('/\s*;\s*/', $raw) ?: [] as $part) {
                if (str_contains($part, '=>')) { [$l,$r] = array_map('trim', explode('=>', $part, 2)); if ($l!=='' && $r!=='') $pairs[]=['left'=>$l,'right'=>$r]; }
            }
            $payload['answer_meta'] = $pairs ? ['pairs' => $pairs] : null;
        }

        $this->validateTypeSpecificPayload($payload);
        $model = new AssessmentQuestion($payload);
        $payload['question_hash'] = $model->computeHash();
        return $payload;
    }
}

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

        return view('assessment.exam-settings', [
            'exam' => $exam->load(['questions' => fn ($q) => $q->with('criteria')]),
            'questions' => AssessmentQuestion::query()
                ->where('institute_id', Auth::user()->institute_id)
                ->where('is_active', true)
                ->orderBy('question')
                ->get(),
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

        $questions = AssessmentQuestion::query()
            ->where('institute_id', Auth::user()->institute_id)
            ->whereIn('id', $validated['question_ids'])
            ->get();

        abort_if($questions->count() !== count(array_unique($validated['question_ids'])), 422, 'One or more selected questions are invalid.');

        DB::transaction(function () use ($exam, $questions) {
            foreach ($questions as $question) {
                ExamQuestion::create([
                    'exam_id' => $exam->id,
                    'question_bank_id' => $question->id,
                    'question_type' => $question->question_type,
                    'question' => $question->question,
                    'topic' => $question->topic,
                    'difficulty' => $question->difficulty,
                    'option_a' => $question->option_a,
                    'option_b' => $question->option_b,
                    'option_c' => $question->option_c,
                    'option_d' => $question->option_d,
                    'correct_option' => $question->correct_option,
                    'correct_options' => $question->correct_options,
                    'multiple_correct' => $question->multiple_correct,
                    'negative_marks' => $question->negative_marks,
                    'marks' => $question->marks,
                    'reference_file_path' => $question->reference_file_path,
                    'display_order' => (int) $exam->questions()->max('display_order') + 1,
                ]);
            }

            $this->recalculateExam($exam);
        });

        $this->audit->log((int) $exam->institute_id, 'exam.questions.attached', [
            'exam_id' => $exam->id,
            'user_id' => Auth::id(),
            'metadata' => ['questions' => $questions->pluck('id')->all()],
        ]);

        return redirect()->route('assessment.exam-settings', $exam)
            ->with('success', $questions->count().' question(s) added from the bank.');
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

        $questions = AssessmentQuestion::query()
            ->with(['course', 'project'])
            ->where('institute_id', $instituteId)
            ->when($request->type, fn ($q) => $q->where('question_type', $request->type))
            ->when($request->difficulty, fn ($q) => $q->where('difficulty', $request->difficulty))
            ->when($request->course_id, fn ($q) => $q->where('course_id', $request->course_id))
            ->when($request->search, fn ($q) => $q->where('question', 'like', '%'.$request->search.'%'))
            ->latest('id')
            ->paginate(15);

        return view('assessment.question-bank', [
            'questions' => $questions,
            'courses' => Course::where('institute_id', $instituteId)->orderBy('name')->get(),
            'filters' => $request->only(['type', 'difficulty', 'course_id', 'search']),
        ]);
    }

    public function storeBankQuestion(Request $request)
    {
        $validated = $this->validateBankQuestion($request);
        $referencePath = $this->storeReferenceFile($request);

        $question = AssessmentQuestion::create(array_merge($validated, [
            'institute_id' => Auth::user()->institute_id,
            'project_id' => $validated['project_id'] ?: $this->projectId(),
            'multiple_correct' => (bool) ($validated['multiple_correct'] ?? false),
            'reference_file_path' => $referencePath,
            'created_by' => Auth::id(),
        ]));

        $this->audit->log((int) $question->institute_id, 'question.created', [
            'user_id' => Auth::id(),
            'metadata' => ['question_id' => $question->id],
        ]);

        return redirect()->route('assessment.question-bank.index')->with('success', 'Question added to the bank.');
    }

    public function updateBankQuestion(Request $request, AssessmentQuestion $question)
    {
        $this->scopedBankQuestion($question);

        $validated = $this->validateBankQuestion($request, $question);
        $referencePath = $this->storeReferenceFile($request) ?? $question->reference_file_path;

        $question->update(array_merge($validated, [
            'multiple_correct' => (bool) ($validated['multiple_correct'] ?? false),
            'reference_file_path' => $referencePath,
        ]));

        return redirect()->route('assessment.question-bank.index')->with('success', 'Question updated.');
    }

    public function destroyBankQuestion(AssessmentQuestion $question)
    {
        $this->scopedBankQuestion($question);
        $this->assertManager();

        abort_if($question->isUsedInPublishedExam(), 423, 'This question is used in a published exam and cannot be deleted.');

        if ($question->reference_file_path && Storage::disk('local')->exists($question->reference_file_path)) {
            Storage::disk('local')->delete($question->reference_file_path);
        }

        $question->delete();

        return redirect()->route('assessment.question-bank.index')->with('success', 'Question deleted.');
    }

    public function exportBankQuestions()
    {
        $questions = AssessmentQuestion::where('institute_id', Auth::user()->institute_id)
            ->orderBy('id')
            ->get();

        $rows = [$this->bankExportHeader()];
        foreach ($questions as $question) {
            $rows[] = [
                $question->question_type, $question->question, $question->marks,
                $question->negative_marks, $question->difficulty, $question->subject,
                $question->topic, $question->category, $question->option_a, $question->option_b,
                $question->option_c, $question->option_d, $question->correct_option,
                $question->multiple_correct ? 'yes' : 'no',
                is_array($question->correct_options) ? implode(',', $question->correct_options) : '',
            ];
        }

        return $this->xlsxDownload($rows, 'question-bank.xlsx');
    }

    public function bankTemplate()
    {
        $rows = [
            $this->bankExportHeader(),
            ['mcq', 'Sample question?', '2', '0.5', 'medium', 'Mathematics', 'Algebra', 'Basics',
                'Option A', 'Option B', 'Option C', 'Option D', 'a', 'no', ''],
        ];

        return $this->xlsxDownload($rows, 'question-bank-template.xlsx');
    }

    public function importBankQuestions(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ]);

        $file = $request->file('file');
        $extension = strtolower((string) $file->getClientOriginalExtension());

        try {
            $rows = match ($extension) {
                'xlsx' => XlsxReader::rows($file->getRealPath()),
                default => $this->csvRows($file->getRealPath()),
            };
        } catch (RuntimeException $exception) {
            return redirect()->route('assessment.question-bank.index')->with('error', $exception->getMessage());
        }

        $header = array_shift($rows);
        if (! $header || strtolower(trim((string) ($header[0] ?? ''))) !== 'question_type') {
            return redirect()->route('assessment.question-bank.index')
                ->with('error', 'The first row must be the template header.');
        }

        $imported = 0;
        DB::transaction(function () use ($rows, &$imported) {
            foreach ($rows as $row) {
                $row = array_values($row);
                if (count(array_filter($row, fn ($cell) => trim((string) $cell) !== '')) === 0) {
                    continue;
                }

                $value = fn (int $index) => isset($row[$index]) ? trim((string) $row[$index]) : '';
                $type = strtolower($value(0));
                if (! in_array($type, ['mcq', 'written', 'practical'], true) || $value(1) === '') {
                    continue;
                }

                $multiple = in_array(strtolower($value(13)), ['yes', '1', 'true'], true);
                AssessmentQuestion::create([
                    'institute_id' => Auth::user()->institute_id,
                    'project_id' => $this->projectId(),
                    'question_type' => $type,
                    'question' => $value(1),
                    'marks' => max(0.25, (float) ($value(2) ?: 1)),
                    'negative_marks' => max(0, (float) $value(3)),
                    'difficulty' => in_array($value(4), ['easy', 'medium', 'hard'], true) ? $value(4) : 'medium',
                    'subject' => $value(5) ?: null,
                    'topic' => $value(6) ?: null,
                    'category' => $value(7) ?: null,
                    'option_a' => $value(8) ?: null,
                    'option_b' => $value(9) ?: null,
                    'option_c' => $value(10) ?: null,
                    'option_d' => $value(11) ?: null,
                    'correct_option' => in_array($value(12), ['a', 'b', 'c', 'd'], true) ? $value(12) : null,
                    'multiple_correct' => $multiple,
                    'correct_options' => $value(14) !== '' ? array_filter(array_map('strtolower', explode(',', $value(14)))) : null,
                    'created_by' => Auth::id(),
                ]);

                $imported++;
            }
        });

        return redirect()->route('assessment.question-bank.index')
            ->with('success', "{$imported} question(s) imported.");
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
            'manualAnswers' => $attempt->answers->filter(fn (ExamAnswer $answer) => ! $answer->question?->isMcq())->values(),
        ]);
    }

    public function saveManualGrade(Request $request, ExamAttempt $attempt, ExamAnswer $answer)
    {
        $this->scopedAttempt($attempt);
        abort_unless($answer->exam_attempt_id === $attempt->id, 404);
        abort_unless(! $answer->question?->isMcq(), 422, 'MCQ answers are graded automatically.');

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
            'topic' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'question_type' => ['required', Rule::in(['mcq', 'written', 'practical'])],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'question' => ['required', 'string', 'max:5000'],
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
            'is_active' => ['nullable', 'boolean'],
            'reference_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        if ($validated['question_type'] === 'mcq') {
            $multiple = (bool) ($validated['multiple_correct'] ?? false);
            $hasSingle = ! empty($validated['correct_option']);
            $hasMultiple = ! empty($validated['correct_options']);

            if (($multiple && ! $hasMultiple) || (! $multiple && ! $hasSingle)) {
                throw ValidationException::withMessages([
                    'correct_option' => 'Select at least one correct option for an MCQ question.',
                ]);
            }

            $options = array_filter([
                $validated['option_a'] ?? null, $validated['option_b'] ?? null,
                $validated['option_c'] ?? null, $validated['option_d'] ?? null,
            ]);

            if (count($options) < 2) {
                throw ValidationException::withMessages([
                    'option_a' => 'Provide at least two answer options.',
                ]);
            }
        } else {
            $validated['correct_option'] = null;
            $validated['correct_options'] = null;
            $validated['multiple_correct'] = false;
        }

        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);
        $validated['project_id'] = ($validated['project_id'] ?? null) ?: $this->projectId();

        return $validated;
    }

    private function storeReferenceFile(Request $request): ?string
    {
        if (! $request->hasFile('reference_file')) {
            return null;
        }

        return $request->file('reference_file')->store('assessment/reference', 'local');
    }

    private function bankExportHeader(): array
    {
        return ['question_type', 'question', 'marks', 'negative_marks', 'difficulty', 'subject',
            'topic', 'category', 'option_a', 'option_b', 'option_c', 'option_d',
            'correct_option', 'multiple_correct', 'correct_options'];
    }

    private function xlsxDownload(array $rows, string $filename)
    {
        $path = tempnam(sys_get_temp_dir(), 'assessment-');
        XlsxWriter::write($path, $rows, [16, 60, 10, 14, 12, 18, 18, 18, 24, 24, 24, 24, 14, 16, 16]);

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
        $types = $exam->questions->pluck('question_type')->unique();

        $exam->update([
            'total_marks' => $total,
            'pass_marks' => $total > 0 && (float) $exam->pass_marks === 0.0 ? round($total * 0.4, 2) : $exam->pass_marks,
            'exam_type' => $types->count() === 1 ? $types->first() : ($types->contains('mcq') ? 'mixed' : Exam::TYPE_WRITTEN),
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
}

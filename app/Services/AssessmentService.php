<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\ExamResult;
use App\Models\Student;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AssessmentService
{
    public function __construct(private readonly AssessmentAuditService $audit) {}

    /**
     * Exams currently available to a portal student, including resume state.
     */
    public function availableExamsFor(Student $student): Collection
    {
        if (! $student->batch_id) {
            return collect();
        }

        // A staff member may be signed in on the same browser, which would
        // otherwise apply the staff branch scope to this public portal query.
        $exams = Exam::withoutGlobalScope('branch')
            ->withCount(['attempts as student_attempts_count' => fn ($q) => $q
                ->withoutGlobalScope('branch')
                ->where('student_id', $student->id)])
            ->where('institute_id', $student->institute_id)
            ->where('batch_id', $student->batch_id)
            ->where('online_enabled', true)
            ->whereIn('status', [Exam::STATUS_PUBLISHED, Exam::STATUS_ONGOING])
            ->orderBy('starts_at')
            ->orderBy('exam_date')
            ->get();

        return $exams->filter(function (Exam $exam) {
            $exam->syncLifecycleStatus();

            if (! $exam->isOpenForSubmissions()) {
                return false;
            }

            if ((int) $exam->student_attempts_count >= max(1, (int) $exam->attempt_limit)) {
                return false;
            }

            return true;
        })->values();
    }

    public function resumeAttemptFor(Exam $exam, Student $student): ?ExamAttempt
    {
        return ExamAttempt::withoutGlobalScope('branch')
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', ExamAttempt::STATUS_IN_PROGRESS)
            ->latest('id')
            ->first();
    }

    public function startAttempt(Exam $exam, Student $student): ExamAttempt
    {
        $exam->syncLifecycleStatus();

        abort_unless(Student::withoutGlobalScope('branch')
            ->where('batch_id', $exam->batch_id)
            ->whereKey($student->id)
            ->exists(), 403, 'This exam is not assigned to your batch.');
        abort_unless($exam->isOpenForSubmissions(), 403, 'This exam is not open for submissions right now.');

        return DB::transaction(function () use ($exam, $student) {
            $existing = $this->resumeAttemptFor($exam, $student);

            if ($existing) {
                if ($existing->isExpired()) {
                    $this->submitAttempt($existing);
                } elseif (! $exam->allow_resume) {
                    abort(403, 'Resume is not allowed for this exam.');
                } else {
                    return $existing->load('answers.question');
                }
            }

            $attemptNo = (int) ExamAttempt::withoutGlobalScope('branch')
                ->where('exam_id', $exam->id)
                ->where('student_id', $student->id)
                ->max('attempt_number') + 1;

            abort_if($attemptNo > max(1, (int) $exam->attempt_limit), 403, 'You have used all permitted attempts.');

            $duration = max(1, (int) ($exam->duration_minutes ?: 60));
            $startedAt = now();

            $attempt = ExamAttempt::create([
                'institute_id' => $exam->institute_id,
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'batch_id' => $student->batch_id ?: $exam->batch_id,
                'attempt_number' => $attemptNo,
                'status' => ExamAttempt::STATUS_IN_PROGRESS,
                'started_at' => $startedAt,
                'expires_at' => $startedAt->copy()->addMinutes($duration),
                'total_marks' => $exam->total_marks,
            ]);

            $questions = $exam->questions;
            if ($exam->shuffle_questions) {
                $questions = $questions->shuffle()->values();
            }

            $attempt->update(['question_ids' => $questions->pluck('id')->all()]);

            foreach ($questions as $index => $question) {
                ExamAnswer::create([
                    'exam_attempt_id' => $attempt->id,
                    'exam_question_id' => $question->id,
                    'question_order' => $index + 1,
                    'options_order' => $question->isMcq()
                        ? ($exam->shuffle_options
                            ? collect(array_keys($question->options()))->shuffle()->values()->all()
                            : array_keys($question->options()))
                        : null,
                ]);
            }

            $this->audit->log($exam->institute_id, 'exam.attempt.started', [
                'exam_id' => $exam->id,
                'attempt_id' => $attempt->id,
                'student_id' => $student->id,
                'metadata' => ['attempt_number' => $attemptNo],
            ]);

            return $attempt->load('answers.question');
        });
    }

    /**
     * Questions/options are deliberately projected without correct answers.
     */
    public function questionPayload(ExamAttempt $attempt): array
    {
        $attempt->loadMissing('answers.question');

        return $attempt->answers
            ->sortBy('question_order')
            ->map(function (ExamAnswer $answer) use ($attempt) {
                $question = $answer->question;
                $options = $question->options();
                $order = is_array($answer->options_order) && $answer->options_order !== []
                    ? $answer->options_order
                    : array_keys($options);

                $ordered = [];
                foreach ($order as $key) {
                    if (isset($options[$key])) {
                        $ordered[$key] = $options[$key];
                    }
                }
                foreach ($options as $key => $text) {
                    $ordered[$key] ??= $text;
                }

                $normalized = $question->normalizeGiven($answer->selected_options ?? $answer->answer_text ?? $answer->given_answer);

                return [
                    'answer_id' => $answer->id,
                    'question_id' => $question->id,
                    'position' => (int) $answer->question_order,
                    'type' => $question->question_type,
                    'question' => $question->question,
                    'explanation' => $question->explanation,
                    'marks' => (float) $question->marks,
                    'negative_marks' => $this->effectiveNegativeMarks($attempt->exam, $question),
                    'multiple_correct' => (bool) $question->multiple_correct,
                    'options' => $ordered,
                    'selected' => $question->isMcq() ? ExamQuestion::normalizeSelection($normalized) : [],
                    'answer_text' => is_array($normalized) ? '' : (string) ($answer->answer_text ?? $answer->given_answer ?? ''),
                    'structured_answer' => is_array($normalized) ? $normalized : null,
                    'answer_meta' => $question->answer_meta ?? [],
                    'marked_for_review' => (bool) $answer->marked_for_review,
                    'file_name' => $answer->file_name,
                ];
            })
            ->values()
            ->all();
    }

    public function saveAnswer(
        ExamAttempt $attempt,
        ExamQuestion $question,
        array $payload,
        ?UploadedFile $file = null
    ): ExamAnswer {
        abort_unless($attempt->isInProgress(), 409, 'This attempt has already been submitted.');
        abort_if($attempt->isExpired(), 409, 'Time has expired. Your answers have been submitted automatically.');
        abort_unless(in_array($question->id, (array) $attempt->question_ids, true), 404, 'Question is not part of this attempt.');

        $answer = ExamAnswer::firstOrCreate([
            'exam_attempt_id' => $attempt->id,
            'exam_question_id' => $question->id,
        ], [
            'question_order' => array_search($question->id, (array) $attempt->question_ids, true) + 1,
        ]);

        $updates = [
            'marked_for_review' => (bool) ($payload['marked_for_review'] ?? false),
            'submitted_at' => now(),
        ];

        if ($question->isMcq()) {
            $selected = ExamQuestion::normalizeSelection($payload['selected_options'] ?? $payload['selected'] ?? null);
            $valid = array_keys($question->options());
            $selected = array_values(array_intersect($selected, $valid));

            if (! $question->multiple_correct && count($selected) > 1) {
                $selected = [$selected[0]];
            }

            $updates['selected_options'] = $selected;
            $updates['given_answer'] = $selected[0] ?? null;
            $updates['is_correct'] = $question->isCorrect($selected);
            $updates['marks_awarded'] = $question->awardFor(
                $selected,
                $this->effectiveNegativeMarks($attempt->exam, $question)
            );
        } elseif ($question->isAutoGradable()) {
            $given = $question->normalizeGiven($payload['selected_options'] ?? $payload['answer_text'] ?? $payload['given_answer'] ?? null);
            $updates['selected_options'] = is_array($given) ? $given : null;
            $updates['answer_text'] = is_array($given) ? json_encode($given, JSON_UNESCAPED_UNICODE) : trim((string) $given);
            $updates['given_answer'] = is_array($given) ? null : trim((string) $given);
            $updates['is_correct'] = $question->isCorrect($given);
            $updates['marks_awarded'] = $question->awardFor($given, $this->effectiveNegativeMarks($attempt->exam, $question));
            $updates['graded_at'] = now();
        } else {
            $updates['answer_text'] = $this->cleanText($payload['answer_text'] ?? null, 20000);
        }

        if ($file) {
            $this->deleteAnswerFile($answer);

            $directory = TenantContext::path('assessment/answers/'.$attempt->id);
            $name = 'q'.$question->id.'_'.uniqid('', true).'.'.$file->getClientOriginalExtension();
            $path = Storage::disk('local')->putFileAs($directory, $file, $name);

            $updates['file_path'] = $path;
            $updates['file_name'] = $file->getClientOriginalName();
            $updates['file_mime'] = $file->getMimeType();
            $updates['file_size'] = $file->getSize();
        }

        $answer->update($updates);
        $attempt->update(['last_saved_at' => now()]);

        return $answer;
    }

    public function submitAttempt(ExamAttempt $attempt): ExamResult
    {
        abort_unless($attempt->isInProgress(), 409, 'This attempt has already been submitted.');

        return DB::transaction(function () use ($attempt) {
            $attempt->update([
                'status' => ExamAttempt::STATUS_SUBMITTED,
                'submitted_at' => $attempt->submitted_at ?: now(),
            ]);

            $result = $this->finalizeAttempt($attempt->fresh());

            $this->audit->log((int) $attempt->institute_id, 'exam.attempt.submitted', [
                'exam_id' => $attempt->exam_id,
                'attempt_id' => $attempt->id,
                'student_id' => $attempt->student_id,
                'metadata' => ['obtained_marks' => (float) $result->obtained_marks],
            ]);

            return $result;
        });
    }

    public function finalizeAttempt(ExamAttempt $attempt): ExamResult
    {
        $attempt->loadMissing('answers.question', 'exam');
        $exam = $attempt->exam;

        $autoScore = 0.0;
        $manualScore = 0.0;

        foreach ($attempt->answers as $answer) {
            $question = $answer->question;

            if (! $question) {
                continue;
            }

            if ($question->isMcq()) {
                $autoScore += $question->awardFor(
                    $answer->selected_options ?? $answer->given_answer,
                    $this->effectiveNegativeMarks($exam, $question)
                );
            } elseif ($question->question_type === ExamQuestion::TYPE_PRACTICAL
                && $answer->criterionGrades()->exists()) {
                $manualScore += (float) $answer->criterionGrades()->sum('marks');
            } elseif (! $question->isAutoGradable()) {
                $manualScore += (float) ($answer->manual_marks ?? 0);
            }
        }

        $autoScore = round($autoScore, 2);
        $manualScore = round($manualScore, 2);
        $obtained = round(max($autoScore + $manualScore, 0), 2);
        $pending = $attempt->hasPendingManualEvaluation();

        $attempt->update([
            'auto_score' => $autoScore,
            'manual_score' => $manualScore,
            'obtained_marks' => $obtained,
            'is_pass' => $obtained >= (float) $exam->pass_marks,
            'status' => $pending ? ExamAttempt::STATUS_SUBMITTED : ExamAttempt::STATUS_GRADED,
        ]);

        // Portal submissions run without a staff session; bypass a branch
        // scope that may still be bound by a signed-in staff browser session.
        $result = ExamResult::withoutGlobalScope('branch')->firstOrCreate(
            ['exam_id' => $exam->id, 'student_id' => $attempt->student_id],
            [
                'institute_id' => $exam->institute_id,
                'batch_id' => $attempt->batch_id ?: $exam->batch_id,
                'total_marks' => $exam->total_marks,
                'is_absent' => true,
            ]
        );
        $result->update([
            'exam_attempt_id' => $attempt->id,
            'total_marks' => $attempt->total_marks,
            'obtained_marks' => $obtained,
            'is_absent' => false,
            'result_published_at' => $pending
                ? null
                : ($this->shouldPublishImmediately($exam, $pending) ? now() : $result->result_published_at),
        ]);

        $result->feedback = $attempt->feedback;
        $result->applyGrade();
        $result->save();

        return $result->fresh();
    }

    public function publishResults(Exam $exam): int
    {
        $pending = $exam->attempts()
            ->where('status', '!=', ExamAttempt::STATUS_IN_PROGRESS)
            ->get()
            ->filter(fn (ExamAttempt $attempt) => $attempt->hasPendingManualEvaluation())
            ->count();

        abort_if($pending > 0, 422, "Complete {$pending} pending evaluation(s) before publishing results.");

        $now = now();
        $exam->update([
            'status' => $exam->status === Exam::STATUS_DRAFT ? Exam::STATUS_PUBLISHED : $exam->status,
            'published_at' => $exam->published_at ?: $now,
            'result_published_at' => $now,
        ]);

        $count = ExamResult::where('exam_id', $exam->id)
            ->whereNull('result_published_at')
            ->update(['result_published_at' => $now]);

        $this->audit->log((int) $exam->institute_id, 'exam.results.published', [
            'exam_id' => $exam->id,
            'user_id' => auth()->id(),
            'metadata' => ['results' => $count],
        ]);

        return $count;
    }

    public function effectiveNegativeMarks(Exam $exam, ExamQuestion $question): float
    {
        $examNegative = (float) ($exam->negative_marks ?? 0);

        return round($examNegative > 0 ? $examNegative : (float) $question->negative_marks, 2);
    }

    public function deleteAnswerFile(ExamAnswer $answer): void
    {
        if ($answer->file_path && Storage::disk('local')->exists($answer->file_path)) {
            Storage::disk('local')->delete($answer->file_path);
        }
    }

    private function shouldPublishImmediately(Exam $exam, bool $pending): bool
    {
        if ($pending || $exam->result_release !== Exam::RESULT_RELEASE_IMMEDIATE) {
            return false;
        }

        return true;
    }

    private function cleanText(?string $value, int $maxLength): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = str_replace(["\r\n", "\r"], "\n", trim($value));
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? $value;

        return mb_substr($value, 0, $maxLength);
    }
}

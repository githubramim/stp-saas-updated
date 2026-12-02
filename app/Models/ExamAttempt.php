<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class ExamAttempt extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_GRADED = 'graded';

    protected $fillable = [
        'institute_id', 'exam_id', 'student_id', 'batch_id', 'attempt_number', 'status',
        'started_at', 'expires_at', 'submitted_at', 'last_saved_at', 'total_marks',
        'auto_score', 'manual_score', 'obtained_marks', 'is_pass', 'feedback', 'question_ids',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'last_saved_at' => 'datetime',
            'total_marks' => 'decimal:2',
            'auto_score' => 'decimal:2',
            'manual_score' => 'decimal:2',
            'obtained_marks' => 'decimal:2',
            'is_pass' => 'boolean',
            'question_ids' => 'array',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }

    public function result(): HasOne
    {
        return $this->hasOne(ExamResult::class);
    }

    public function criterionGrades(): HasMany
    {
        return $this->hasMany(AssessmentCriterionGrade::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(AssessmentGrade::class);
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isExpired(?Carbon $at = null): bool
    {
        if (! $this->expires_at) {
            return false;
        }

        return ($at ?? now())->greaterThanOrEqualTo($this->expires_at);
    }

    public function remainingSeconds(): int
    {
        if (! $this->expires_at) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }

    public function hasPendingManualEvaluation(): bool
    {
        $auto = [ExamQuestion::TYPE_MCQ, ExamQuestion::TYPE_MCQ_SINGLE, ExamQuestion::TYPE_TRUE_FALSE, ExamQuestion::TYPE_FILL_IN_BLANKS, ExamQuestion::TYPE_MATCHING];
        $manualQuestions = $this->answers()
            ->whereHas('question', fn ($query) => $query->whereNotIn('question_type', $auto))
            ->whereNull('manual_marks')
            ->exists();

        if ($manualQuestions) {
            return true;
        }

        $gradedCriterionIds = $this->criterionGrades()->pluck('assessment_criterion_id')->all();
        $questionIds = $this->answers()->pluck('exam_question_id')->all();

        return $this->exam
            ->criteria()
            ->where(function ($query) use ($questionIds) {
                $query->whereNull('exam_question_id');

                if ($questionIds !== []) {
                    $query->orWhereIn('exam_question_id', $questionIds);
                }
            })
            ->where(function ($query) use ($gradedCriterionIds) {
                if ($gradedCriterionIds !== []) {
                    $query->whereNotIn('id', $gradedCriterionIds);
                }
            })
            ->exists();
    }

    protected function branchRelations(): array
    {
        return [
            ['student', 'students.branch_id'],
            ['exam.project', 'projects.branch_id'],
            ['batch.project', 'projects.branch_id'],
        ];
    }
}

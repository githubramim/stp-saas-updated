<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Exam extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    public const TYPE_MCQ = 'mcq';

    public const TYPE_WRITTEN = 'written';

    public const TYPE_PRACTICAL = 'practical';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ONGOING = 'ongoing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_ARCHIVED = 'archived';

    public const RESULT_RELEASE_IMMEDIATE = 'immediate';

    public const RESULT_RELEASE_AFTER_PUBLISH = 'after_publish';

    public const RESULT_RELEASE_MANUAL = 'manual';

    protected $fillable = [
        'institute_id', 'project_id', 'course_id', 'batch_id',
        'title', 'title_bn', 'description', 'category', 'exam_type',
        'total_marks', 'pass_marks', 'negative_marks',
        'exam_date', 'starts_at', 'ends_at', 'duration_minutes', 'attempt_limit',
        'online_enabled', 'shuffle_questions', 'shuffle_options', 'allow_resume', 'auto_submit',
        'instructions', 'status', 'result_release', 'published_at', 'result_published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'total_marks' => 'decimal:2',
            'pass_marks' => 'decimal:2',
            'negative_marks' => 'decimal:2',
            'attempt_limit' => 'integer',
            'online_enabled' => 'boolean',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'allow_resume' => 'boolean',
            'auto_submit' => 'boolean',
            'published_at' => 'datetime',
            'result_published_at' => 'datetime',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('display_order');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(AssessmentCriterion::class)->orderBy('display_order');
    }

    public function students()
    {
        return Student::where('batch_id', $this->batch_id)->orderBy('name_en');
    }

    public function isPublished(): bool
    {
        return in_array($this->status, [
            self::STATUS_PUBLISHED, self::STATUS_ONGOING, self::STATUS_COMPLETED,
        ], true);
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    public function isOnline(): bool
    {
        return (bool) $this->online_enabled && ! $this->isArchived();
    }

    public function windowStart(): ?Carbon
    {
        return $this->starts_at ?: $this->exam_date?->copy()->startOfDay();
    }

    public function windowEnd(): ?Carbon
    {
        if ($this->ends_at) {
            return $this->ends_at;
        }

        $start = $this->windowStart();

        return $start?->copy()->endOfDay();
    }

    public function isOpenForSubmissions(?Carbon $at = null): bool
    {
        if (! $this->isOnline() || ! in_array($this->status, [
            self::STATUS_PUBLISHED, self::STATUS_ONGOING,
        ], true)) {
            return false;
        }

        $at = $at ?: now();
        $start = $this->windowStart();
        $end = $this->windowEnd();

        return (! $start || $at->greaterThanOrEqualTo($start)) && (! $end || $at->lessThanOrEqualTo($end));
    }

    public function syncLifecycleStatus(): void
    {
        if (! in_array($this->status, [
            self::STATUS_DRAFT, self::STATUS_PUBLISHED, self::STATUS_ONGOING, self::STATUS_COMPLETED,
        ], true)) {
            return;
        }

        if ($this->status === self::STATUS_DRAFT) {
            return;
        }

        $start = $this->windowStart();
        $end = $this->windowEnd();

        if (! $start && ! $end) {
            return;
        }

        $status = match (true) {
            $end && now()->greaterThan($end) => self::STATUS_COMPLETED,
            $start && now()->lessThan($start) => self::STATUS_PUBLISHED,
            default => self::STATUS_ONGOING,
        };

        if ($status !== $this->status) {
            $this->update(['status' => $status]);
        }
    }

    public function hasMcq(): bool
    {
        return $this->questions->contains('question_type', ExamQuestion::TYPE_MCQ);
    }

    /**
     * Sum of question marks â€” the authoritative total for the marksheet.
     */
    public function calculatedTotalMarks(): float
    {
        return round((float) $this->questions->sum('marks'), 2);
    }

    public function mcqTotalMarks(): float
    {
        return round((float) $this->questions->where('question_type', ExamQuestion::TYPE_MCQ)->sum('marks'), 2);
    }

    protected function branchRelations(): array
    {
        return [
            ['project', 'projects.branch_id'],
            ['batch.project', 'projects.branch_id'],
        ];
    }
}

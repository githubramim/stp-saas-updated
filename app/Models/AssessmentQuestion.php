<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentQuestion extends Model
{
    use BelongsToBranch;

    public const TYPE_MCQ = 'mcq';

    public const TYPE_WRITTEN = 'written';

    public const TYPE_PRACTICAL = 'practical';

    public const DIFFICULTY_EASY = 'easy';

    public const DIFFICULTY_MEDIUM = 'medium';

    public const DIFFICULTY_HARD = 'hard';

    protected $table = 'assessment_question_bank';

    protected $fillable = [
        'institute_id', 'project_id', 'course_id', 'subject', 'topic', 'category',
        'question_type', 'difficulty', 'question', 'marks', 'negative_marks',
        'option_a', 'option_b', 'option_c', 'option_d', 'correct_option',
        'correct_options', 'multiple_correct', 'reference_file_path',
        'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
            'negative_marks' => 'decimal:2',
            'correct_options' => 'array',
            'multiple_correct' => 'boolean',
            'is_active' => 'boolean',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function examQuestions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class, 'question_bank_id');
    }

    public function options(): array
    {
        return array_filter([
            'a' => $this->option_a,
            'b' => $this->option_b,
            'c' => $this->option_c,
            'd' => $this->option_d,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public function correctOptions(): array
    {
        if ($this->multiple_correct && is_array($this->correct_options)) {
            return array_values(array_filter(array_map('strtolower', $this->correct_options)));
        }

        return $this->correct_option ? [strtolower((string) $this->correct_option)] : [];
    }

    public function isUsedInPublishedExam(): bool
    {
        return $this->examQuestions()
            ->whereHas('exam', fn ($query) => $query->whereIn('status', [
                Exam::STATUS_PUBLISHED, Exam::STATUS_ONGOING, Exam::STATUS_COMPLETED,
            ]))
            ->exists();
    }

    protected function branchRelations(): array
    {
        return [
            ['project', 'projects.branch_id'],
            ['course.project', 'projects.branch_id'],
        ];
    }
}

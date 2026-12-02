<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AssessmentQuestion extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    public const TYPE_MCQ = 'mcq';
    public const TYPE_MCQ_SINGLE = 'mcq_single';
    public const TYPE_TRUE_FALSE = 'true_false';
    public const TYPE_SHORT_ANSWER = 'short_answer';
    public const TYPE_DESCRIPTIVE = 'descriptive';
    public const TYPE_WRITTEN = 'written';
    public const TYPE_PRACTICAL = 'practical';
    public const TYPE_FILL_IN_BLANKS = 'fill_in_blanks';
    public const TYPE_MATCHING = 'matching';

    public const DIFFICULTY_EASY = 'easy';
    public const DIFFICULTY_MEDIUM = 'medium';
    public const DIFFICULTY_HARD = 'hard';

    protected $table = 'assessment_question_bank';

    protected $fillable = [
        'institute_id', 'project_id', 'course_id', 'subject', 'module_name', 'unit_name',
        'topic', 'category', 'competency', 'learning_outcome', 'tags',
        'question_type', 'difficulty', 'question', 'explanation', 'marks', 'negative_marks',
        'option_a', 'option_b', 'option_c', 'option_d', 'correct_option',
        'correct_options', 'multiple_correct', 'correct_answer', 'answer_meta',
        'reference_file_path', 'question_hash', 'is_active', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
            'negative_marks' => 'decimal:2',
            'correct_options' => 'array',
            'multiple_correct' => 'boolean',
            'tags' => 'array',
            'answer_meta' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $question) {
            $question->question_type = self::normalizeType($question->question_type);
            $question->tags = self::normalizeTags($question->tags);
            $question->question_hash = $question->computeHash();
        });
    }

    public static function types(): array
    {
        return [
            self::TYPE_MCQ_SINGLE => 'MCQ (Single Correct)',
            self::TYPE_TRUE_FALSE => 'True / False',
            self::TYPE_SHORT_ANSWER => 'Short Answer',
            self::TYPE_DESCRIPTIVE => 'Descriptive',
            self::TYPE_FILL_IN_BLANKS => 'Fill in the Blanks',
            self::TYPE_MATCHING => 'Matching',
            // legacy/compatible
            self::TYPE_MCQ => 'MCQ (Legacy)',
            self::TYPE_WRITTEN => 'Written',
            self::TYPE_PRACTICAL => 'Practical',
        ];
    }

    public static function creatableTypes(): array
    {
        return [
            self::TYPE_MCQ_SINGLE => 'MCQ (Single Correct)',
            self::TYPE_TRUE_FALSE => 'True / False',
            self::TYPE_SHORT_ANSWER => 'Short Answer',
            self::TYPE_DESCRIPTIVE => 'Descriptive',
            self::TYPE_FILL_IN_BLANKS => 'Fill in the Blanks',
            self::TYPE_MATCHING => 'Matching',
        ];
    }

    public static function normalizeType(?string $type): string
    {
        $type = strtolower(trim((string) $type));
        return match ($type) {
            'mcq' => self::TYPE_MCQ, // legacy; keep for compatibility (single/multi)
            'written' => self::TYPE_WRITTEN, // legacy manual
            '' => self::TYPE_MCQ_SINGLE,
            default => $type,
        };
    }

    public static function normalizeTags(mixed $tags): array
    {
        if (is_string($tags)) {
            $tags = preg_split('/[,;\n]+/', $tags) ?: [];
        }
        if (! is_array($tags)) {
            return [];
        }
        $normalized = [];
        foreach ($tags as $tag) {
            $tag = trim((string) $tag);
            if ($tag === '') {
                continue;
            }
            $key = mb_strtolower($tag);
            $normalized[$key] = $tag;
        }
        return array_values($normalized);
    }

    public function computeHash(): string
    {
        $payload = [
            'type' => self::normalizeType($this->question_type),
            'question' => self::normalizeText($this->question),
            'options' => array_map(fn ($v) => self::normalizeText($v), $this->options()),
            'correct' => $this->correctOptionKeys(),
            'correct_answer' => self::normalizeText($this->correct_answer),
            'meta' => $this->answer_meta ?? [],
        ];
        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    public static function normalizeText(?string $value): string
    {
        $value = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';
        return mb_strtolower($value);
    }

    public function institute(): BelongsTo { return $this->belongsTo(Institute::class); }
    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function updater(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }
    public function examQuestions(): HasMany { return $this->hasMany(ExamQuestion::class, 'question_bank_id'); }

    public function scopeForInstitute($query, int $instituteId)
    {
        return $query->where('institute_id', $instituteId);
    }

    public function scopeManageableBy($query, User $user)
    {
        $query->forInstitute((int) $user->institute_id);
        if ($user->isTrainer()) {
            $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                  ->orWhere('is_active', true); // shared/active questions visible to trainers; edit restricted in controller
            });
        }
        return $query;
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->created_by === (int) $user->id;
    }

    public function canBeManagedBy(User $user): bool
    {
        if ((int) $this->institute_id !== (int) $user->institute_id) {
            return false;
        }
        if ($user->isInstituteAdmin() || ($user->role === 'admin' && $user->institute_id !== null)) {
            return true;
        }
        // admin/staff role in this app - allow if not trainer; keep conservative
        return ! $user->isTrainer() || $this->isOwnedBy($user);
    }

    public function options(): array
    {
        if ($this->question_type === self::TYPE_TRUE_FALSE) {
            return ['a' => $this->option_a ?: 'True', 'b' => $this->option_b ?: 'False'];
        }

        return array_filter([
            'a' => $this->option_a,
            'b' => $this->option_b,
            'c' => $this->option_c,
            'd' => $this->option_d,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public function correctOptionKeys(): array
    {
        if ($this->multiple_correct && is_array($this->correct_options) && $this->correct_options !== []) {
            return array_values(array_unique(array_filter(array_map(fn ($v) => strtolower(trim((string) $v)), $this->correct_options))));
        }
        return $this->correct_option ? [strtolower(trim((string) $this->correct_option))] : [];
    }

    public function correctOptions(): array
    {
        return $this->correctOptionKeys();
    }

    public function isUsedInPublishedExam(): bool
    {
        return $this->examQuestions()
            ->whereHas('exam', fn ($query) => $query->whereIn('status', [
                Exam::STATUS_PUBLISHED, Exam::STATUS_ONGOING, Exam::STATUS_COMPLETED,
            ]))
            ->exists();
    }

    public function typeLabel(): string
    {
        return self::types()[self::normalizeType($this->question_type)] ?? Str::headline((string) $this->question_type);
    }

    public function isChoiceType(): bool
    {
        return in_array($this->question_type, [self::TYPE_MCQ_SINGLE, self::TYPE_MCQ, self::TYPE_TRUE_FALSE], true);
    }

    public function isManualType(): bool
    {
        return in_array($this->question_type, [self::TYPE_SHORT_ANSWER, self::TYPE_DESCRIPTIVE, self::TYPE_WRITTEN, self::TYPE_PRACTICAL], true);
    }

    public function isAutoGradableType(): bool
    {
        return $this->isChoiceType() || in_array($this->question_type, [self::TYPE_FILL_IN_BLANKS, self::TYPE_MATCHING], true);
    }

    protected function branchRelations(): array
    {
        return [
            ['project', 'projects.branch_id'],
            ['course.project', 'projects.branch_id'],
        ];
    }
}

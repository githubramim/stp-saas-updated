<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamQuestion extends Model
{
    public const TYPE_MCQ = 'mcq';

    public const TYPE_WRITTEN = 'written';

    public const TYPE_PRACTICAL = 'practical';

    protected $fillable = [
        'exam_id', 'question_bank_id', 'question_type', 'question', 'topic', 'difficulty',
        'option_a', 'option_b', 'option_c', 'option_d', 'correct_option',
        'correct_options', 'multiple_correct', 'negative_marks', 'marks', 'display_order',
        'reference_file_path',
    ];

    protected function casts(): array
    {
        return [
            'correct_options' => 'array',
            'multiple_correct' => 'boolean',
            'negative_marks' => 'decimal:2',
            'marks' => 'decimal:2',
            'display_order' => 'integer',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }

    public function bankQuestion(): BelongsTo
    {
        return $this->belongsTo(AssessmentQuestion::class, 'question_bank_id');
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(AssessmentCriterion::class);
    }

    public function isMcq(): bool
    {
        return $this->question_type === self::TYPE_MCQ;
    }

    public function hasNegativeMarking(): bool
    {
        return (float) $this->negative_marks > 0;
    }

    /**
     * Marks awarded for a given answer. An exam-level negative-mark override
     * wins over the question-level value; blank answers always score zero.
     */
    public function awardFor(mixed $givenAnswer, ?float $negativeOverride = null): float
    {
        if (! $this->isMcq()) {
            return 0.0;
        }

        $given = self::normalizeSelection($givenAnswer);

        if ($given === []) {
            return 0.0;
        }

        $negative = $negativeOverride !== null
            ? round(max($negativeOverride, 0), 2)
            : round((float) $this->negative_marks, 2);

        return $this->isCorrect($givenAnswer) ? round((float) $this->marks, 2) : -$negative;
    }

    public function isCorrect(mixed $givenAnswer): ?bool
    {
        if (! $this->isMcq()) {
            return null;
        }

        $given = self::normalizeSelection($givenAnswer);

        if ($given === []) {
            return null;
        }

        $correct = $this->correctOptionKeys();

        if ($correct === []) {
            return null;
        }

        sort($given);
        sort($correct);

        if ($this->multiple_correct) {
            return $given === $correct;
        }

        return count($given) === 1 && $given[0] === $correct[0];
    }

    /**
     * @return array<string, string>
     */
    public function options(): array
    {
        $options = [
            'a' => $this->option_a,
            'b' => $this->option_b,
            'c' => $this->option_c,
            'd' => $this->option_d,
        ];

        if ($this->question_bank_id && $this->bankQuestion) {
            foreach ($this->bankQuestion->options() as $key => $value) {
                $options[$key] = $options[$key] ?: $value;
            }
        }

        return array_filter($options, fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @return array<int, string>
     */
    public function correctOptionKeys(): array
    {
        if ($this->multiple_correct && is_array($this->correct_options) && $this->correct_options !== []) {
            return self::normalizeSelection($this->correct_options);
        }

        return $this->correct_option ? [strtolower(trim((string) $this->correct_option))] : [];
    }

    /**
     * @return array<int, string>
     */
    public static function normalizeSelection(mixed $value): array
    {
        if (is_array($value)) {
            $items = $value;
        } elseif (is_string($value) && str_starts_with(trim($value), '[')) {
            $decoded = json_decode($value, true);
            $items = is_array($decoded) ? $decoded : [$value];
        } elseif (is_string($value) && str_contains($value, ',')) {
            $items = explode(',', $value);
        } elseif ($value === null || $value === '') {
            return [];
        } else {
            $items = [$value];
        }

        $items = array_map(
            fn ($item) => strtolower(trim((string) $item)),
            array_filter($items, fn ($item) => $item !== null && $item !== '')
        );

        return array_values(array_unique($items));
    }
}

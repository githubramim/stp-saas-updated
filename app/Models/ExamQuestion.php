<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamQuestion extends Model
{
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

    protected $fillable = [
        'exam_id', 'question_bank_id', 'source_question_hash', 'question_type', 'question', 'explanation',
        'topic', 'module_name', 'unit_name', 'competency', 'learning_outcome', 'category', 'tags', 'difficulty',
        'option_a', 'option_b', 'option_c', 'option_d', 'correct_option',
        'correct_options', 'correct_answer', 'answer_meta', 'multiple_correct',
        'negative_marks', 'marks', 'display_order', 'reference_file_path',
    ];

    protected function casts(): array
    {
        return [
            'correct_options' => 'array',
            'multiple_correct' => 'boolean',
            'tags' => 'array',
            'answer_meta' => 'array',
            'negative_marks' => 'decimal:2',
            'marks' => 'decimal:2',
            'display_order' => 'integer',
        ];
    }

    public function exam(): BelongsTo { return $this->belongsTo(Exam::class); }
    public function answers(): HasMany { return $this->hasMany(ExamAnswer::class); }
    public function bankQuestion(): BelongsTo { return $this->belongsTo(AssessmentQuestion::class, 'question_bank_id'); }
    public function criteria(): HasMany { return $this->hasMany(AssessmentCriterion::class); }

    public function isMcq(): bool
    {
        return in_array($this->question_type, [self::TYPE_MCQ, self::TYPE_MCQ_SINGLE, self::TYPE_TRUE_FALSE], true);
    }

    public function isAutoGradable(): bool
    {
        return $this->isMcq() || in_array($this->question_type, [self::TYPE_FILL_IN_BLANKS, self::TYPE_MATCHING], true);
    }

    public function hasNegativeMarking(): bool
    {
        return (float) $this->negative_marks > 0;
    }

    public function awardFor(mixed $givenAnswer, ?float $negativeOverride = null): float
    {
        if (! $this->isAutoGradable()) {
            return 0.0;
        }

        $normalized = $this->normalizeGiven($givenAnswer);
        $blank = is_array($normalized) ? $normalized === [] : trim((string) $normalized) === '';
        if ($blank) {
            return 0.0;
        }

        $negative = $negativeOverride !== null
            ? round(max($negativeOverride, 0), 2)
            : round((float) $this->negative_marks, 2);

        return $this->isCorrect($givenAnswer) ? round((float) $this->marks, 2) : -$negative;
    }

    public function isCorrect(mixed $givenAnswer): ?bool
    {
        $normalized = $this->normalizeGiven($givenAnswer);
        $blank = is_array($normalized) ? $normalized === [] : trim((string) $normalized) === '';
        if ($blank) {
            return null;
        }

        if ($this->isMcq()) {
            $given = self::normalizeSelection($givenAnswer);
            $correct = $this->correctOptionKeys();
            if ($correct === []) return null;
            sort($given); sort($correct);
            if ($this->multiple_correct) return $given === $correct;
            return count($given) === 1 && ($given[0] ?? null) === ($correct[0] ?? null);
        }

        if ($this->question_type === self::TYPE_FILL_IN_BLANKS) {
            $expected = $this->expectedFillAnswers();
            if ($expected === []) return null;
            $givenArr = is_array($normalized) ? array_values($normalized) : [$normalized];
            if (count($givenArr) !== count($expected)) return false;
            foreach ($expected as $i => $exp) {
                $g = self::normText($givenArr[$i] ?? '');
                $opts = array_map(fn ($v) => self::normText($v), is_array($exp) ? $exp : [$exp]);
                if (! in_array($g, $opts, true)) return false;
            }
            return true;
        }

        if ($this->question_type === self::TYPE_MATCHING) {
            $expected = $this->expectedMatching();
            if ($expected === []) return null;
            $givenMap = is_array($normalized) ? $normalized : [];
            foreach ($expected as $left => $right) {
                if (self::normText($givenMap[$left] ?? '') !== self::normText($right)) return false;
            }
            return true;
        }

        // Short/descriptive/practical/written: manual
        return null;
    }

    public function options(): array
    {
        $options = [
            'a' => $this->option_a,
            'b' => $this->option_b,
            'c' => $this->option_c,
            'd' => $this->option_d,
        ];
        if ($this->question_type === self::TYPE_TRUE_FALSE) {
            $options['a'] = $options['a'] ?: 'True';
            $options['b'] = $options['b'] ?: 'False';
            unset($options['c'], $options['d']);
        }
        return array_filter($options, fn ($value) => $value !== null && $value !== '');
    }

    public function correctOptionKeys(): array
    {
        if ($this->multiple_correct && is_array($this->correct_options) && $this->correct_options !== []) {
            return self::normalizeSelection($this->correct_options);
        }
        return $this->correct_option ? [strtolower(trim((string) $this->correct_option))] : [];
    }

    public function normalizeGiven(mixed $value): mixed
    {
        if ($this->isMcq()) return self::normalizeSelection($value);
        if ($this->question_type === self::TYPE_FILL_IN_BLANKS) {
            if (is_array($value)) return array_map(fn ($v) => trim((string) $v), array_values($value));
            if (is_string($value) && str_starts_with(trim($value), '[')) {
                $d = json_decode($value, true);
                if (is_array($d)) return array_map(fn ($v) => trim((string) $v), array_values($d));
            }
            if (is_string($value) && $value !== '') return array_map('trim', explode('|', $value));
            return [];
        }
        if ($this->question_type === self::TYPE_MATCHING) {
            if (is_array($value)) {
                $out = [];
                foreach ($value as $k => $v) $out[trim((string) $k)] = trim((string) $v);
                return $out;
            }
            if (is_string($value) && str_starts_with(trim($value), '{')) {
                $d = json_decode($value, true);
                if (is_array($d)) return $d;
            }
            return [];
        }
        if (is_string($value)) return trim($value);
        return $value;
    }

    public function expectedFillAnswers(): array
    {
        $meta = $this->answer_meta ?? [];
        $answers = $meta['blanks'] ?? $meta['answers'] ?? null;
        if (is_array($answers) && $answers !== []) return array_values($answers);
        if (is_string($this->correct_answer) && trim($this->correct_answer) !== '') {
            $parts = preg_split('/\s*\|\s*/', trim($this->correct_answer));
            return array_map(fn ($p) => array_map('trim', explode('||', $p)), $parts ?: []);
        }
        return [];
    }

    public function expectedMatching(): array
    {
        $meta = $this->answer_meta ?? [];
        $pairs = $meta['pairs'] ?? null;
        $out = [];
        if (is_array($pairs)) {
            foreach ($pairs as $p) {
                $l = trim((string) ($p['left'] ?? $p['question'] ?? ''));
                $r = trim((string) ($p['right'] ?? $p['answer'] ?? ''));
                if ($l !== '' && $r !== '') $out[$l] = $r;
            }
        }
        return $out;
    }

    public static function normalizeSelection(mixed $value): array
    {
        if (is_array($value)) $items = $value;
        elseif (is_string($value) && str_starts_with(trim($value), '[')) {
            $decoded = json_decode($value, true);
            $items = is_array($decoded) ? $decoded : [$value];
        } elseif (is_string($value) && str_contains($value, ',')) $items = explode(',', $value);
        elseif ($value === null || $value === '') return [];
        else $items = [$value];

        $items = array_map(fn ($item) => strtolower(trim((string) $item)), array_filter($items, fn ($item) => $item !== null && $item !== ''));
        return array_values(array_unique($items));
    }

    public static function normText(mixed $value): string
    {
        $v = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';
        return mb_strtolower($v);
    }

    /**
     * Tenancy is inherited from the parent record because this table has no
     * direct institute_id column.
     */
    protected function instituteRelations(): array
    {
        return [
            ['exam', 'exams.institute_id'],
        ];
    }
}

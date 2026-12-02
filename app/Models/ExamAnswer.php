<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAnswer extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'exam_result_id', 'exam_attempt_id', 'exam_question_id', 'given_answer',
        'answer_text', 'selected_options', 'file_path', 'file_name', 'file_mime',
        'file_size', 'marked_for_review', 'question_order', 'options_order',
        'is_correct', 'marks_awarded', 'manual_marks', 'feedback', 'graded_by',
        'graded_at', 'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'selected_options' => 'array',
            'options_order' => 'array',
            'marked_for_review' => 'boolean',
            'is_correct' => 'boolean',
            'marks_awarded' => 'decimal:2',
            'manual_marks' => 'decimal:2',
            'graded_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(ExamResult::class, 'exam_result_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ExamQuestion::class, 'exam_question_id');
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function criterionGrades(): HasMany
    {
        return $this->hasMany(AssessmentCriterionGrade::class, 'exam_answer_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(AssessmentGrade::class, 'exam_answer_id');
    }

    public function displayAnswer(): string
    {
        $q = $this->question;
        $type = $q?->question_type;

        if ($q && $q->isMcq()) {
            $selected = ExamQuestion::normalizeSelection($this->selected_options ?? $this->given_answer);
            if ($selected !== []) {
                $opts = $q->options();
                return implode(', ', array_map(fn ($k) => strtoupper($k).(isset($opts[$k]) ? '. '.$opts[$k] : ''), $selected));
            }
        }

        if ($type === ExamQuestion::TYPE_FILL_IN_BLANKS) {
            $val = $this->selected_options;
            if (is_string($this->answer_text) && str_starts_with(trim($this->answer_text), '[')) {
                $decoded = json_decode($this->answer_text, true);
                if (is_array($decoded)) $val = $decoded;
            }
            if (is_array($val)) return implode(' | ', array_map(fn ($v) => (string) $v, $val));
        }

        if ($type === ExamQuestion::TYPE_MATCHING) {
            $val = $this->selected_options;
            if (is_string($this->answer_text) && str_starts_with(trim($this->answer_text), '{')) {
                $decoded = json_decode($this->answer_text, true);
                if (is_array($decoded)) $val = $decoded;
            }
            if (is_array($val)) {
                return collect($val)->map(fn ($r, $l) => "{$l} => {$r}")->implode('; ');
            }
        }

        if ($this->answer_text) {
            return $this->answer_text;
        }

        if ($this->selected_options) {
            return implode(', ', array_map('strtoupper', (array) $this->selected_options));
        }

        return (string) $this->given_answer;
    }

    /**
     * Tenancy is inherited from the parent record because this table has no
     * direct institute_id column.
     */
    protected function instituteRelations(): array
    {
        return [
            ['attempt', 'exam_attempts.institute_id'],
            ['result', 'exam_results.institute_id'],
        ];
    }
}

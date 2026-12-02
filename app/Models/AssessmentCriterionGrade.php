<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentCriterionGrade extends Model
{
    use BelongsToInstitute;

    protected $table = 'assessment_criterion_grades';

    protected $fillable = [
        'institute_id', 'exam_attempt_id', 'exam_answer_id', 'assessment_criterion_id',
        'marks', 'feedback', 'graded_by', 'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
            'graded_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function answer(): BelongsTo
    {
        return $this->belongsTo(ExamAnswer::class, 'exam_answer_id');
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(AssessmentCriterion::class, 'assessment_criterion_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}

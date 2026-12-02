<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentGrade extends Model
{
    use BelongsToInstitute;

    protected $table = 'assessment_grades';

    protected $fillable = [
        'institute_id', 'exam_attempt_id', 'exam_answer_id', 'action',
        'marks', 'feedback', 'graded_by',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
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

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}

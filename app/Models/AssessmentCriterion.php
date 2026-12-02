<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentCriterion extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'exam_id', 'exam_question_id', 'title', 'description', 'marks', 'display_order',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
            'display_order' => 'integer',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ExamQuestion::class, 'exam_question_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(AssessmentCriterionGrade::class);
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

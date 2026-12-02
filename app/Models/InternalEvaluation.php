<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalEvaluation extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    protected $fillable = [
        'institute_id', 'batch_id', 'trainer_id', 'student_id',
        'rating_score', 'review_comments', 'is_anonymous',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    protected function branchRelations(): array
    {
        return [
            ['batch.project', 'projects.branch_id'],
            ['trainer', 'users.branch_id'],
        ];
    }
}

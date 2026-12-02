<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'student_id', 'action', 'description', 'old_value', 'new_value', 'performed_by',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /**
     * Tenancy is inherited from the parent record because this table has no
     * direct institute_id column.
     */
    protected function instituteRelations(): array
    {
        return [
            ['student', 'students.institute_id'],
        ];
    }
}

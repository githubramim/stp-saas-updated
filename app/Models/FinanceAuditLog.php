<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;

class FinanceAuditLog extends Model
{
    use BelongsToInstitute;

    public $timestamps = false;
    protected $fillable = ['institute_id','branch_id','user_id','auditable_type','auditable_id','action','old_values','new_values','ip','user_agent','created_at'];
    protected function casts(): array { return ['old_values'=>'array','new_values'=>'array','created_at'=>'datetime']; }
}
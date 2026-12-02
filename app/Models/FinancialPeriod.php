<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;

class FinancialPeriod extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    protected $fillable = ['institute_id','branch_id','name','start_date','end_date','status','closed_by','closed_at'];
    protected function casts(): array { return ['start_date'=>'date','end_date'=>'date','closed_at'=>'datetime']; }
}
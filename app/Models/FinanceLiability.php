<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;

class FinanceLiability extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    protected $fillable = ['institute_id','branch_id','coa_account_id','name','category','liability_date','due_date','amount','paid_amount','status','payee_name','attachment_path','notes','created_by'];
    protected function casts(): array { return ['liability_date'=>'date','due_date'=>'date','amount'=>'decimal:2','paid_amount'=>'decimal:2']; }
}
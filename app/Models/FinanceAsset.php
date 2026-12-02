<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;

class FinanceAsset extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    protected $fillable = ['institute_id','branch_id','coa_account_id','name','category','acquisition_date','cost','accumulated_depreciation','current_value','status','vendor_name','attachment_path','notes','created_by'];
    protected function casts(): array { return ['acquisition_date'=>'date','cost'=>'decimal:2','accumulated_depreciation'=>'decimal:2','current_value'=>'decimal:2']; }
}
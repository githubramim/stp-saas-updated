<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceTransfer extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    protected $fillable = ['institute_id','branch_id','from_account_id','to_account_id','amount','transfer_date','reference','description','attachment_path','status','created_by','approved_by','journal_entry_id'];
    protected function casts(): array { return ['amount'=>'decimal:2','transfer_date'=>'date']; }
    public function fromAccount(): BelongsTo { return $this->belongsTo(FinanceAccount::class,'from_account_id'); }
    public function toAccount(): BelongsTo { return $this->belongsTo(FinanceAccount::class,'to_account_id'); }
}
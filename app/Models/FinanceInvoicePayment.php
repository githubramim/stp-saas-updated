<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceInvoicePayment extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    protected $fillable = ['institute_id','branch_id','invoice_id','finance_account_id','payment_date','amount','payment_method','reference','receipt_no','attachment_path','created_by','journal_entry_id'];
    protected function casts(): array { return ['payment_date'=>'date','amount'=>'decimal:2']; }
    public function invoice(): BelongsTo { return $this->belongsTo(FinanceInvoice::class,'invoice_id'); }
    public function financeAccount(): BelongsTo { return $this->belongsTo(FinanceAccount::class,'finance_account_id'); }
}
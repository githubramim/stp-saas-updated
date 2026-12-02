<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceInvoice extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    protected $fillable = ['institute_id','branch_id','invoice_no','customer_type','student_id','customer_name','customer_email','customer_phone','customer_address','invoice_date','due_date','subtotal','discount_amount','tax_amount','total_amount','paid_amount','due_amount','status','notes','terms','created_by','approved_by','journal_entry_id'];
    protected function casts(): array { return ['invoice_date'=>'date','due_date'=>'date','subtotal'=>'decimal:2','discount_amount'=>'decimal:2','tax_amount'=>'decimal:2','total_amount'=>'decimal:2','paid_amount'=>'decimal:2','due_amount'=>'decimal:2']; }
    public function items(): HasMany { return $this->hasMany(FinanceInvoiceItem::class,'invoice_id'); }
    public function payments(): HasMany { return $this->hasMany(FinanceInvoicePayment::class,'invoice_id'); }
}
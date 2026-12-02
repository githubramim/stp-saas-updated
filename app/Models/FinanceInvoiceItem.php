<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceInvoiceItem extends Model
{
    use BelongsToInstitute;

    protected $fillable = ['invoice_id','description','quantity','unit_price','tax_rate_id','tax_amount','line_total'];
    protected function casts(): array { return ['quantity'=>'decimal:2','unit_price'=>'decimal:2','tax_amount'=>'decimal:2','line_total'=>'decimal:2']; }
    public function invoice(): BelongsTo { return $this->belongsTo(FinanceInvoice::class,'invoice_id'); }

    /**
     * Tenancy is inherited from the parent record because this table has no
     * direct institute_id column.
     */
    protected function instituteRelations(): array
    {
        return [
            ['invoice', 'finance_invoices.institute_id'],
        ];
    }
}

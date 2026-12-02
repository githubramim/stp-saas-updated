<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalLine extends Model
{
    use BelongsToInstitute;

    protected $fillable = ['journal_entry_id','account_id','finance_account_id','debit','credit','memo'];
    protected function casts(): array { return ['debit'=>'decimal:2','credit'=>'decimal:2']; }
    public function entry(): BelongsTo { return $this->belongsTo(JournalEntry::class,'journal_entry_id'); }
    public function account(): BelongsTo { return $this->belongsTo(ChartOfAccount::class,'account_id'); }
    public function financeAccount(): BelongsTo { return $this->belongsTo(FinanceAccount::class,'finance_account_id'); }

    /**
     * Tenancy is inherited from the parent record because this table has no
     * direct institute_id column.
     */
    protected function instituteRelations(): array
    {
        return [
            ['entry', 'journal_entries.institute_id'],
        ];
    }
}

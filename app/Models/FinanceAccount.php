<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceAccount extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    protected $fillable = ['institute_id','branch_id','coa_account_id','name','type','bank_name','account_number','opening_balance','current_balance','is_active','meta','created_by'];
    protected function casts(): array { return ['opening_balance'=>'decimal:2','current_balance'=>'decimal:2','is_active'=>'boolean','meta'=>'array']; }
    public function coaAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class,'coa_account_id'); }
    public function transactions(): HasMany { return $this->hasMany(Transaction::class,'finance_account_id'); }
    public function journalLines(): HasMany { return $this->hasMany(JournalLine::class,'finance_account_id'); }
}
<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalEntry extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    protected $fillable = ['institute_id','branch_id','period_id','entry_no','entry_date','source_type','source_id','reference','description','status','posted_by','approved_by','reversed_entry_id','meta'];
    protected function casts(): array { return ['entry_date'=>'date','meta'=>'array']; }
    public function lines(): HasMany { return $this->hasMany(JournalLine::class); }
    public function period(): BelongsTo { return $this->belongsTo(FinancialPeriod::class,'period_id'); }
}
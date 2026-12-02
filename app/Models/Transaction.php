<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    protected $fillable = [
        'institute_id', 'branch_id', 'finance_account_id', 'finance_category_id', 'student_id', 'batch_id', 'type', 'category',
        'amount', 'transaction_date', 'receipt_number', 'payment_method', 'description',
        'status', 'vendor_name', 'attachment_path', 'tax_rate_id', 'tax_amount', 'paid_amount', 'due_amount',
        'approved_by', 'approved_at', 'created_by', 'updated_by', 'source_type', 'source_id', 'journal_entry_id',
        'voided_at', 'voided_by', 'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_amount' => 'decimal:2',
            'approved_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function institute(): BelongsTo { return $this->belongsTo(Institute::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function batch(): BelongsTo { return $this->belongsTo(Batch::class); }
    public function financeAccount(): BelongsTo { return $this->belongsTo(FinanceAccount::class); }
    public function financeCategory(): BelongsTo { return $this->belongsTo(FinanceCategory::class); }
    public function taxRate(): BelongsTo { return $this->belongsTo(TaxRate::class); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function isVoided(): bool { return $this->status === 'void' || $this->voided_at !== null; }
}
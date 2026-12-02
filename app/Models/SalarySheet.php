<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class SalarySheet extends Model
{
    use BelongsToBranch;

    use BelongsToInstitute;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'institute_id', 'user_id', 'month', 'basic_salary', 'allowance', 'bonus', 'overtime', 'advance_salary',
        'deduction', 'net_salary', 'status', 'paid_on', 'payment_method', 'finance_account_id', 'slip_number',
        'approved_by', 'approved_at', 'transaction_id', 'journal_entry_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2', 'allowance' => 'decimal:2', 'bonus' => 'decimal:2', 'overtime' => 'decimal:2',
            'advance_salary' => 'decimal:2', 'deduction' => 'decimal:2', 'net_salary' => 'decimal:2', 'paid_on' => 'date', 'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SalarySheet $sheet) {
            $sheet->net_salary = round(
                (float) $sheet->basic_salary + (float) $sheet->allowance + (float) ($sheet->bonus ?? 0) + (float) ($sheet->overtime ?? 0)
                - (float) $sheet->deduction - (float) ($sheet->advance_salary ?? 0),
                2
            );
        });
    }

    public function institute(): BelongsTo { return $this->belongsTo(Institute::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function transaction(): BelongsTo { return $this->belongsTo(Transaction::class); }
    public function financeAccount(): BelongsTo { return $this->belongsTo(FinanceAccount::class); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }

    public function monthLabel(): string
    {
        try { return Carbon::createFromFormat('Y-m', $this->month)->format('F Y'); } catch (\Throwable) { return $this->month; }
    }

    public function isPaid(): bool { return $this->status === self::STATUS_PAID; }
}
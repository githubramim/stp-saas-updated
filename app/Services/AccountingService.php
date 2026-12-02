<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\FinanceAccount;
use App\Models\FinanceAuditLog;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingService
{
    public function ensureDefaults(int $instituteId, ?int $branchId = null): void
    {
        // Platform-level users (for example a super admin browsing without an
        // impersonated tenant) have no institute. Never write tenant rows with
        // a zero/negative institute id; it would violate the tenant foreign key.
        if ($instituteId <= 0) {
            return;
        }

        $defaults = [
            ['code' => '1000', 'name' => 'Cash in Hand', 'type' => 'asset', 'sub_type' => 'cash', 'normal_balance' => 'debit'],
            ['code' => '1100', 'name' => 'Bank Accounts', 'type' => 'asset', 'sub_type' => 'bank', 'normal_balance' => 'debit'],
            ['code' => '1200', 'name' => 'Accounts Receivable', 'type' => 'asset', 'sub_type' => 'receivable', 'normal_balance' => 'debit'],
            ['code' => '1300', 'name' => 'Fixed Assets', 'type' => 'asset', 'sub_type' => 'fixed_asset', 'normal_balance' => 'debit'],
            ['code' => '2000', 'name' => 'Accounts Payable', 'type' => 'liability', 'sub_type' => 'payable', 'normal_balance' => 'credit'],
            ['code' => '2100', 'name' => 'Tax Payable', 'type' => 'liability', 'sub_type' => 'tax', 'normal_balance' => 'credit'],
            ['code' => '3000', 'name' => 'Owner Equity', 'type' => 'equity', 'sub_type' => 'equity', 'normal_balance' => 'credit'],
            ['code' => '4000', 'name' => 'General Revenue', 'type' => 'revenue', 'sub_type' => 'revenue', 'normal_balance' => 'credit'],
            ['code' => '4100', 'name' => 'Course Fee Revenue', 'type' => 'revenue', 'sub_type' => 'revenue', 'normal_balance' => 'credit'],
            ['code' => '5000', 'name' => 'General Expense', 'type' => 'expense', 'sub_type' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '5100', 'name' => 'Salary Expense', 'type' => 'expense', 'sub_type' => 'salary', 'normal_balance' => 'debit'],
        ];
        foreach ($defaults as $d) {
            ChartOfAccount::firstOrCreate(
                ['institute_id' => $instituteId, 'code' => $d['code']],
                $d + ['branch_id' => $branchId, 'is_system' => true, 'is_active' => true]
            );
        }
        FinancialPeriod::firstOrCreate(
            ['institute_id' => $instituteId, 'name' => now()->format('F Y')],
            ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->endOfMonth()->toDateString(), 'status' => 'open']
        );
        if (!FinanceAccount::where('institute_id', $instituteId)->exists()) {
            $cashCoa = ChartOfAccount::where('institute_id', $instituteId)->where('code', '1000')->first();
            FinanceAccount::create(['institute_id' => $instituteId, 'branch_id' => $branchId, 'coa_account_id' => $cashCoa?->id, 'name' => 'Cash in Hand', 'type' => 'cash', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true, 'created_by' => Auth::id()]);
        }
    }

    public function accountId(int $instituteId, string $code): int
    {
        $this->ensureDefaults($instituteId);
        return (int) ChartOfAccount::where('institute_id', $instituteId)->where('code', $code)->value('id');
    }

    public function post(array $payload, array $lines): JournalEntry
    {
        return DB::transaction(function () use ($payload, $lines) {
            $instituteId = (int) $payload['institute_id'];
            $this->ensureDefaults($instituteId, $payload['branch_id'] ?? null);
            $period = FinancialPeriod::where('institute_id', $instituteId)->where('status', 'open')
                ->whereDate('start_date', '<=', $payload['entry_date'])->whereDate('end_date', '>=', $payload['entry_date'])->first();
            if (!$period) {
                $period = FinancialPeriod::where('institute_id', $instituteId)->where('status', 'open')->latest('start_date')->first();
            }
            if (!$period) throw ValidationException::withMessages(['period' => 'No open financial period found.']);

            $debit = round(collect($lines)->sum(fn($l) => (float) ($l['debit'] ?? 0)), 2);
            $credit = round(collect($lines)->sum(fn($l) => (float) ($l['credit'] ?? 0)), 2);
            if (abs($debit - $credit) > 0.01 || $debit <= 0) {
                throw ValidationException::withMessages(['journal' => "Journal entry must be balanced. Debit {$debit} != Credit {$credit}."]);
            }

            $entry = JournalEntry::create([
                'institute_id' => $instituteId,
                'branch_id' => $payload['branch_id'] ?? null,
                'period_id' => $period->id,
                'entry_no' => $this->nextEntryNo($instituteId),
                'entry_date' => $payload['entry_date'],
                'source_type' => $payload['source_type'] ?? null,
                'source_id' => $payload['source_id'] ?? null,
                'reference' => $payload['reference'] ?? null,
                'description' => $payload['description'] ?? null,
                'status' => 'posted',
                'posted_by' => Auth::id(),
                'approved_by' => $payload['approved_by'] ?? Auth::id(),
            ]);
            foreach ($lines as $line) {
                $d = round((float) ($line['debit'] ?? 0), 2);
                $c = round((float) ($line['credit'] ?? 0), 2);
                if (($d > 0 && $c > 0) || ($d == 0 && $c == 0)) continue;
                JournalLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => $line['account_id'],
                    'finance_account_id' => $line['finance_account_id'] ?? null,
                    'debit' => $d, 'credit' => $c, 'memo' => $line['memo'] ?? null,
                ]);
            }
            $this->refreshFinanceBalances($instituteId);
            $this->audit($instituteId, $payload['branch_id'] ?? null, $entry, 'journal_posted', null, $entry->toArray());
            return $entry->load('lines');
        });
    }

    public function reverse(JournalEntry $entry, string $reason): JournalEntry
    {
        return DB::transaction(function () use ($entry, $reason) {
            if ($entry->status === 'reversed') throw ValidationException::withMessages(['journal' => 'Entry already reversed.']);
            $lines = $entry->lines()->get()->map(fn($l) => [
                'account_id' => $l->account_id, 'finance_account_id' => $l->finance_account_id,
                'debit' => (float) $l->credit, 'credit' => (float) $l->debit, 'memo' => 'Reversal: ' . ($l->memo ?? ''),
            ])->all();
            $rev = $this->post([
                'institute_id' => $entry->institute_id, 'branch_id' => $entry->branch_id,
                'entry_date' => now()->toDateString(), 'source_type' => $entry->source_type, 'source_id' => $entry->source_id,
                'reference' => 'REV-' . $entry->entry_no, 'description' => 'Reversal of ' . $entry->entry_no . ': ' . $reason,
            ], $lines);
            $entry->update(['status' => 'reversed', 'reversed_entry_id' => $rev->id]);
            $this->audit($entry->institute_id, $entry->branch_id, $entry, 'journal_reversed', $entry->getOriginal(), $entry->toArray());
            return $rev;
        });
    }

    public function postTransaction(\App\Models\Transaction $tx): ?JournalEntry
    {
        $this->ensureDefaults($tx->institute_id, $tx->branch_id);
        $cashId = $this->resolveCashAccountId($tx);
        $offset = $tx->type === 'income' ? $this->accountId($tx->institute_id, '4100') : $this->accountId($tx->institute_id, $tx->category === 'Salary' ? '5100' : '5000');
        $amount = round((float) $tx->amount, 2);
        if ($amount <= 0) return null;
        $lines = $tx->type === 'income'
            ? [['account_id' => $cashId, 'finance_account_id' => $tx->finance_account_id, 'debit' => $amount, 'credit' => 0], ['account_id' => $offset, 'debit' => 0, 'credit' => $amount]]
            : [['account_id' => $offset, 'debit' => $amount, 'credit' => 0], ['account_id' => $cashId, 'finance_account_id' => $tx->finance_account_id, 'debit' => 0, 'credit' => $amount]];
        $entry = $this->post([
            'institute_id' => $tx->institute_id, 'branch_id' => $tx->branch_id, 'entry_date' => $tx->transaction_date?->toDateString() ?? now()->toDateString(),
            'source_type' => \App\Models\Transaction::class, 'source_id' => $tx->id, 'reference' => $tx->receipt_number,
            'description' => $tx->description ?: ($tx->category . ' transaction'),
        ], $lines);
        $tx->forceFill(['journal_entry_id' => $entry->id])->saveQuietly();
        return $entry;
    }

    public function postTransfer(FinanceAccount $from, FinanceAccount $to, float $amount, array $meta): JournalEntry
    {
        $fromCoa = $from->coa_account_id ?: $this->accountId($from->institute_id, $from->type === 'cash' ? '1000' : '1100');
        $toCoa = $to->coa_account_id ?: $this->accountId($to->institute_id, $to->type === 'cash' ? '1000' : '1100');
        return $this->post($meta + ['description' => $meta['description'] ?? 'Fund transfer'], [
            ['account_id' => $toCoa, 'finance_account_id' => $to->id, 'debit' => $amount, 'credit' => 0, 'memo' => 'Transfer in'],
            ['account_id' => $fromCoa, 'finance_account_id' => $from->id, 'debit' => 0, 'credit' => $amount, 'memo' => 'Transfer out'],
        ]);
    }

    public function refreshFinanceBalances(int $instituteId): void
    {
        $accounts = FinanceAccount::where('institute_id', $instituteId)->get();
        foreach ($accounts as $acc) {
            $movement = JournalLine::where('finance_account_id', $acc->id)
                ->whereHas('entry', fn($q) => $q->where('institute_id', $instituteId)->where('status', 'posted'))
                ->selectRaw('COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as bal')->value('bal');
            $acc->forceFill(['current_balance' => round((float) $acc->opening_balance + (float) $movement, 2)])->saveQuietly();
        }
    }

    public function audit(?int $instituteId, ?int $branchId, $auditable, string $action, $old, $new): void
    {
        FinanceAuditLog::create([
            'institute_id' => $instituteId, 'branch_id' => $branchId, 'user_id' => Auth::id(),
            'auditable_type' => is_object($auditable) ? get_class($auditable) : (string) $auditable,
            'auditable_id' => is_object($auditable) ? ($auditable->id ?? null) : null,
            'action' => $action, 'old_values' => $old, 'new_values' => $new,
            'ip' => request()->ip(), 'user_agent' => substr((string) request()->userAgent(), 0, 1000), 'created_at' => now(),
        ]);
    }

    private function nextEntryNo(int $instituteId): string
    {
        $n = (int) JournalEntry::where('institute_id', $instituteId)->count() + 1;
        do { $no = 'JE-' . now()->format('Ymd') . '-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT); $n++; } while (JournalEntry::where('institute_id', $instituteId)->where('entry_no', $no)->exists());
        return $no;
    }

    private function resolveCashAccountId(\App\Models\Transaction $tx): int
    {
        if ($tx->finance_account_id) {
            $fa = FinanceAccount::find($tx->finance_account_id);
            if ($fa && $fa->coa_account_id) return (int) $fa->coa_account_id;
        }
        return $this->accountId($tx->institute_id, '1000');
    }
}
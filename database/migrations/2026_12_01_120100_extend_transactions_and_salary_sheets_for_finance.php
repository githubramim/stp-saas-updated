<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'finance_account_id')) $table->foreignId('finance_account_id')->nullable()->after('branch_id')->constrained('finance_accounts')->nullOnDelete();
            if (!Schema::hasColumn('transactions', 'finance_category_id')) $table->foreignId('finance_category_id')->nullable()->after('category')->constrained('finance_categories')->nullOnDelete();
            if (!Schema::hasColumn('transactions', 'status')) $table->string('status', 20)->default('approved')->after('description');
            if (!Schema::hasColumn('transactions', 'vendor_name')) $table->string('vendor_name')->nullable()->after('status');
            if (!Schema::hasColumn('transactions', 'attachment_path')) $table->string('attachment_path')->nullable()->after('vendor_name');
            if (!Schema::hasColumn('transactions', 'tax_rate_id')) $table->foreignId('tax_rate_id')->nullable()->after('attachment_path')->constrained('tax_rates')->nullOnDelete();
            if (!Schema::hasColumn('transactions', 'tax_amount')) $table->decimal('tax_amount', 15, 2)->default(0)->after('tax_rate_id');
            if (!Schema::hasColumn('transactions', 'paid_amount')) $table->decimal('paid_amount', 15, 2)->nullable()->after('tax_amount');
            if (!Schema::hasColumn('transactions', 'due_amount')) $table->decimal('due_amount', 15, 2)->nullable()->after('paid_amount');
            if (!Schema::hasColumn('transactions', 'approved_by')) $table->foreignId('approved_by')->nullable()->after('due_amount')->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('transactions', 'approved_at')) $table->timestamp('approved_at')->nullable()->after('approved_by');
            if (!Schema::hasColumn('transactions', 'created_by')) $table->foreignId('created_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('transactions', 'updated_by')) $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('transactions', 'source_type')) $table->string('source_type')->nullable()->after('updated_by');
            if (!Schema::hasColumn('transactions', 'source_id')) $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            if (!Schema::hasColumn('transactions', 'journal_entry_id')) $table->foreignId('journal_entry_id')->nullable()->after('source_id')->constrained('journal_entries')->nullOnDelete();
            if (!Schema::hasColumn('transactions', 'voided_at')) $table->timestamp('voided_at')->nullable()->after('journal_entry_id');
            if (!Schema::hasColumn('transactions', 'voided_by')) $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('transactions', 'void_reason')) $table->string('void_reason')->nullable()->after('voided_by');
        });

        Schema::table('salary_sheets', function (Blueprint $table) {
            if (!Schema::hasColumn('salary_sheets', 'bonus')) $table->decimal('bonus', 12, 2)->default(0)->after('allowance');
            if (!Schema::hasColumn('salary_sheets', 'overtime')) $table->decimal('overtime', 12, 2)->default(0)->after('bonus');
            if (!Schema::hasColumn('salary_sheets', 'advance_salary')) $table->decimal('advance_salary', 12, 2)->default(0)->after('overtime');
            if (!Schema::hasColumn('salary_sheets', 'payment_method')) $table->string('payment_method')->nullable()->after('paid_on');
            if (!Schema::hasColumn('salary_sheets', 'finance_account_id')) $table->foreignId('finance_account_id')->nullable()->after('payment_method')->constrained('finance_accounts')->nullOnDelete();
            if (!Schema::hasColumn('salary_sheets', 'slip_number')) $table->string('slip_number', 50)->nullable()->after('finance_account_id');
            if (!Schema::hasColumn('salary_sheets', 'approved_by')) $table->foreignId('approved_by')->nullable()->after('slip_number')->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('salary_sheets', 'approved_at')) $table->timestamp('approved_at')->nullable()->after('approved_by');
            if (!Schema::hasColumn('salary_sheets', 'journal_entry_id')) $table->foreignId('journal_entry_id')->nullable()->after('transaction_id')->constrained('journal_entries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Additive finance columns are kept on rollback to avoid destructive data loss.
    }
};

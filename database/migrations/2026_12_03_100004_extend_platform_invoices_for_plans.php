<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_invoices', function (Blueprint $table) {
            // The invoice itself now records what was sold, so a payment can
            // activate the correct plan even when the subscription is new.
            $table->foreignId('plan_id')->nullable()->after('subscription_id')
                ->constrained()->nullOnDelete();
            $table->string('billing_interval')->nullable()->after('currency');
            $table->date('period_start')->nullable()->after('billing_interval');
            $table->date('period_end')->nullable()->after('period_start');
        });
    }

    public function down(): void
    {
        Schema::table('platform_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn(['billing_interval', 'period_start', 'period_end']);
        });
    }
};

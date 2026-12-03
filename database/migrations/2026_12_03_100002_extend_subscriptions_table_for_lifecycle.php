<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('gateway_subscription_id');
            $table->timestamp('grace_ends_at')->nullable()->after('trial_ends_at');
            $table->timestamp('suspended_at')->nullable()->after('grace_ends_at');
            $table->timestamp('last_dunned_at')->nullable()->after('suspended_at');
            $table->unsignedSmallInteger('dunning_count')->default(0)->after('last_dunned_at');
            $table->boolean('cancel_at_period_end')->default(false)->after('ends_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method', 'grace_ends_at', 'suspended_at',
                'last_dunned_at', 'dunning_count', 'cancel_at_period_end',
            ]);
        });
    }
};

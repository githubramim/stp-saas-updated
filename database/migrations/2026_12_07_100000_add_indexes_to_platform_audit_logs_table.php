<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MS5: indexes for the platform audit viewer.
 *
 * The audit table is append-only and already indexed by action, tenant and
 * actor. These extra indexes support the new free-text, category, target and
 * date-range filters without scanning the whole trail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_audit_logs', function (Blueprint $table) {
            $table->index('created_at');
            $table->index('actor_email');
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::table('platform_audit_logs', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['actor_email']);
            $table->dropIndex(['target_type', 'target_id']);
        });
    }
};

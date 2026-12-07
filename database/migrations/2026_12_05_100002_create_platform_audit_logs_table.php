<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable platform audit trail (MS1 foundation; expanded in MS5).
 *
 * Every privileged console action records who did it, from where, against
 * which tenant, and the before/after values. The model refuses updates and
 * deletes, and there is no update/delete route, so rows are append-only.
 *
 * institute_id uses nullOnDelete so the audit row survives even a permanent
 * tenant purge — the tenant id/name is also copied into the payload.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->string('actor_email')->nullable();
            $table->string('actor_role', 30)->nullable();

            $table->foreignId('institute_id')->nullable()->constrained()->nullOnDelete();
            $table->string('target_type')->nullable();
            $table->string('target_id')->nullable();

            $table->string('action', 120);
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('request_id', 64)->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index('action');
            $table->index(['institute_id', 'created_at']);
            $table->index(['actor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_audit_logs');
    }
};

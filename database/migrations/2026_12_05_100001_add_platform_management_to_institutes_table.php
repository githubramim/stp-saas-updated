<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tenant lifecycle columns for the platform console (MS1).
 *
 * - suspended_at / suspended_reason: an operator-level access block that is
 *   independent from the subscription lifecycle.
 * - deleted_at: soft delete. Tenant data is retained for a configurable
 *   retention window before an Owner may purge it irreversibly.
 * - purge_after: the earliest instant a permanent purge is allowed.
 * - created_by: the platform operator who provisioned the tenant.
 *
 * The migration is additive and leaves every existing row untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            if (! Schema::hasColumn('institutes', 'suspended_at')) {
                $table->timestamp('suspended_at')->nullable();
            }

            if (! Schema::hasColumn('institutes', 'suspended_reason')) {
                $table->string('suspended_reason')->nullable();
            }

            if (! Schema::hasColumn('institutes', 'deleted_at')) {
                $table->softDeletes();
                $table->index('deleted_at');
            }

            if (! Schema::hasColumn('institutes', 'purge_after')) {
                $table->timestamp('purge_after')->nullable();
                $table->index('purge_after');
            }

            if (! Schema::hasColumn('institutes', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            if (Schema::hasColumn('institutes', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }

            if (Schema::hasColumn('institutes', 'purge_after')) {
                $table->dropIndex(['purge_after']);
                $table->dropColumn('purge_after');
            }

            if (Schema::hasColumn('institutes', 'deleted_at')) {
                $table->dropIndex(['deleted_at']);
                $table->dropSoftDeletes();
            }

            if (Schema::hasColumn('institutes', 'suspended_reason')) {
                $table->dropColumn('suspended_reason');
            }

            if (Schema::hasColumn('institutes', 'suspended_at')) {
                $table->dropColumn('suspended_at');
            }
        });
    }
};

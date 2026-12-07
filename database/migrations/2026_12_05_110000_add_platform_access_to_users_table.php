<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MS3: platform operator access state.
 *
 * The console role (users.platform_role) decides what an operator may do; this
 * migration adds whether the operator may sign in to the console at all and who
 * invited them.
 *
 * Backwards compatibility: every existing account (including every legacy
 * super admin) is backfilled as "active" so nothing changes until an owner
 * deliberately suspends an operator from the new Access screen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'platform_status')) {
                $table->string('platform_status', 20)->default('active')->after('platform_role');
                $table->index('platform_status');
            }

            if (! Schema::hasColumn('users', 'platform_suspended_at')) {
                $table->timestamp('platform_suspended_at')->nullable();
            }

            if (! Schema::hasColumn('users', 'platform_suspended_reason')) {
                $table->string('platform_suspended_reason')->nullable();
            }

            if (! Schema::hasColumn('users', 'platform_invited_by')) {
                $table->foreignId('platform_invited_by')
                    ->nullable()
                    ->after('platform_suspended_reason')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });

        // Explicit backfill: older databases may have added the column without
        // applying the default to rows inserted before the upgrade.
        DB::table('users')->whereNull('platform_status')->update(['platform_status' => 'active']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'platform_invited_by')) {
                $table->dropConstrainedForeignId('platform_invited_by');
            }

            if (Schema::hasColumn('users', 'platform_suspended_reason')) {
                $table->dropColumn('platform_suspended_reason');
            }

            if (Schema::hasColumn('users', 'platform_suspended_at')) {
                $table->dropColumn('platform_suspended_at');
            }

            if (Schema::hasColumn('users', 'platform_status')) {
                $table->dropIndex(['platform_status']);
                $table->dropColumn('platform_status');
            }
        });
    }
};

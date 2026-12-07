<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Platform-console roles.
 *
 * The console used to be gated by the single is_super_admin flag. A platform
 * operator now also carries a role (owner, support, billing, developer) which
 * the platform permission middleware uses for fine-grained abilities.
 *
 * Backwards compatibility: every existing super admin is backfilled as an
 * owner, so behaviour is unchanged until MS3 exposes role management.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'platform_role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('platform_role', 30)->nullable()->after('is_super_admin');
                $table->index('platform_role');
            });
        }

        DB::table('users')
            ->where('is_super_admin', true)
            ->whereNull('platform_role')
            ->update(['platform_role' => 'owner']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'platform_role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['platform_role']);
                $table->dropColumn('platform_role');
            });
        }
    }
};

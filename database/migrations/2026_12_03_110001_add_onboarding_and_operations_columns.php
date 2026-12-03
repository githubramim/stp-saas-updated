<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Part 3: first-run onboarding state, consent tracking, and the audit records
 * needed by the operator console (demo requests and tenant deletions).
 *
 * Existing institutes are backfilled as "onboarding complete" so the launch of
 * the wizard never interrupts a tenant that was already using the product.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            if (! Schema::hasColumn('institutes', 'onboarding_completed_at')) {
                $table->timestamp('onboarding_completed_at')->nullable();
            }

            if (! Schema::hasColumn('institutes', 'onboarding_step')) {
                $table->string('onboarding_step', 50)->nullable();
            }

            if (! Schema::hasColumn('institutes', 'settings')) {
                $table->json('settings')->nullable();
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'terms_accepted_at')) {
                $table->timestamp('terms_accepted_at')->nullable();
            }

            if (! Schema::hasColumn('users', 'invited_at')) {
                $table->timestamp('invited_at')->nullable();
            }

            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable();
            }
        });

        if (! Schema::hasTable('demo_requests')) {
            Schema::create('demo_requests', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('institute_name');
                $table->string('email');
                $table->string('phone', 50)->nullable();
                $table->string('role', 100)->nullable();
                $table->text('message')->nullable();
                $table->string('status', 20)->default('new'); // new, contacted, closed
                $table->string('source', 50)->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamp('contacted_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('tenant_deletions')) {
            Schema::create('tenant_deletions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('institute_id');
                $table->string('institute_name');
                $table->string('institute_code', 50)->nullable();
                $table->string('institute_email')->nullable();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->json('summary')->nullable();
                $table->timestamp('deleted_at')->nullable();
                $table->timestamps();

                $table->index('institute_id');
            });
        }

        // Preserve existing customers: only tenants created after this release
        // should be walked through the first-run wizard.
        DB::table('institutes')
            ->whereNull('onboarding_completed_at')
            ->where('created_at', '<', now()->subMinute())
            ->update(['onboarding_completed_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_deletions');
        Schema::dropIfExists('demo_requests');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['terms_accepted_at', 'invited_at', 'last_login_at']);
        });

        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn(['onboarding_completed_at', 'onboarding_step', 'settings']);
        });
    }
};

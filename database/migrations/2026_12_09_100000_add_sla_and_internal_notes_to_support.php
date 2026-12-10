<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->timestamp('first_responded_at')->nullable()->after('last_reply_at');
            $table->index(['status', 'assigned_to']);
        });

        Schema::table('support_ticket_replies', function (Blueprint $table) {
            // Platform-only working notes. Tenant routes always exclude these.
            $table->boolean('is_internal')->default(false)->after('is_staff');
        });
    }

    public function down(): void
    {
        Schema::table('support_ticket_replies', function (Blueprint $table) {
            $table->dropColumn('is_internal');
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropIndex(['status', 'assigned_to']);
            $table->dropColumn('first_responded_at');
        });
    }
};

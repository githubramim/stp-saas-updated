<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            // Storage and SMS are metered resources on top of the head-count
            // limits that already existed. NULL means unlimited.
            $table->unsignedInteger('max_storage_mb')->nullable()->after('max_users');
            $table->unsignedInteger('sms_credits')->nullable()->after('max_storage_mb');
            $table->boolean('is_featured')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['max_storage_mb', 'sms_credits', 'is_featured']);
        });
    }
};

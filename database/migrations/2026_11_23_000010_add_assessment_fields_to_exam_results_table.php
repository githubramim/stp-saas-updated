<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_results', function (Blueprint $table) {
            $table->foreignId('exam_attempt_id')->nullable()->constrained('exam_attempts')->nullOnDelete()->after('student_id');
            $table->text('feedback')->nullable()->after('remarks');
            $table->timestamp('result_published_at')->nullable()->after('entered_at');
            $table->index(['exam_id', 'result_published_at']);
        });
    }

    public function down(): void
    {
        Schema::table('exam_results', function (Blueprint $table) {
            $table->dropIndex(['exam_id', 'result_published_at']);
            $table->dropForeign(['exam_attempt_id']);
            $table->dropColumn(['exam_attempt_id', 'feedback', 'result_published_at']);
        });
    }
};

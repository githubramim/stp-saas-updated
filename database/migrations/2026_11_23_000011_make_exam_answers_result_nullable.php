<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Attempt-based answers are created before a marksheet result exists, so
     * the legacy result link cannot remain mandatory.
     */
    public function up(): void
    {
        Schema::table('exam_answers', function (Blueprint $table) {
            $table->dropForeign(['exam_result_id']);
            $table->foreignId('exam_result_id')->nullable()->change();
            $table->foreign('exam_result_id')->references('id')->on('exam_results')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Answers that belong only to an attempt have no legacy marksheet row.
        DB::table('exam_answers')->whereNull('exam_result_id')->delete();

        Schema::table('exam_answers', function (Blueprint $table) {
            $table->dropForeign(['exam_result_id']);
            $table->foreignId('exam_result_id')->nullable(false)->change();
            $table->foreign('exam_result_id')->references('id')->on('exam_results')->cascadeOnDelete();
        });
    }
};

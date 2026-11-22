<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_questions', function (Blueprint $table) {
            $table->foreignId('question_bank_id')->nullable()->constrained('assessment_question_bank')->nullOnDelete()->after('exam_id');
            $table->string('topic')->nullable()->after('question_type');
            $table->string('difficulty', 16)->nullable()->after('topic');
            $table->json('correct_options')->nullable()->after('correct_option');
            $table->boolean('multiple_correct')->default(false)->after('correct_options');
            $table->string('reference_file_path')->nullable()->after('multiple_correct');
        });
    }

    public function down(): void
    {
        Schema::table('exam_questions', function (Blueprint $table) {
            $table->dropForeign(['question_bank_id']);
            $table->dropColumn([
                'question_bank_id', 'topic', 'difficulty', 'correct_options',
                'multiple_correct', 'reference_file_path',
            ]);
        });
    }
};

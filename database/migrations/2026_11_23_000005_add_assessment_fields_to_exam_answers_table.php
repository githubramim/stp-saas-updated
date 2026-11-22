<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_answers', function (Blueprint $table) {
            $table->foreignId('exam_attempt_id')->nullable()->constrained('exam_attempts')->cascadeOnDelete()->after('exam_result_id');
            $table->text('answer_text')->nullable()->after('given_answer');
            $table->json('selected_options')->nullable()->after('answer_text');
            $table->string('file_path')->nullable()->after('selected_options');
            $table->string('file_name')->nullable()->after('file_path');
            $table->string('file_mime')->nullable()->after('file_name');
            $table->unsignedBigInteger('file_size')->nullable()->after('file_mime');
            $table->boolean('marked_for_review')->default(false)->after('file_size');
            $table->unsignedInteger('question_order')->nullable()->after('marked_for_review');
            $table->json('options_order')->nullable()->after('question_order');
            $table->decimal('manual_marks', 8, 2)->nullable()->after('marks_awarded');
            $table->text('feedback')->nullable()->after('manual_marks');
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete()->after('feedback');
            $table->timestamp('graded_at')->nullable()->after('graded_by');
            $table->timestamp('submitted_at')->nullable()->after('graded_at');

            $table->unique(['exam_attempt_id', 'exam_question_id'], 'exam_answers_attempt_question_unique');
            $table->index(['exam_attempt_id', 'marked_for_review']);
        });
    }

    public function down(): void
    {
        Schema::table('exam_answers', function (Blueprint $table) {
            $table->dropUnique('exam_answers_attempt_question_unique');
            $table->dropIndex(['exam_attempt_id', 'marked_for_review']);
            $table->dropForeign(['exam_attempt_id']);
            $table->dropForeign(['graded_by']);
            $table->dropColumn([
                'exam_attempt_id', 'answer_text', 'selected_options', 'file_path', 'file_name',
                'file_mime', 'file_size', 'marked_for_review', 'question_order', 'options_order',
                'manual_marks', 'feedback', 'graded_by', 'graded_at', 'submitted_at',
            ]);
        });
    }
};

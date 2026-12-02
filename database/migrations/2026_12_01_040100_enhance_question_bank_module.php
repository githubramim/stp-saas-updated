<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_question_bank', function (Blueprint $table) {
            if (! Schema::hasColumn('assessment_question_bank', 'module_name')) {
                $table->string('module_name', 150)->nullable()->after('topic');
            }
            if (! Schema::hasColumn('assessment_question_bank', 'unit_name')) {
                $table->string('unit_name', 150)->nullable()->after('module_name');
            }
            if (! Schema::hasColumn('assessment_question_bank', 'competency')) {
                $table->string('competency', 255)->nullable()->after('unit_name');
            }
            if (! Schema::hasColumn('assessment_question_bank', 'learning_outcome')) {
                $table->string('learning_outcome', 255)->nullable()->after('competency');
            }
            if (! Schema::hasColumn('assessment_question_bank', 'tags')) {
                $table->json('tags')->nullable()->after('category');
            }
            if (! Schema::hasColumn('assessment_question_bank', 'explanation')) {
                $table->text('explanation')->nullable()->after('question');
            }
            if (! Schema::hasColumn('assessment_question_bank', 'correct_answer')) {
                $table->text('correct_answer')->nullable()->after('correct_options');
            }
            if (! Schema::hasColumn('assessment_question_bank', 'answer_meta')) {
                $table->json('answer_meta')->nullable()->after('correct_answer');
            }
            if (! Schema::hasColumn('assessment_question_bank', 'question_hash')) {
                $table->string('question_hash', 64)->nullable()->after('answer_meta');
            }
            if (! Schema::hasColumn('assessment_question_bank', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('assessment_question_bank', function (Blueprint $table) {
            // Indexes for 10k+ filtering/search; guard against duplicates by naming explicitly.
            $table->index(['institute_id', 'difficulty'], 'aqb_institute_difficulty_idx');
            $table->index(['institute_id', 'course_id'], 'aqb_institute_course_idx');
            $table->index(['institute_id', 'created_at'], 'aqb_institute_created_idx');
            $table->index(['institute_id', 'question_hash'], 'aqb_institute_hash_idx');
        });

        Schema::table('exam_questions', function (Blueprint $table) {
            if (! Schema::hasColumn('exam_questions', 'module_name')) {
                $table->string('module_name', 150)->nullable()->after('topic');
            }
            if (! Schema::hasColumn('exam_questions', 'unit_name')) {
                $table->string('unit_name', 150)->nullable()->after('module_name');
            }
            if (! Schema::hasColumn('exam_questions', 'competency')) {
                $table->string('competency', 255)->nullable()->after('unit_name');
            }
            if (! Schema::hasColumn('exam_questions', 'learning_outcome')) {
                $table->string('learning_outcome', 255)->nullable()->after('competency');
            }
            if (! Schema::hasColumn('exam_questions', 'category')) {
                $table->string('category', 100)->nullable()->after('learning_outcome');
            }
            if (! Schema::hasColumn('exam_questions', 'tags')) {
                $table->json('tags')->nullable()->after('category');
            }
            if (! Schema::hasColumn('exam_questions', 'explanation')) {
                $table->text('explanation')->nullable()->after('question');
            }
            if (! Schema::hasColumn('exam_questions', 'correct_answer')) {
                $table->text('correct_answer')->nullable()->after('correct_options');
            }
            if (! Schema::hasColumn('exam_questions', 'answer_meta')) {
                $table->json('answer_meta')->nullable()->after('correct_answer');
            }
            if (! Schema::hasColumn('exam_questions', 'source_question_hash')) {
                $table->string('source_question_hash', 64)->nullable()->after('question_bank_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('exam_questions', function (Blueprint $table) {
            foreach (['source_question_hash', 'answer_meta', 'correct_answer', 'explanation', 'category', 'tags', 'learning_outcome', 'competency', 'unit_name', 'module_name'] as $col) {
                if (Schema::hasColumn('exam_questions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('assessment_question_bank', function (Blueprint $table) {
            foreach (['aqb_institute_difficulty_idx', 'aqb_institute_course_idx', 'aqb_institute_created_idx', 'aqb_institute_hash_idx'] as $index) {
                try {
                    $table->dropIndex($index);
                } catch (\Throwable $e) {
                    // ignore missing index on rollback
                }
            }
        });

        Schema::table('assessment_question_bank', function (Blueprint $table) {
            if (Schema::hasColumn('assessment_question_bank', 'updated_by')) {
                $table->dropConstrainedForeignId('updated_by');
            }
            foreach (['question_hash', 'answer_meta', 'correct_answer', 'explanation', 'tags', 'learning_outcome', 'competency', 'unit_name', 'module_name'] as $col) {
                if (Schema::hasColumn('assessment_question_bank', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

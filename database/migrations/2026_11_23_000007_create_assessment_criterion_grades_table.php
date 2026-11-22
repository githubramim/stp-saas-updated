<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_criterion_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_answer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_criterion_id')->constrained('assessment_criteria')->cascadeOnDelete();
            $table->decimal('marks', 8, 2)->default(0);
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'assessment_criterion_id'], 'assessment_criterion_grades_unique');
            $table->index(['exam_attempt_id', 'exam_answer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_criterion_grades');
    }
};

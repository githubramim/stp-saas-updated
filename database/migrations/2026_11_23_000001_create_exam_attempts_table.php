<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('attempt_number')->default(1);
            $table->string('status', 24)->default('in_progress')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('last_saved_at')->nullable();
            $table->decimal('total_marks', 8, 2)->default(0);
            $table->decimal('auto_score', 8, 2)->default(0);
            $table->decimal('manual_score', 8, 2)->default(0);
            $table->decimal('obtained_marks', 8, 2)->default(0);
            $table->boolean('is_pass')->default(false);
            $table->text('feedback')->nullable();
            $table->json('question_ids')->nullable();
            $table->timestamps();

            $table->unique(['exam_id', 'student_id', 'attempt_number'], 'exam_attempts_exam_student_attempt_unique');
            $table->index(['institute_id', 'exam_id', 'status']);
            $table->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_answer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40)->default('graded');
            $table->decimal('marks', 8, 2)->default(0);
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['exam_attempt_id', 'created_at']);
            $table->index(['exam_answer_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_grades');
    }
};

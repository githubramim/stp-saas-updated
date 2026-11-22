<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_question_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('marks', 8, 2)->default(1);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->index(['exam_id', 'exam_question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_criteria');
    }
};

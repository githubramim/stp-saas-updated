<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->text('description')->nullable()->after('title_bn');
            $table->string('category', 100)->nullable()->after('description');
            $table->timestamp('starts_at')->nullable()->after('exam_date');
            $table->timestamp('ends_at')->nullable()->after('starts_at');
            $table->unsignedSmallInteger('attempt_limit')->default(1)->after('duration_minutes');
            $table->boolean('online_enabled')->default(false)->after('attempt_limit');
            $table->decimal('negative_marks', 8, 2)->default(0)->after('pass_marks');
            $table->boolean('shuffle_questions')->default(false)->after('online_enabled');
            $table->boolean('shuffle_options')->default(false)->after('shuffle_questions');
            $table->boolean('allow_resume')->default(true)->after('shuffle_options');
            $table->boolean('auto_submit')->default(true)->after('allow_resume');
            $table->string('result_release', 24)->default('after_publish')->after('status');
            $table->timestamp('result_published_at')->nullable()->after('published_at');
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn([
                'description', 'category', 'starts_at', 'ends_at', 'attempt_limit',
                'online_enabled', 'negative_marks', 'shuffle_questions', 'shuffle_options',
                'allow_resume', 'auto_submit', 'result_release', 'result_published_at',
            ]);
        });
    }
};

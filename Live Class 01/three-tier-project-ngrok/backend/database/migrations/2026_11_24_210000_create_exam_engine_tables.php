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
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('attempt_no')->default(1);
            $table->dateTime('started_at');
            $table->dateTime('expires_at');
            $table->dateTime('submitted_at')->nullable();
            $table->enum('status', ['active', 'submitted', 'expired', 'cancelled'])->default('active');
            $table->string('submission_reason', 50)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['exam_id', 'user_id', 'attempt_no']);
            $table->index(['user_id', 'status']);
            $table->index(['exam_id', 'status']);
        });

        Schema::create('attempt_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->nullable()->constrained('questions')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->enum('question_type', ['text', 'math', 'image'])->default('text');
            $table->text('question_text');
            $table->json('options_json');
            $table->char('correct_label', 1);
            $table->decimal('marks', 8, 2)->default(1);
            $table->string('difficulty', 20)->nullable();
            $table->text('explanation')->nullable();
            $table->boolean('is_bookmarked')->default(false);
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'sort_order']);
            $table->index(['exam_attempt_id', 'question_id']);
        });

        Schema::create('student_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('attempt_question_id')->constrained('attempt_questions')->cascadeOnDelete();
            $table->char('selected_label', 1)->nullable();
            $table->dateTime('answered_at')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->timestamps();

            $table->unique(['attempt_question_id']);
            $table->index(['exam_attempt_id', 'selected_label']);
        });

        Schema::create('exam_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->unique()->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('total_questions');
            $table->unsignedInteger('correct_answers')->default(0);
            $table->unsignedInteger('wrong_answers')->default(0);
            $table->unsignedInteger('unanswered')->default(0);
            $table->decimal('positive_marks', 8, 2)->default(0);
            $table->decimal('negative_marks', 8, 2)->default(0);
            $table->decimal('final_score', 8, 2)->default(0);
            $table->decimal('percentage', 8, 2)->default(0);
            $table->enum('result_status', ['pass', 'fail'])->default('fail');
            $table->string('submission_reason', 50)->nullable();
            $table->dateTime('finalized_at');
            $table->timestamps();
        });

        Schema::create('result_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_result_id')->constrained('exam_results')->cascadeOnDelete();
            $table->foreignId('attempt_question_id')->constrained('attempt_questions')->cascadeOnDelete();
            $table->char('selected_label', 1)->nullable();
            $table->char('correct_label', 1);
            $table->boolean('is_correct')->default(false);
            $table->boolean('is_unanswered')->default(false);
            $table->decimal('marks_awarded', 8, 2)->default(0);
            $table->text('question_text');
            $table->json('options_json');
            $table->text('explanation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('result_details');
        Schema::dropIfExists('exam_results');
        Schema::dropIfExists('student_answers');
        Schema::dropIfExists('attempt_questions');
        Schema::dropIfExists('exam_attempts');
    }
};

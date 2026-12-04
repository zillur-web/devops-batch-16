<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->foreignId('source_exam_attempt_id')->nullable()->constrained('exam_attempts')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'question_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('wrong_answer_practices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('question_id')->nullable()->constrained('questions')->nullOnDelete();
            $table->foreignId('source_exam_result_id')->nullable()->constrained('exam_results')->nullOnDelete();
            $table->foreignId('source_result_detail_id')->nullable()->constrained('result_details')->nullOnDelete();
            $table->foreignId('source_exam_attempt_id')->nullable()->constrained('exam_attempts')->nullOnDelete();
            $table->string('source_type', 32)->default('wrong'); // wrong|unanswered|bookmark
            $table->text('question_text');
            $table->json('options_json');
            $table->char('correct_label', 1);
            $table->text('explanation')->nullable();
            $table->char('selected_label', 1)->nullable();
            $table->boolean('is_correct')->default(false);
            $table->dateTime('practiced_at');
            $table->timestamps();

            $table->index(['user_id', 'practiced_at']);
            $table->index(['user_id', 'is_correct']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wrong_answer_practices');
        Schema::dropIfExists('bookmarks');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_category_id')->nullable()->constrained('exam_categories')->nullOnDelete();
            $table->foreignId('syllabus_id')->nullable()->constrained('syllabuses')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 200);
            $table->string('slug', 220)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('total_questions')->default(0);
            $table->decimal('total_marks', 8, 2)->default(0);
            $table->decimal('pass_marks', 8, 2)->default(0);
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('max_attempts')->default(1);
            $table->boolean('is_free')->default(true);
            $table->enum('question_mode', ['fixed', 'random'])->default('fixed');
            $table->enum('status', ['draft', 'scheduled', 'published', 'closed', 'archived'])->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'starts_at', 'ends_at']);
            $table->index(['exam_category_id', 'status']);
        });

        Schema::create('exam_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->unique()->constrained('exams')->cascadeOnDelete();

            // Scoring
            $table->boolean('negative_marking')->default(false);
            $table->decimal('negative_marks', 8, 2)->default(0);
            $table->decimal('marks_per_correct', 8, 2)->default(1);
            $table->decimal('unanswered_marks', 8, 2)->default(0);
            $table->decimal('pass_marks', 8, 2)->nullable();
            $table->decimal('maximum_score', 8, 2)->nullable();

            // Question / navigation
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_options')->default(true);
            $table->boolean('allow_previous_navigation')->default(true);
            $table->boolean('allow_question_review')->default(true);
            $table->boolean('allow_answer_modification')->default(true);
            $table->boolean('allow_bookmarking')->default(true);
            $table->boolean('auto_save_answers')->default(true);

            // Time
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->boolean('server_controlled_countdown')->default(true);
            $table->boolean('auto_submit_on_expiry')->default(true);
            $table->unsignedInteger('submission_grace_seconds')->default(5);

            // Attempts
            $table->unsignedInteger('max_attempts')->nullable();
            $table->boolean('reattempt_allowed')->default(true);
            $table->boolean('restrict_before_start')->default(true);
            $table->boolean('restrict_after_end')->default(true);

            // Submission
            $table->boolean('allow_manual_submit')->default(true);
            $table->boolean('allow_auto_submit')->default(true);
            $table->boolean('auto_submit_on_violation')->default(false);

            // Proctoring policy (configured here; engine in Phase 6)
            $table->enum('violation_policy', [
                'log_only',
                'warning',
                'warning_after_first',
                'auto_submit_immediately',
                'auto_submit_after_max',
            ])->default('warning');
            $table->unsignedInteger('max_violations')->default(3);
            $table->unsignedInteger('focus_loss_grace_seconds')->default(3);
            $table->boolean('require_camera')->default(false);
            $table->boolean('require_microphone')->default(false);
            $table->boolean('require_fullscreen')->default(false);

            $table->timestamps();
        });

        Schema::create('exam_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['exam_id', 'subject_id']);
        });

        Schema::create('exam_chapter', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('chapter_id')->constrained('chapters')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['exam_id', 'chapter_id']);
        });

        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->decimal('marks', 8, 2)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['exam_id', 'question_id']);
        });

        Schema::create('exam_question_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            $table->enum('difficulty', ['easy', 'medium', 'hard'])->nullable();
            $table->unsignedInteger('question_count')->default(0);
            $table->decimal('marks_per_question', 8, 2)->nullable();
            $table->timestamps();

            $table->index(['exam_id', 'subject_id', 'chapter_id', 'topic_id', 'difficulty'], 'eqr_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_question_rules');
        Schema::dropIfExists('exam_questions');
        Schema::dropIfExists('exam_chapter');
        Schema::dropIfExists('exam_subject');
        Schema::dropIfExists('exam_rules');
        Schema::dropIfExists('exams');
    }
};

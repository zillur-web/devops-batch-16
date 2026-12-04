<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['text', 'math', 'image'])->default('text');
            $table->text('question_text');
            $table->text('explanation')->nullable();
            $table->enum('difficulty', ['easy', 'medium', 'hard'])->default('medium');
            $table->decimal('default_marks', 8, 2)->default(1);
            $table->string('content_hash', 64)->nullable()->index();
            $table->enum('status', ['active', 'inactive', 'draft'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_id', 'difficulty', 'status']);
            $table->index(['type', 'status']);
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->char('label', 1);
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['question_id', 'label']);
            $table->index(['question_id', 'is_correct']);
        });

        Schema::create('question_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->string('path');
            $table->string('alt', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('question_syllabus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->foreignId('syllabus_id')->nullable()->constrained('syllabuses')->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            $table->timestamps();

            $table->index(
                ['syllabus_id', 'subject_id', 'chapter_id', 'topic_id'],
                'qs_map_lookup_idx'
            );
            $table->unique(
                ['question_id', 'syllabus_id', 'subject_id', 'chapter_id', 'topic_id'],
                'qs_map_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_syllabus');
        Schema::dropIfExists('question_images');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proctoring_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->unique()->constrained('exam_attempts')->cascadeOnDelete();
            $table->enum('camera_status', [
                'pending', 'granted', 'denied', 'unavailable', 'interrupted', 'not_required',
            ])->default('pending');
            $table->enum('microphone_status', [
                'pending', 'granted', 'denied', 'unavailable', 'interrupted', 'not_required',
            ])->default('pending');
            $table->boolean('fullscreen_active')->default(false);
            $table->boolean('preflight_passed')->default(false);
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('proctoring_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('proctoring_session_id')->nullable()->constrained('proctoring_sessions')->nullOnDelete();
            $table->string('event_type', 64);
            $table->json('details')->nullable();
            $table->boolean('is_violation')->default(false);
            $table->enum('action_taken', [
                'none', 'logged', 'warned', 'counted', 'auto_submitted',
            ])->default('logged');
            $table->dateTime('client_occurred_at')->nullable();
            $table->timestamps();

            $table->index(['exam_attempt_id', 'event_type']);
            $table->index(['exam_attempt_id', 'is_violation']);
        });

        Schema::create('exam_violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('proctoring_event_id')->nullable()->constrained('proctoring_events')->nullOnDelete();
            $table->string('violation_type', 64);
            $table->enum('severity', ['info', 'warning', 'critical'])->default('warning');
            $table->unsignedInteger('count_index')->default(1);
            $table->enum('action_taken', [
                'logged', 'warned', 'counted', 'auto_submitted',
            ])->default('warned');
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['exam_attempt_id', 'count_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_violations');
        Schema::dropIfExists('proctoring_events');
        Schema::dropIfExists('proctoring_sessions');
    }
};

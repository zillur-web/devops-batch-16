<?php

namespace Tests\Feature\Api;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamCategory;
use App\Models\ExamViolation;
use App\Models\ProctoringEvent;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProctoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * @return array{student: User, exam: Exam, attemptId: int}
     */
    private function startAttempt(array $ruleOverrides = []): array
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('student');

        $category = ExamCategory::query()->create([
            'name' => 'Medical',
            'slug' => 'medical-proc',
            'status' => 'active',
        ]);
        $subject = Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Biology',
            'code' => 'BIO-P',
            'status' => 'active',
        ]);

        $q1 = Question::query()->create([
            'subject_id' => $subject->id,
            'type' => 'text',
            'question_text' => 'Cell wall is in?',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'content_hash' => hash('sha256', 'proc-q1'),
            'status' => 'active',
        ]);
        $q1->options()->createMany([
            ['label' => 'A', 'option_text' => 'Plants', 'is_correct' => true, 'sort_order' => 0],
            ['label' => 'B', 'option_text' => 'Animals', 'is_correct' => false, 'sort_order' => 1],
        ]);

        $exam = Exam::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Proctoring Test Exam',
            'slug' => 'proctoring-test-exam',
            'duration_minutes' => 30,
            'total_questions' => 1,
            'total_marks' => 1,
            'pass_marks' => 1,
            'max_attempts' => 3,
            'is_free' => true,
            'question_mode' => 'fixed',
            'status' => 'published',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(3),
        ]);

        $exam->rules()->create(array_merge([
            'marks_per_correct' => 1,
            'duration_minutes' => 30,
            'max_attempts' => 3,
            'pass_marks' => 1,
            'require_fullscreen' => true,
            'require_camera' => false,
            'require_microphone' => false,
            'violation_policy' => 'auto_submit_after_max',
            'max_violations' => 2,
            'focus_loss_grace_seconds' => 2,
            'auto_submit_on_violation' => false,
        ], $ruleOverrides));

        $exam->fixedQuestions()->attach([$q1->id => ['marks' => 1, 'sort_order' => 0]]);

        Sanctum::actingAs($student);
        $attemptId = $this->postJson('/api/v1/exams/'.$exam->id.'/start')->json('data.id');

        return compact('student', 'exam', 'attemptId');
    }

    public function test_start_creates_proctoring_session(): void
    {
        ['attemptId' => $attemptId] = $this->startAttempt();

        $this->assertDatabaseHas('proctoring_sessions', [
            'exam_attempt_id' => $attemptId,
            'camera_status' => 'not_required',
        ]);

        $this->getJson('/api/v1/attempts/'.$attemptId)
            ->assertOk()
            ->assertJsonPath('data.proctoring.require_fullscreen', true)
            ->assertJsonPath('data.proctoring.violation_count', 0);
    }

    public function test_tab_switch_counts_and_auto_submits_after_max(): void
    {
        ['attemptId' => $attemptId] = $this->startAttempt();

        $this->postJson('/api/v1/attempts/'.$attemptId.'/violations', [
            'event_type' => 'tab_switch',
        ])->assertOk()
            ->assertJsonPath('data.auto_submitted', false)
            ->assertJsonPath('data.violation_count', 1)
            ->assertJsonPath('data.action_taken', 'counted');

        $second = $this->postJson('/api/v1/attempts/'.$attemptId.'/violations', [
            'event_type' => 'tab_switch',
        ]);

        $second->assertOk()
            ->assertJsonPath('data.auto_submitted', true)
            ->assertJsonPath('data.action_taken', 'auto_submitted');

        $this->assertSame('submitted', ExamAttempt::query()->find($attemptId)?->status);
        $this->assertSame('auto_violation', ExamAttempt::query()->find($attemptId)?->submission_reason);
        $this->assertSame(2, ExamViolation::query()->where('exam_attempt_id', $attemptId)->count());
    }

    public function test_focus_loss_respects_grace_period(): void
    {
        ['attemptId' => $attemptId] = $this->startAttempt(['focus_loss_grace_seconds' => 5]);

        $this->postJson('/api/v1/attempts/'.$attemptId.'/violations', [
            'event_type' => 'focus_loss',
            'duration_seconds' => 2,
        ])->assertOk()
            ->assertJsonPath('data.is_violation', false)
            ->assertJsonPath('data.violation_count', 0);

        $this->postJson('/api/v1/attempts/'.$attemptId.'/violations', [
            'event_type' => 'focus_loss',
            'duration_seconds' => 6,
        ])->assertOk()
            ->assertJsonPath('data.is_violation', true)
            ->assertJsonPath('data.violation_count', 1);
    }

    public function test_fullscreen_exit_ignored_when_not_required(): void
    {
        ['attemptId' => $attemptId] = $this->startAttempt(['require_fullscreen' => false]);

        $this->postJson('/api/v1/attempts/'.$attemptId.'/violations', [
            'event_type' => 'fullscreen_exit',
        ])->assertOk()
            ->assertJsonPath('data.violation_count', 0);

        $this->assertSame(1, ProctoringEvent::query()->where('exam_attempt_id', $attemptId)->count());
    }

    public function test_session_media_status_update(): void
    {
        ['attemptId' => $attemptId] = $this->startAttempt(['require_camera' => true]);

        $this->postJson('/api/v1/attempts/'.$attemptId.'/proctoring', [
            'camera_status' => 'granted',
            'preflight_passed' => true,
            'fullscreen_active' => true,
        ])->assertOk()
            ->assertJsonPath('data.session.camera_status', 'granted')
            ->assertJsonPath('data.session.preflight_passed', true);
    }

    public function test_cannot_report_violation_for_another_user(): void
    {
        ['attemptId' => $attemptId] = $this->startAttempt();

        $other = User::factory()->create(['status' => 'active']);
        $other->assignRole('student');
        Sanctum::actingAs($other);

        $this->postJson('/api/v1/attempts/'.$attemptId.'/violations', [
            'event_type' => 'tab_switch',
        ])->assertForbidden();
    }
}

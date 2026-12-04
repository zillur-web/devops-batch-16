<?php

namespace Tests\Feature\Api;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamCategory;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExamEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * @return array{student: User, exam: Exam, q1: Question, q2: Question}
     */
    private function prepareExam(): array
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('student');

        $category = ExamCategory::query()->create([
            'name' => 'Medical',
            'slug' => 'medical',
            'status' => 'active',
        ]);
        $subject = Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Biology',
            'code' => 'BIO',
            'status' => 'active',
        ]);

        $q1 = Question::query()->create([
            'subject_id' => $subject->id,
            'type' => 'text',
            'question_text' => 'Powerhouse of the cell?',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'content_hash' => hash('sha256', 'q1-engine'),
            'status' => 'active',
            'explanation' => 'Mitochondria.',
        ]);
        $q1->options()->createMany([
            ['label' => 'A', 'option_text' => 'Nucleus', 'is_correct' => false, 'sort_order' => 0],
            ['label' => 'B', 'option_text' => 'Mitochondria', 'is_correct' => true, 'sort_order' => 1],
        ]);

        $q2 = Question::query()->create([
            'subject_id' => $subject->id,
            'type' => 'text',
            'question_text' => 'DNA is in?',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'content_hash' => hash('sha256', 'q2-engine'),
            'status' => 'active',
        ]);
        $q2->options()->createMany([
            ['label' => 'A', 'option_text' => 'Nucleus', 'is_correct' => true, 'sort_order' => 0],
            ['label' => 'B', 'option_text' => 'Cytoplasm', 'is_correct' => false, 'sort_order' => 1],
        ]);

        $exam = Exam::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Engine Test Exam',
            'slug' => 'engine-test-exam',
            'duration_minutes' => 30,
            'total_questions' => 2,
            'total_marks' => 2,
            'pass_marks' => 1,
            'max_attempts' => 2,
            'is_free' => true,
            'question_mode' => 'fixed',
            'status' => 'published',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(3),
        ]);
        $exam->rules()->create([
            'marks_per_correct' => 1,
            'negative_marking' => true,
            'negative_marks' => 0.25,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'max_attempts' => 2,
            'duration_minutes' => 30,
            'pass_marks' => 1,
            'maximum_score' => 2,
        ]);
        $exam->fixedQuestions()->attach([
            $q1->id => ['marks' => 1, 'sort_order' => 0],
            $q2->id => ['marks' => 1, 'sort_order' => 1],
        ]);

        return compact('student', 'exam', 'q1', 'q2');
    }

    public function test_student_can_start_save_answers_and_submit(): void
    {
        ['student' => $student, 'exam' => $exam] = $this->prepareExam();
        Sanctum::actingAs($student);

        $start = $this->postJson('/api/v1/exams/'.$exam->id.'/start');
        $start->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonCount(2, 'data.questions');

        // Correct answers must not leak during active attempt.
        $this->assertArrayNotHasKey('correct_label', $start->json('data.questions.0'));

        $attemptId = $start->json('data.id');
        $q1Id = $start->json('data.questions.0.id');
        $q2Id = $start->json('data.questions.1.id');

        $this->postJson('/api/v1/attempts/'.$attemptId.'/answers', [
            'attempt_question_id' => $q1Id,
            'selected_label' => 'B',
        ])->assertOk()->assertJsonPath('data.selected_label', 'B');

        $this->postJson('/api/v1/attempts/'.$attemptId.'/answers', [
            'attempt_question_id' => $q2Id,
            'selected_label' => 'B',
        ])->assertOk();

        $submit = $this->postJson('/api/v1/attempts/'.$attemptId.'/submit', [
            'reason' => 'manual',
        ]);

        $submit->assertOk()
            ->assertJsonPath('data.result.correct_answers', 1)
            ->assertJsonPath('data.result.wrong_answers', 1)
            ->assertJsonPath('data.result.final_score', 0.75);

        $this->getJson('/api/v1/attempts/'.$attemptId.'/result')
            ->assertOk()
            ->assertJsonPath('data.result_status', 'fail');
    }

    public function test_cannot_save_answer_for_another_users_attempt(): void
    {
        ['student' => $student, 'exam' => $exam] = $this->prepareExam();
        Sanctum::actingAs($student);
        $attemptId = $this->postJson('/api/v1/exams/'.$exam->id.'/start')->json('data.id');
        $questionId = $this->getJson('/api/v1/attempts/'.$attemptId)->json('data.questions.0.id');

        $other = User::factory()->create(['status' => 'active']);
        $other->assignRole('student');
        Sanctum::actingAs($other);

        $this->postJson('/api/v1/attempts/'.$attemptId.'/answers', [
            'attempt_question_id' => $questionId,
            'selected_label' => 'A',
        ])->assertForbidden();
    }

    public function test_duplicate_submit_returns_existing_result(): void
    {
        ['student' => $student, 'exam' => $exam] = $this->prepareExam();
        Sanctum::actingAs($student);
        $attemptId = $this->postJson('/api/v1/exams/'.$exam->id.'/start')->json('data.id');

        $this->postJson('/api/v1/attempts/'.$attemptId.'/submit')->assertOk();
        $this->postJson('/api/v1/attempts/'.$attemptId.'/submit')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(1, ExamAttempt::query()->where('id', $attemptId)->whereNotNull('submitted_at')->count());
        $this->assertDatabaseCount('exam_results', 1);
    }

    public function test_paid_exam_blocked_without_package(): void
    {
        ['student' => $student, 'exam' => $exam] = $this->prepareExam();
        $exam->update(['is_free' => false]);
        Sanctum::actingAs($student);

        $this->postJson('/api/v1/exams/'.$exam->id.'/start')->assertStatus(422);
    }
}

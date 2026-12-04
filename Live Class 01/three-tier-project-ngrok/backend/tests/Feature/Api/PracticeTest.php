<?php

namespace Tests\Feature\Api;

use App\Models\Bookmark;
use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Models\WrongAnswerPractice;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PracticeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * @return array{student: User, exam: Exam, attemptId: int, resultId: int, wrongDetailId: int, questionId: int}
     */
    private function submitWrongExam(): array
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('student');

        $category = ExamCategory::query()->create([
            'name' => 'Medical',
            'slug' => 'medical-practice',
            'status' => 'active',
        ]);
        $subject = Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Biology',
            'code' => 'BIO-PR',
            'status' => 'active',
        ]);

        $q1 = Question::query()->create([
            'subject_id' => $subject->id,
            'type' => 'text',
            'question_text' => 'Powerhouse of the cell?',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'content_hash' => hash('sha256', 'practice-q1'),
            'status' => 'active',
            'explanation' => 'Mitochondria produce ATP.',
        ]);
        $q1->options()->createMany([
            ['label' => 'A', 'option_text' => 'Nucleus', 'is_correct' => false, 'sort_order' => 0],
            ['label' => 'B', 'option_text' => 'Mitochondria', 'is_correct' => true, 'sort_order' => 1],
        ]);

        $exam = Exam::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Practice Source Exam',
            'slug' => 'practice-source-exam',
            'duration_minutes' => 30,
            'total_questions' => 1,
            'total_marks' => 1,
            'pass_marks' => 1,
            'max_attempts' => 3,
            'is_free' => true,
            'question_mode' => 'fixed',
            'status' => 'published',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(2),
        ]);
        $exam->rules()->create([
            'marks_per_correct' => 1,
            'duration_minutes' => 30,
            'max_attempts' => 3,
            'pass_marks' => 1,
            'shuffle_questions' => false,
            'shuffle_options' => false,
        ]);
        $exam->fixedQuestions()->attach([$q1->id => ['marks' => 1, 'sort_order' => 0]]);

        Sanctum::actingAs($student);
        $start = $this->postJson('/api/v1/exams/'.$exam->id.'/start')->assertCreated();
        $attemptId = $start->json('data.id');
        $aqId = $start->json('data.questions.0.id');

        $this->postJson('/api/v1/attempts/'.$attemptId.'/answers', [
            'attempt_question_id' => $aqId,
            'selected_label' => 'A',
            'bookmark' => true,
        ])->assertOk();

        $submit = $this->postJson('/api/v1/attempts/'.$attemptId.'/submit')->assertOk();
        $resultId = $submit->json('data.result.id');
        $wrongDetailId = $submit->json('data.result.details.0.id');

        return [
            'student' => $student,
            'exam' => $exam,
            'attemptId' => $attemptId,
            'resultId' => $resultId,
            'wrongDetailId' => $wrongDetailId,
            'questionId' => $q1->id,
        ];
    }

    public function test_results_history_and_detail(): void
    {
        ['resultId' => $resultId] = $this->submitWrongExam();

        $this->getJson('/api/v1/results')
            ->assertOk()
            ->assertJsonPath('data.0.id', $resultId)
            ->assertJsonPath('data.0.result_status', 'fail');

        $this->getJson('/api/v1/results/'.$resultId)
            ->assertOk()
            ->assertJsonPath('data.wrong_answers', 1)
            ->assertJsonPath('data.details.0.correct_label', 'B');
    }

    public function test_wrong_answer_pool_and_practice_attempt(): void
    {
        ['wrongDetailId' => $detailId] = $this->submitWrongExam();

        $this->getJson('/api/v1/practice/wrong-answers?filter=wrong')
            ->assertOk()
            ->assertJsonPath('data.0.result_detail_id', $detailId);

        $practice = $this->postJson('/api/v1/practice/attempts', [
            'result_detail_id' => $detailId,
            'selected_label' => 'B',
        ])->assertCreated();

        $practice->assertJsonPath('data.is_correct', true)
            ->assertJsonPath('data.correct_label', 'B');

        $this->assertSame(1, WrongAnswerPractice::query()->count());

        $this->getJson('/api/v1/practice/history')
            ->assertOk()
            ->assertJsonPath('data.0.is_correct', true);
    }

    public function test_practice_does_not_mutate_exam_result(): void
    {
        ['resultId' => $resultId, 'wrongDetailId' => $detailId] = $this->submitWrongExam();

        $before = $this->getJson('/api/v1/results/'.$resultId)->json('data');

        $this->postJson('/api/v1/practice/attempts', [
            'result_detail_id' => $detailId,
            'selected_label' => 'B',
        ])->assertCreated();

        $after = $this->getJson('/api/v1/results/'.$resultId)->json('data');

        $this->assertSame($before['final_score'], $after['final_score']);
        $this->assertSame($before['wrong_answers'], $after['wrong_answers']);
        $this->assertSame($before['details'][0]['selected_label'], $after['details'][0]['selected_label']);
    }

    public function test_bookmark_from_exam_and_crud(): void
    {
        ['questionId' => $questionId] = $this->submitWrongExam();

        $this->assertDatabaseHas('bookmarks', ['question_id' => $questionId]);

        $this->getJson('/api/v1/bookmarks')
            ->assertOk()
            ->assertJsonPath('data.0.question_id', $questionId);

        $bookmarkId = Bookmark::query()->where('question_id', $questionId)->value('id');

        $this->postJson('/api/v1/practice/attempts', [
            'question_id' => $questionId,
            'selected_label' => 'B',
            'source_type' => 'bookmark',
        ])->assertCreated()->assertJsonPath('data.is_correct', true);

        $this->deleteJson('/api/v1/bookmarks/'.$bookmarkId)->assertOk();
        $this->assertDatabaseMissing('bookmarks', ['id' => $bookmarkId]);
    }

    public function test_cannot_access_another_users_result(): void
    {
        ['resultId' => $resultId] = $this->submitWrongExam();

        $other = User::factory()->create(['status' => 'active']);
        $other->assignRole('student');
        Sanctum::actingAs($other);

        $this->getJson('/api/v1/results/'.$resultId)->assertForbidden();
    }
}

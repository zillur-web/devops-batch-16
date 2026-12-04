<?php

namespace Tests\Feature\Api;

use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\ExamResult;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_student_dashboard_and_leaderboard(): void
    {
        $student = User::factory()->create(['status' => 'active', 'name' => 'Portal Student']);
        $student->assignRole('student');

        $category = ExamCategory::query()->create([
            'name' => 'Medical',
            'slug' => 'medical-portal',
            'status' => 'active',
        ]);
        $subject = Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Biology',
            'code' => 'BIO-PORT',
            'status' => 'active',
        ]);
        $q = Question::query()->create([
            'subject_id' => $subject->id,
            'type' => 'text',
            'question_text' => 'Sample?',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'content_hash' => hash('sha256', 'portal-q'),
            'status' => 'active',
        ]);
        $q->options()->createMany([
            ['label' => 'A', 'option_text' => 'Yes', 'is_correct' => true, 'sort_order' => 0],
            ['label' => 'B', 'option_text' => 'No', 'is_correct' => false, 'sort_order' => 1],
        ]);

        $exam = Exam::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Portal Exam',
            'slug' => 'portal-exam',
            'duration_minutes' => 20,
            'total_questions' => 1,
            'total_marks' => 1,
            'pass_marks' => 1,
            'max_attempts' => 2,
            'is_free' => true,
            'question_mode' => 'fixed',
            'status' => 'published',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(2),
        ]);
        $exam->rules()->create([
            'marks_per_correct' => 1,
            'duration_minutes' => 20,
            'max_attempts' => 2,
            'pass_marks' => 1,
            'shuffle_questions' => false,
            'shuffle_options' => false,
        ]);
        $exam->fixedQuestions()->attach([$q->id => ['marks' => 1, 'sort_order' => 0]]);

        Sanctum::actingAs($student);
        $attemptId = $this->postJson('/api/v1/exams/'.$exam->id.'/start')->json('data.id');
        $aqId = $this->getJson('/api/v1/attempts/'.$attemptId)->json('data.questions.0.id');
        $this->postJson('/api/v1/attempts/'.$attemptId.'/answers', [
            'attempt_question_id' => $aqId,
            'selected_label' => 'A',
        ]);
        $this->postJson('/api/v1/attempts/'.$attemptId.'/submit')->assertOk();

        $this->getJson('/api/v1/me/dashboard')
            ->assertOk()
            ->assertJsonPath('data.summary.results', 1)
            ->assertJsonPath('data.summary.pass_count', 1);

        $this->getJson('/api/v1/leaderboard')
            ->assertOk()
            ->assertJsonPath('data.entries.0.name', 'Portal Student');

        $this->assertSame(1, ExamResult::query()->count());
    }
}

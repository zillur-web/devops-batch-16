<?php

namespace Tests\Feature\Admin;

use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function adminUser(): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('admin');

        return $user;
    }

    private function seedQuestionBank(): array
    {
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
            'question_text' => 'Q1 stem',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'content_hash' => hash('sha256', 'q1'),
            'status' => 'active',
        ]);
        $q1->options()->createMany([
            ['label' => 'A', 'option_text' => 'A1', 'is_correct' => true, 'sort_order' => 0],
            ['label' => 'B', 'option_text' => 'B1', 'is_correct' => false, 'sort_order' => 1],
        ]);

        $q2 = Question::query()->create([
            'subject_id' => $subject->id,
            'type' => 'text',
            'question_text' => 'Q2 stem',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'content_hash' => hash('sha256', 'q2'),
            'status' => 'active',
        ]);
        $q2->options()->createMany([
            ['label' => 'A', 'option_text' => 'A2', 'is_correct' => true, 'sort_order' => 0],
            ['label' => 'B', 'option_text' => 'B2', 'is_correct' => false, 'sort_order' => 1],
        ]);

        return compact('category', 'subject', 'q1', 'q2');
    }

    public function test_admin_can_create_fixed_exam_with_rules(): void
    {
        $admin = $this->adminUser();
        $bank = $this->seedQuestionBank();

        $response = $this->actingAs($admin)->postJson('/admin/exams', [
            'exam_category_id' => $bank['category']->id,
            'name' => 'Fixed Biology Test',
            'duration_minutes' => 45,
            'pass_marks' => 1,
            'max_attempts' => 2,
            'is_free' => true,
            'question_mode' => 'fixed',
            'status' => 'published',
            'subject_ids' => [$bank['subject']->id],
            'question_ids' => [$bank['q1']->id, $bank['q2']->id],
            'rules' => [
                'negative_marking' => true,
                'negative_marks' => 0.25,
                'marks_per_correct' => 1,
                'shuffle_questions' => true,
                'violation_policy' => 'warning',
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_questions', 2)
            ->assertJsonPath('data.rules.negative_marking', true);

        $exam = Exam::query()->where('name', 'Fixed Biology Test')->firstOrFail();
        $this->assertSame(2, $exam->fixedQuestions()->count());
        $this->assertNotNull($exam->rules);
    }

    public function test_published_random_exam_validates_pool_availability(): void
    {
        $admin = $this->adminUser();
        $bank = $this->seedQuestionBank();

        $this->actingAs($admin)->postJson('/admin/exams', [
            'exam_category_id' => $bank['category']->id,
            'name' => 'Random Overask',
            'duration_minutes' => 20,
            'pass_marks' => 1,
            'max_attempts' => 1,
            'is_free' => true,
            'question_mode' => 'random',
            'status' => 'published',
            'subject_ids' => [$bank['subject']->id],
            'question_rules' => [
                [
                    'subject_id' => $bank['subject']->id,
                    'difficulty' => 'easy',
                    'question_count' => 50,
                ],
            ],
        ])->assertStatus(422);
    }

    public function test_student_cannot_access_exam_admin(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('student');

        $this->actingAs($student)->get('/admin/exams')->assertForbidden();
    }
}

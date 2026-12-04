<?php

namespace Tests\Feature\Admin;

use App\Models\ExamCategory;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionAdminTest extends TestCase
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

    public function test_admin_can_create_question_with_options_and_mapping(): void
    {
        $admin = $this->adminUser();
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

        $response = $this->actingAs($admin)->postJson('/admin/questions', [
            'subject_id' => $subject->id,
            'type' => 'text',
            'question_text' => 'Which organelle produces ATP?',
            'explanation' => 'Mitochondria.',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'status' => 'active',
            'options' => [
                ['label' => 'A', 'option_text' => 'Nucleus', 'is_correct' => false],
                ['label' => 'B', 'option_text' => 'Mitochondria', 'is_correct' => true],
                ['label' => 'C', 'option_text' => 'Ribosome', 'is_correct' => false],
                ['label' => 'D', 'option_text' => 'Golgi', 'is_correct' => false],
            ],
            'mappings' => [
                ['subject_id' => $subject->id],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.options.1.is_correct', true);

        $this->assertDatabaseHas('questions', [
            'question_text' => 'Which organelle produces ATP?',
            'type' => 'text',
        ]);
        $this->assertDatabaseCount('question_options', 4);
        $this->assertDatabaseCount('question_syllabus', 1);
    }

    public function test_duplicate_question_is_rejected(): void
    {
        $admin = $this->adminUser();

        $payload = [
            'type' => 'text',
            'question_text' => 'Duplicate stem question?',
            'difficulty' => 'medium',
            'default_marks' => 1,
            'status' => 'active',
            'options' => [
                ['label' => 'A', 'option_text' => 'Yes', 'is_correct' => true],
                ['label' => 'B', 'option_text' => 'No', 'is_correct' => false],
            ],
        ];

        $this->actingAs($admin)->postJson('/admin/questions', $payload)->assertCreated();
        $this->actingAs($admin)->postJson('/admin/questions', $payload)->assertStatus(422);
    }

    public function test_question_requires_exactly_one_correct_option(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)->postJson('/admin/questions', [
            'type' => 'text',
            'question_text' => 'Bad options question',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'status' => 'active',
            'options' => [
                ['label' => 'A', 'option_text' => 'One', 'is_correct' => true],
                ['label' => 'B', 'option_text' => 'Two', 'is_correct' => true],
            ],
        ])->assertStatus(422);
    }

    public function test_student_cannot_manage_questions(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('student');

        $this->actingAs($student)
            ->get('/admin/questions')
            ->assertForbidden();
    }

    public function test_math_question_stores_katex_delimiters(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)->postJson('/admin/questions', [
            'type' => 'math',
            'question_text' => 'Solve $$\\frac{1}{2}+\\frac{1}{3}$$',
            'difficulty' => 'medium',
            'default_marks' => 1,
            'status' => 'active',
            'options' => [
                ['label' => 'A', 'option_text' => '$$\\frac{5}{6}$$', 'is_correct' => true],
                ['label' => 'B', 'option_text' => '1', 'is_correct' => false],
            ],
        ])->assertCreated();

        $this->assertTrue(
            Question::query()->where('type', 'math')->where('question_text', 'like', '%frac%')->exists()
        );
    }
}

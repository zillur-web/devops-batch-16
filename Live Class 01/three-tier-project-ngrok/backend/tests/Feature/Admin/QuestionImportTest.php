<?php

namespace Tests\Feature\Admin;

use App\Models\Question;
use App\Models\Subject;
use App\Models\ExamCategory;
use App\Models\User;
use App\Services\Question\QuestionImportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class QuestionImportTest extends TestCase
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

    public function test_import_preview_and_confirm_inserts_valid_rows(): void
    {
        $admin = $this->adminUser();
        $category = ExamCategory::query()->create([
            'name' => 'Medical',
            'slug' => 'medical',
            'status' => 'active',
        ]);
        Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Biology',
            'code' => 'BIO',
            'status' => 'active',
        ]);

        $csv = implode("\n", [
            'question_text,type,difficulty,default_marks,subject_code,option_a,option_b,option_c,option_d,correct_answer,explanation,status',
            '"Which organelle produces ATP?",text,easy,1,BIO,Nucleus,Mitochondria,Ribosome,Golgi,B,Mitochondria,active',
            '"Bad row missing options",text,easy,1,BIO,,,,,,active',
        ]);

        $file = UploadedFile::fake()->createWithContent('questions.csv', $csv);

        $preview = $this->actingAs($admin)
            ->post('/admin/questions-import/preview', ['file' => $file], ['Accept' => 'application/json']);

        $preview->assertOk()
            ->assertJsonPath('data.valid_count', 1)
            ->assertJsonPath('data.error_count', 1);

        $token = $preview->json('data.token');

        $this->actingAs($admin)
            ->postJson('/admin/questions-import/confirm', ['token' => $token])
            ->assertOk()
            ->assertJsonPath('data.imported', 1);

        $this->assertDatabaseHas('questions', [
            'question_text' => 'Which organelle produces ATP?',
        ]);
        $this->assertSame(1, Question::query()->count());
    }

    public function test_import_service_detects_duplicate_against_existing_bank(): void
    {
        $category = ExamCategory::query()->create([
            'name' => 'Medical',
            'slug' => 'medical',
            'status' => 'active',
        ]);
        Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Biology',
            'code' => 'BIO',
            'status' => 'active',
        ]);

        app(\App\Services\Question\QuestionService::class)->create([
            'type' => 'text',
            'question_text' => 'Existing question stem',
            'difficulty' => 'easy',
            'default_marks' => 1,
            'status' => 'active',
            'options' => [
                ['label' => 'A', 'option_text' => 'One', 'is_correct' => true],
                ['label' => 'B', 'option_text' => 'Two', 'is_correct' => false],
            ],
        ]);

        $service = app(QuestionImportService::class);
        $result = $service->preview([
            [
                '_row' => 2,
                'question_text' => 'Existing question stem',
                'option_a' => 'One',
                'option_b' => 'Two',
                'correct_answer' => 'A',
                'type' => 'text',
                'difficulty' => 'easy',
                'default_marks' => 1,
                'status' => 'active',
                'subject_code' => 'BIO',
            ],
        ]);

        $this->assertCount(0, $result['valid']);
        $this->assertCount(1, $result['duplicates']);
    }
}

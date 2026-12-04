<?php

namespace Tests\Feature\Api;

use App\Models\Exam;
use App\Models\ExamCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_exam_list_hides_drafts_and_question_ids(): void
    {
        $category = ExamCategory::query()->create([
            'name' => 'Medical',
            'slug' => 'medical',
            'status' => 'active',
        ]);

        $published = Exam::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Public Exam',
            'slug' => 'public-exam',
            'duration_minutes' => 30,
            'total_questions' => 10,
            'total_marks' => 10,
            'pass_marks' => 4,
            'max_attempts' => 1,
            'is_free' => true,
            'question_mode' => 'fixed',
            'status' => 'published',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(7),
        ]);
        $published->rules()->create([
            'marks_per_correct' => 1,
            'shuffle_questions' => true,
        ]);

        Exam::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Draft Exam',
            'slug' => 'draft-exam',
            'duration_minutes' => 30,
            'max_attempts' => 1,
            'is_free' => true,
            'question_mode' => 'fixed',
            'status' => 'draft',
        ]);

        $this->getJson('/api/v1/exams')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'public-exam')
            ->assertJsonMissingPath('data.0.question_ids');

        $this->getJson('/api/v1/exams/'.$published->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Public Exam')
            ->assertJsonMissingPath('data.fixed_questions');
    }
}

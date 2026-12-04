<?php

namespace Tests\Feature\Api;

use App\Models\Chapter;
use App\Models\ExamCategory;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\Topic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_academic_endpoints_return_active_hierarchy(): void
    {
        $category = ExamCategory::query()->create([
            'name' => 'Medical Admission',
            'slug' => 'medical-admission',
            'status' => 'active',
            'sort_order' => 1,
        ]);

        ExamCategory::query()->create([
            'name' => 'Hidden',
            'slug' => 'hidden',
            'status' => 'inactive',
            'sort_order' => 99,
        ]);

        $subject = Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Biology',
            'code' => 'BIO',
            'status' => 'active',
        ]);

        $syllabus = Syllabus::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Medical 2026',
            'academic_year' => '2026',
            'status' => 'active',
        ]);
        $syllabus->subjects()->attach($subject->id, ['sort_order' => 0]);

        $chapter = Chapter::query()->create([
            'syllabus_id' => $syllabus->id,
            'subject_id' => $subject->id,
            'name' => 'Cell Biology',
            'sort_order' => 1,
            'status' => 'active',
        ]);

        Topic::query()->create([
            'chapter_id' => $chapter->id,
            'name' => 'Cell Structure',
            'sort_order' => 1,
            'status' => 'active',
        ]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'medical-admission');

        $this->getJson('/api/v1/subjects?category_id='.$category->id)
            ->assertOk()
            ->assertJsonPath('data.0.code', 'BIO');

        $this->getJson('/api/v1/syllabuses/'.$syllabus->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Medical 2026')
            ->assertJsonPath('data.chapters.0.name', 'Cell Biology')
            ->assertJsonPath('data.chapters.0.topics.0.name', 'Cell Structure');

        $this->getJson('/api/v1/chapters?syllabus_id='.$syllabus->id.'&with_topics=1')
            ->assertOk()
            ->assertJsonPath('data.0.topics.0.name', 'Cell Structure');
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Models\ExamCategory;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function adminUser(): User
    {
        $user = User::factory()->create([
            'email' => 'admin-test@studyaid.test',
            'status' => 'active',
        ]);
        $user->assignRole('admin');

        return $user;
    }

    public function test_admin_can_create_category_subject_and_syllabus_hierarchy(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->postJson('/admin/categories', [
                'name' => 'Engineering Admission',
                'status' => 'active',
                'sort_order' => 1,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $category = ExamCategory::query()->where('slug', 'engineering-admission')->firstOrFail();

        $this->actingAs($admin)
            ->postJson('/admin/subjects', [
                'exam_category_id' => $category->id,
                'name' => 'Mathematics',
                'code' => 'MATH',
                'status' => 'active',
            ])
            ->assertCreated();

        $subject = Subject::query()->where('code', 'MATH')->firstOrFail();

        $this->actingAs($admin)
            ->postJson('/admin/syllabuses', [
                'exam_category_id' => $category->id,
                'name' => 'Engineering 2026',
                'academic_year' => '2026',
                'status' => 'active',
                'subject_ids' => [$subject->id],
            ])
            ->assertCreated();

        $syllabus = Syllabus::query()->where('name', 'Engineering 2026')->firstOrFail();
        $this->assertTrue($syllabus->subjects->contains($subject));

        $this->actingAs($admin)
            ->postJson('/admin/chapters', [
                'syllabus_id' => $syllabus->id,
                'subject_id' => $subject->id,
                'name' => 'Algebra',
                'sort_order' => 1,
                'status' => 'active',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Algebra');
    }

    public function test_chapter_rejects_subject_not_in_syllabus(): void
    {
        $admin = $this->adminUser();

        $category = ExamCategory::query()->create([
            'name' => 'BCS',
            'slug' => 'bcs',
            'status' => 'active',
        ]);

        $attached = Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'Bangla',
            'code' => 'BAN',
            'status' => 'active',
        ]);

        $other = Subject::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'English',
            'code' => 'ENG',
            'status' => 'active',
        ]);

        $syllabus = Syllabus::query()->create([
            'exam_category_id' => $category->id,
            'name' => 'BCS Preli',
            'status' => 'active',
        ]);
        $syllabus->subjects()->attach($attached->id);

        $this->actingAs($admin)
            ->postJson('/admin/chapters', [
                'syllabus_id' => $syllabus->id,
                'subject_id' => $other->id,
                'name' => 'Invalid Chapter',
                'status' => 'active',
            ])
            ->assertStatus(422);
    }

    public function test_student_cannot_access_admin_academic_pages(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('student');

        $this->actingAs($student)
            ->get('/admin/categories')
            ->assertForbidden();
    }
}

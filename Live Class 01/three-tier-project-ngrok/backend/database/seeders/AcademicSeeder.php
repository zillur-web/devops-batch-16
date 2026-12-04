<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\ExamCategory;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\Topic;
use Illuminate\Database\Seeder;

class AcademicSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Academic', 'slug' => 'academic', 'sort_order' => 1],
            ['name' => 'University Admission', 'slug' => 'university-admission', 'sort_order' => 2],
            ['name' => 'Medical Admission', 'slug' => 'medical-admission', 'sort_order' => 3],
            ['name' => 'Engineering Admission', 'slug' => 'engineering-admission', 'sort_order' => 4],
            ['name' => 'BCS', 'slug' => 'bcs', 'sort_order' => 5],
            ['name' => 'Bank Jobs', 'slug' => 'bank-jobs', 'sort_order' => 6],
            ['name' => 'Government Jobs', 'slug' => 'government-jobs', 'sort_order' => 7],
        ];

        foreach ($categories as $category) {
            ExamCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => $category['name'].' related examinations.',
                    'sort_order' => $category['sort_order'],
                    'status' => 'active',
                ]
            );
        }

        $medical = ExamCategory::query()->where('slug', 'medical-admission')->firstOrFail();
        $bcs = ExamCategory::query()->where('slug', 'bcs')->firstOrFail();

        $biology = Subject::query()->updateOrCreate(
            ['exam_category_id' => $medical->id, 'code' => 'BIO'],
            ['name' => 'Biology', 'description' => 'Medical biology', 'status' => 'active']
        );
        $chemistry = Subject::query()->updateOrCreate(
            ['exam_category_id' => $medical->id, 'code' => 'CHEM'],
            ['name' => 'Chemistry', 'description' => 'Medical chemistry', 'status' => 'active']
        );
        $physics = Subject::query()->updateOrCreate(
            ['exam_category_id' => $medical->id, 'code' => 'PHY'],
            ['name' => 'Physics', 'description' => 'Medical physics', 'status' => 'active']
        );

        $bangla = Subject::query()->updateOrCreate(
            ['exam_category_id' => $bcs->id, 'code' => 'BAN'],
            ['name' => 'Bangla', 'description' => 'BCS Bangla', 'status' => 'active']
        );
        $english = Subject::query()->updateOrCreate(
            ['exam_category_id' => $bcs->id, 'code' => 'ENG'],
            ['name' => 'English', 'description' => 'BCS English', 'status' => 'active']
        );

        $medicalSyllabus = Syllabus::query()->updateOrCreate(
            ['exam_category_id' => $medical->id, 'name' => 'Medical Admission 2026'],
            [
                'academic_year' => '2026',
                'description' => 'Full medical admission syllabus.',
                'status' => 'active',
            ]
        );
        $medicalSyllabus->subjects()->sync([
            $biology->id => ['sort_order' => 0],
            $chemistry->id => ['sort_order' => 1],
            $physics->id => ['sort_order' => 2],
        ]);

        $bcsSyllabus = Syllabus::query()->updateOrCreate(
            ['exam_category_id' => $bcs->id, 'name' => 'BCS Preliminary 47th'],
            [
                'academic_year' => '2026',
                'description' => 'BCS preliminary syllabus sample.',
                'status' => 'active',
            ]
        );
        $bcsSyllabus->subjects()->sync([
            $bangla->id => ['sort_order' => 0],
            $english->id => ['sort_order' => 1],
        ]);

        $cellChapter = Chapter::query()->updateOrCreate(
            [
                'syllabus_id' => $medicalSyllabus->id,
                'subject_id' => $biology->id,
                'name' => 'Cell Biology',
            ],
            ['sort_order' => 1, 'status' => 'active']
        );

        Topic::query()->updateOrCreate(
            ['chapter_id' => $cellChapter->id, 'name' => 'Cell Structure'],
            ['sort_order' => 1, 'status' => 'active']
        );
        Topic::query()->updateOrCreate(
            ['chapter_id' => $cellChapter->id, 'name' => 'Cell Division'],
            ['sort_order' => 2, 'status' => 'active']
        );

        $organic = Chapter::query()->updateOrCreate(
            [
                'syllabus_id' => $medicalSyllabus->id,
                'subject_id' => $chemistry->id,
                'name' => 'Organic Chemistry',
            ],
            ['sort_order' => 1, 'status' => 'active']
        );

        Topic::query()->updateOrCreate(
            ['chapter_id' => $organic->id, 'name' => 'Hydrocarbons'],
            ['sort_order' => 1, 'status' => 'active']
        );

        Chapter::query()->updateOrCreate(
            [
                'syllabus_id' => $bcsSyllabus->id,
                'subject_id' => $bangla->id,
                'name' => 'Bangla Literature',
            ],
            ['sort_order' => 1, 'status' => 'active']
        );
    }
}

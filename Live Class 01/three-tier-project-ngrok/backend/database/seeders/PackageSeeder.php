<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\Package;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\User;
use App\Services\Exam\ExamService;
use App\Services\Payment\PackageService;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::query()->where('email', 'admin@studyaid.test')->value('id');
        $category = ExamCategory::query()->where('slug', 'medical-admission')->first();
        $syllabus = Syllabus::query()->where('name', 'Medical Admission 2026')->first();
        $biology = Subject::query()->where('code', 'BIO')->first();
        $questions = Question::query()->active()->orderBy('id')->limit(2)->pluck('id');

        if (! $category || $questions->isEmpty()) {
            return;
        }

        $examService = app(ExamService::class);
        $paid = Exam::query()->where('slug', 'medical-paid-demo')->first();
        if (! $paid) {
            $paid = $examService->create([
                'exam_category_id' => $category->id,
                'syllabus_id' => $syllabus?->id,
                'name' => 'Medical Paid Demo Exam',
                'slug' => 'medical-paid-demo',
                'description' => 'Requires an active package purchase.',
                'duration_minutes' => 20,
                'pass_marks' => 1,
                'max_attempts' => 2,
                'is_free' => false,
                'question_mode' => 'fixed',
                'status' => 'published',
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(2),
                'subject_ids' => array_filter([$biology?->id]),
                'question_ids' => $questions->all(),
                'rules' => [
                    'marks_per_correct' => 1,
                    'require_fullscreen' => false,
                    'violation_policy' => 'warning',
                ],
            ], $adminId);
        }

        if (! Package::query()->where('slug', 'medical-starter')->exists()) {
            app(PackageService::class)->create([
                'name' => 'Medical Starter Pack',
                'slug' => 'medical-starter',
                'description' => 'Access to the paid medical demo exam for 30 days.',
                'price' => 499,
                'discount_amount' => 50,
                'discount_percent' => 0,
                'duration_days' => 30,
                'access_type' => 'exam_bundle',
                'status' => 'active',
                'sort_order' => 1,
                'exam_ids' => [$paid->id],
                'syllabus_ids' => array_filter([$syllabus?->id]),
            ], $adminId);
        }
    }
}

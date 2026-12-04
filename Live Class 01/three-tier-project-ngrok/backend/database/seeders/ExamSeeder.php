<?php

namespace Database\Seeders;

use App\Models\ExamCategory;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\User;
use App\Services\Exam\ExamService;
use Illuminate\Database\Seeder;

class ExamSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(ExamService::class);
        $adminId = User::query()->where('email', 'admin@studyaid.test')->value('id');
        $category = ExamCategory::query()->where('slug', 'medical-admission')->first();
        $syllabus = Syllabus::query()->where('name', 'Medical Admission 2026')->first();
        $biology = Subject::query()->where('code', 'BIO')->first();
        $questions = Question::query()->active()->orderBy('id')->limit(3)->pluck('id');

        if (! $category || $questions->isEmpty()) {
            return;
        }

        $existing = \App\Models\Exam::query()->where('slug', 'medical-demo-fixed')->first();
        if (! $existing) {
            $service->create([
                'exam_category_id' => $category->id,
                'syllabus_id' => $syllabus?->id,
                'name' => 'Medical Demo Fixed Exam',
                'slug' => 'medical-demo-fixed',
                'description' => 'Sample fixed-question medical exam.',
                'duration_minutes' => 30,
                'pass_marks' => 1,
                'max_attempts' => 2,
                'is_free' => true,
                'question_mode' => 'fixed',
                'status' => 'published',
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(2),
                'subject_ids' => array_filter([$biology?->id]),
                'question_ids' => $questions->all(),
                'rules' => [
                    'negative_marking' => false,
                    'marks_per_correct' => 1,
                    'shuffle_questions' => true,
                    'shuffle_options' => true,
                    'require_fullscreen' => true,
                    'require_camera' => false,
                    'require_microphone' => false,
                    'violation_policy' => 'warning_after_first',
                    'max_violations' => 3,
                    'focus_loss_grace_seconds' => 3,
                    'auto_submit_on_violation' => false,
                ],
            ], $adminId);
        }

        $randomExisting = \App\Models\Exam::query()->where('slug', 'medical-demo-random')->first();
        if (! $randomExisting && $biology) {
            $service->create([
                'exam_category_id' => $category->id,
                'syllabus_id' => $syllabus?->id,
                'name' => 'Medical Demo Random Exam',
                'slug' => 'medical-demo-random',
                'description' => 'Sample random-distribution exam.',
                'duration_minutes' => 20,
                'pass_marks' => 1,
                'max_attempts' => 1,
                'is_free' => true,
                'question_mode' => 'random',
                'status' => 'draft',
                'subject_ids' => [$biology->id],
                'question_rules' => [
                    [
                        'subject_id' => $biology->id,
                        'difficulty' => 'easy',
                        'question_count' => min(2, Question::query()->active()->where('difficulty', 'easy')->count() ?: 1),
                        'marks_per_question' => 1,
                    ],
                ],
                'rules' => [
                    'negative_marking' => true,
                    'negative_marks' => 0.25,
                    'marks_per_correct' => 1,
                    'shuffle_questions' => true,
                    'violation_policy' => 'warning_after_first',
                    'max_violations' => 3,
                ],
            ], $adminId);
        }
    }
}

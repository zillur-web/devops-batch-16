<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\Topic;
use App\Models\User;
use App\Services\Question\QuestionService;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(QuestionService::class);
        $adminId = User::query()->where('email', 'admin@studyaid.test')->value('id');

        $biology = Subject::query()->where('code', 'BIO')->first();
        $physics = Subject::query()->where('code', 'PHY')->first();
        $syllabus = Syllabus::query()->where('name', 'Medical Admission 2026')->first();
        $chapter = Chapter::query()->where('name', 'Cell Biology')->first();
        $topic = Topic::query()->where('name', 'Cell Structure')->first();

        if (! $biology || ! $syllabus) {
            return;
        }

        $samples = [
            [
                'subject_id' => $biology->id,
                'type' => 'text',
                'question_text' => 'Which organelle is known as the powerhouse of the cell?',
                'explanation' => 'Mitochondria generate ATP through cellular respiration.',
                'difficulty' => 'easy',
                'default_marks' => 1,
                'status' => 'active',
                'options' => [
                    ['label' => 'A', 'option_text' => 'Nucleus', 'is_correct' => false, 'sort_order' => 0],
                    ['label' => 'B', 'option_text' => 'Mitochondria', 'is_correct' => true, 'sort_order' => 1],
                    ['label' => 'C', 'option_text' => 'Ribosome', 'is_correct' => false, 'sort_order' => 2],
                    ['label' => 'D', 'option_text' => 'Lysosome', 'is_correct' => false, 'sort_order' => 3],
                ],
                'mappings' => [[
                    'syllabus_id' => $syllabus->id,
                    'subject_id' => $biology->id,
                    'chapter_id' => $chapter?->id,
                    'topic_id' => $topic?->id,
                ]],
            ],
            [
                'subject_id' => $physics?->id,
                'type' => 'math',
                'question_text' => 'Evaluate: $$\\dfrac{1}{2} + \\dfrac{1}{3}$$',
                'explanation' => '$$\\dfrac{3+2}{6}=\\dfrac{5}{6}$$',
                'difficulty' => 'medium',
                'default_marks' => 1,
                'status' => 'active',
                'options' => [
                    ['label' => 'A', 'option_text' => '$$\\dfrac{5}{6}$$', 'is_correct' => true, 'sort_order' => 0],
                    ['label' => 'B', 'option_text' => '$$\\dfrac{2}{5}$$', 'is_correct' => false, 'sort_order' => 1],
                    ['label' => 'C', 'option_text' => '$$\\dfrac{1}{6}$$', 'is_correct' => false, 'sort_order' => 2],
                    ['label' => 'D', 'option_text' => '1', 'is_correct' => false, 'sort_order' => 3],
                ],
                'mappings' => $physics ? [['subject_id' => $physics->id, 'syllabus_id' => $syllabus->id]] : [],
            ],
            [
                'subject_id' => $biology->id,
                'type' => 'text',
                'question_text' => 'DNA is mainly found in which part of the cell?',
                'explanation' => 'In eukaryotes, DNA is primarily located in the nucleus.',
                'difficulty' => 'easy',
                'default_marks' => 1,
                'status' => 'active',
                'options' => [
                    ['label' => 'A', 'option_text' => 'Cytoplasm', 'is_correct' => false, 'sort_order' => 0],
                    ['label' => 'B', 'option_text' => 'Nucleus', 'is_correct' => true, 'sort_order' => 1],
                    ['label' => 'C', 'option_text' => 'Cell wall', 'is_correct' => false, 'sort_order' => 2],
                    ['label' => 'D', 'option_text' => 'Vacuole', 'is_correct' => false, 'sort_order' => 3],
                ],
                'mappings' => [[
                    'syllabus_id' => $syllabus->id,
                    'subject_id' => $biology->id,
                    'chapter_id' => $chapter?->id,
                ]],
            ],
        ];

        foreach ($samples as $sample) {
            $hash = \App\Models\Question::makeContentHash(
                $sample['question_text'],
                collect($sample['options'])->pluck('option_text')->all()
            );

            if (\App\Models\Question::query()->where('content_hash', $hash)->exists()) {
                continue;
            }

            $service->create($sample, $adminId);
        }
    }
}

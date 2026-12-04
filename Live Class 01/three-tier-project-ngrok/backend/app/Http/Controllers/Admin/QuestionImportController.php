<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Question\QuestionImportService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuestionImportController extends Controller
{
    public function __construct(
        private readonly QuestionImportService $importService
    ) {}

    public function index(): View
    {
        abort_unless(auth()->user()?->can('manage_questions'), 403);

        return view('admin.questions.import');
    }

    public function preview(Request $request): JsonResponse
    {
        abort_unless(auth()->user()?->can('manage_questions'), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
            'mapping' => ['nullable', 'array'],
        ]);

        $parsed = $this->importService->parse($request->file('file'));
        $mapping = $request->input('mapping', $this->importService->suggestedMapping($parsed['headers']));
        $result = $this->importService->preview($parsed['rows'], $mapping);

        // Store preview payload in session for confirm step
        $token = uniqid('qimport_', true);
        session([
            "question_import.{$token}" => [
                'valid' => $result['valid'],
                'mapping' => $mapping,
            ],
        ]);

        return ApiResponse::success([
            'token' => $token,
            'headers' => $parsed['headers'],
            'suggested_mapping' => $this->importService->suggestedMapping($parsed['headers']),
            'valid_count' => count($result['valid']),
            'error_count' => count($result['errors']),
            'duplicate_count' => count($result['duplicates']),
            'errors' => array_slice($result['errors'], 0, 50),
            'duplicates' => array_slice($result['duplicates'], 0, 50),
            'sample_valid' => array_slice(array_map(fn ($r) => [
                'row' => $r['row'],
                'data' => $r['data'],
            ], $result['valid']), 0, 10),
        ]);
    }

    public function confirm(Request $request): JsonResponse
    {
        abort_unless(auth()->user()?->can('manage_questions'), 403);

        $data = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $payload = session("question_import.{$data['token']}");
        if (! $payload || empty($payload['valid'])) {
            return ApiResponse::error('Import preview expired or empty. Please upload again.', 422);
        }

        $result = $this->importService->import($payload['valid'], $request->user()->id);
        session()->forget("question_import.{$data['token']}");

        return ApiResponse::success($result, "Imported {$result['imported']} question(s).");
    }

    public function template(): StreamedResponse
    {
        abort_unless(auth()->user()?->can('manage_questions'), 403);

        $headers = [
            'question_text', 'type', 'difficulty', 'default_marks', 'subject_code',
            'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer',
            'explanation', 'status',
        ];

        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            fputcsv($out, [
                'Which organelle produces ATP?',
                'text',
                'easy',
                '1',
                'BIO',
                'Nucleus',
                'Mitochondria',
                'Ribosome',
                'Golgi body',
                'B',
                'Mitochondria are the powerhouse of the cell.',
                'active',
            ]);
            fputcsv($out, [
                'Solve: $$\\frac{1}{2}+\\frac{1}{3}=?$$',
                'math',
                'medium',
                '1',
                'PHY',
                '$$\\frac{5}{6}$$',
                '$$\\frac{2}{5}$$',
                '$$\\frac{1}{6}$$',
                '1',
                'A',
                'LCM of 2 and 3 is 6.',
                'active',
            ]);
            fclose($out);
        }, 'question-import-template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}

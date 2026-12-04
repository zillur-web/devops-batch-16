<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProctoringReportController extends Controller
{
    public function index(Request $request): View
    {
        $attempts = ExamAttempt::query()
            ->with(['user:id,name,email', 'exam:id,name', 'proctoringSession'])
            ->withCount(['violations', 'proctoringEvents'])
            ->when($request->filled('exam_id'), fn ($q) => $q->where('exam_id', $request->integer('exam_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.proctoring.index', compact('attempts'));
    }

    public function show(ExamAttempt $attempt): View
    {
        $attempt->load([
            'user:id,name,email',
            'exam:id,name',
            'exam.rules',
            'proctoringSession',
            'proctoringEvents' => fn ($q) => $q->latest('id'),
            'violations' => fn ($q) => $q->latest('id'),
            'result',
        ]);

        return view('admin.proctoring.show', compact('attempt'));
    }
}

<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ChapterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExamCategoryController;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProctoringReportController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuestionImportController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\SyllabusController;
use App\Http\Controllers\Admin\TopicController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware(['auth', 'staff'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

        Route::middleware('permission:manage_subjects')->group(function () {
            Route::get('categories', [ExamCategoryController::class, 'index'])->name('categories.index');
            Route::get('categories/data', [ExamCategoryController::class, 'data'])->name('categories.data');
            Route::post('categories', [ExamCategoryController::class, 'store'])->name('categories.store');
            Route::get('categories/{category}', [ExamCategoryController::class, 'show'])->name('categories.show');
            Route::put('categories/{category}', [ExamCategoryController::class, 'update'])->name('categories.update');
            Route::delete('categories/{category}', [ExamCategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('subjects', [SubjectController::class, 'index'])->name('subjects.index');
            Route::get('subjects/data', [SubjectController::class, 'data'])->name('subjects.data');
            Route::get('subjects/options', [SubjectController::class, 'options'])->name('subjects.options');
            Route::post('subjects', [SubjectController::class, 'store'])->name('subjects.store');
            Route::get('subjects/{subject}', [SubjectController::class, 'show'])->name('subjects.show');
            Route::put('subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
            Route::delete('subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');
        });

        Route::middleware('permission:manage_syllabus')->group(function () {
            Route::get('syllabuses', [SyllabusController::class, 'index'])->name('syllabuses.index');
            Route::get('syllabuses/data', [SyllabusController::class, 'data'])->name('syllabuses.data');
            Route::get('syllabuses/options', [SyllabusController::class, 'options'])->name('syllabuses.options');
            Route::post('syllabuses', [SyllabusController::class, 'store'])->name('syllabuses.store');
            Route::get('syllabuses/{syllabus}', [SyllabusController::class, 'show'])->name('syllabuses.show');
            Route::put('syllabuses/{syllabus}', [SyllabusController::class, 'update'])->name('syllabuses.update');
            Route::delete('syllabuses/{syllabus}', [SyllabusController::class, 'destroy'])->name('syllabuses.destroy');

            Route::get('chapters', [ChapterController::class, 'index'])->name('chapters.index');
            Route::get('chapters/data', [ChapterController::class, 'data'])->name('chapters.data');
            Route::get('chapters/options', [ChapterController::class, 'options'])->name('chapters.options');
            Route::post('chapters', [ChapterController::class, 'store'])->name('chapters.store');
            Route::get('chapters/{chapter}', [ChapterController::class, 'show'])->name('chapters.show');
            Route::put('chapters/{chapter}', [ChapterController::class, 'update'])->name('chapters.update');
            Route::delete('chapters/{chapter}', [ChapterController::class, 'destroy'])->name('chapters.destroy');

            Route::get('topics', [TopicController::class, 'index'])->name('topics.index');
            Route::get('topics/data', [TopicController::class, 'data'])->name('topics.data');
            Route::post('topics', [TopicController::class, 'store'])->name('topics.store');
            Route::get('topics/{topic}', [TopicController::class, 'show'])->name('topics.show');
            Route::put('topics/{topic}', [TopicController::class, 'update'])->name('topics.update');
            Route::delete('topics/{topic}', [TopicController::class, 'destroy'])->name('topics.destroy');
        });

        Route::middleware('permission:manage_questions')->group(function () {
            Route::get('questions', [QuestionController::class, 'index'])->name('questions.index');
            Route::get('questions/data', [QuestionController::class, 'data'])->name('questions.data');
            Route::post('questions', [QuestionController::class, 'store'])->name('questions.store');
            Route::get('questions/{question}', [QuestionController::class, 'show'])->name('questions.show');
            Route::put('questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
            Route::delete('questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');

            Route::get('questions-import', [QuestionImportController::class, 'index'])->name('questions.import');
            Route::get('questions-import/template', [QuestionImportController::class, 'template'])->name('questions.import.template');
            Route::post('questions-import/preview', [QuestionImportController::class, 'preview'])->name('questions.import.preview');
            Route::post('questions-import/confirm', [QuestionImportController::class, 'confirm'])->name('questions.import.confirm');
        });

        Route::middleware('permission:create_exams')->group(function () {
            Route::get('exams', [ExamController::class, 'index'])->name('exams.index');
            Route::get('exams/data', [ExamController::class, 'data'])->name('exams.data');
            Route::post('exams', [ExamController::class, 'store'])->name('exams.store');
            Route::get('exams/{exam}', [ExamController::class, 'show'])->name('exams.show');
            Route::put('exams/{exam}', [ExamController::class, 'update'])->name('exams.update');
            Route::delete('exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');
            Route::post('exams/{exam}/validate-pool', [ExamController::class, 'validatePool'])->name('exams.validate-pool');
        });

        Route::middleware('permission:manage_proctoring_rules')->group(function () {
            Route::get('proctoring', [ProctoringReportController::class, 'index'])->name('proctoring.index');
            Route::get('proctoring/{attempt}', [ProctoringReportController::class, 'show'])->name('proctoring.show');
        });

        Route::middleware('permission:manage_packages')->group(function () {
            Route::get('packages', [PackageController::class, 'index'])->name('packages.index');
            Route::get('packages/data', [PackageController::class, 'data'])->name('packages.data');
            Route::post('packages', [PackageController::class, 'store'])->name('packages.store');
            Route::get('packages/{package}', [PackageController::class, 'show'])->name('packages.show');
            Route::put('packages/{package}', [PackageController::class, 'update'])->name('packages.update');
            Route::delete('packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');
        });

        Route::middleware('permission:view_payments')->group(function () {
            Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        });
    });
});

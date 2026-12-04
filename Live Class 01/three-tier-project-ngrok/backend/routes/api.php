<?php

use App\Http\Controllers\Api\V1\AcademicController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookmarkController;
use App\Http\Controllers\Api\V1\ExamAttemptController;
use App\Http\Controllers\Api\V1\ExamController;
use App\Http\Controllers\Api\V1\PackageController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PracticeController;
use App\Http\Controllers\Api\V1\ProctoringController;
use App\Http\Controllers\Api\V1\ResultController;
use App\Http\Controllers\Api\V1\StudentPortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:20,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('profile', [AuthController::class, 'profile']);
            Route::put('profile', [AuthController::class, 'updateProfile']);
        });
    });

    Route::middleware('throttle:120,1')->group(function () {
        Route::get('categories', [AcademicController::class, 'categories']);
        Route::get('subjects', [AcademicController::class, 'subjects']);
        Route::get('syllabuses', [AcademicController::class, 'syllabuses']);
        Route::get('syllabuses/{syllabus}', [AcademicController::class, 'showSyllabus']);
        Route::get('chapters', [AcademicController::class, 'chapters']);
        Route::get('topics', [AcademicController::class, 'topics']);

        Route::get('exams', [ExamController::class, 'index']);
        Route::get('exams/{exam}', [ExamController::class, 'show']);

        Route::get('packages', [PackageController::class, 'index']);
        Route::get('packages/{package}', [PackageController::class, 'show']);
        Route::get('leaderboard', [StudentPortalController::class, 'leaderboard']);
    });

    Route::post('payments/webhook/{gateway}', [PaymentController::class, 'webhook'])
        ->middleware('throttle:30,1')
        ->where('gateway', 'manual|sslcommerz|bkash|nagad');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('me/dashboard', [StudentPortalController::class, 'dashboard']);
        Route::post('exams/{exam}/start', [ExamAttemptController::class, 'start'])->middleware('throttle:10,1');
        Route::get('attempts/{attempt}', [ExamAttemptController::class, 'show']);
        Route::post('attempts/{attempt}/answers', [ExamAttemptController::class, 'saveAnswer'])->middleware('throttle:120,1');
        Route::post('attempts/{attempt}/submit', [ExamAttemptController::class, 'submit'])->middleware('throttle:10,1');
        Route::get('attempts/{attempt}/result', [ExamAttemptController::class, 'result']);
        Route::post('attempts/{attempt}/proctoring', [ProctoringController::class, 'updateSession'])->middleware('throttle:60,1');
        Route::post('attempts/{attempt}/violations', [ProctoringController::class, 'recordViolation'])->middleware('throttle:60,1');

        Route::get('results', [ResultController::class, 'index']);
        Route::get('results/{result}', [ResultController::class, 'show']);

        Route::get('practice/wrong-answers', [PracticeController::class, 'wrongAnswers']);
        Route::post('practice/attempts', [PracticeController::class, 'submitAttempt'])->middleware('throttle:60,1');
        Route::get('practice/history', [PracticeController::class, 'history']);

        Route::get('bookmarks', [BookmarkController::class, 'index']);
        Route::post('bookmarks', [BookmarkController::class, 'store'])->middleware('throttle:60,1');
        Route::delete('bookmarks/{bookmark}', [BookmarkController::class, 'destroy']);

        Route::post('packages/{package}/purchase', [PackageController::class, 'purchase'])->middleware('throttle:10,1');
        Route::get('me/purchases', [PackageController::class, 'myPurchases']);

        Route::post('payments/initiate', [PaymentController::class, 'initiate'])->middleware('throttle:20,1');
        Route::get('payments/history', [PaymentController::class, 'history']);
        Route::get('payments/{payment}', [PaymentController::class, 'status']);
        Route::post('payments/{payment}/confirm', [PaymentController::class, 'confirm'])->middleware('throttle:20,1');
    });
});

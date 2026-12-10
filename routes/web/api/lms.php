<?php

use App\Http\Controllers\Api\V1\LmsManagementController;
use Illuminate\Support\Facades\Route;

$registerLmsRoutes = static function (): void {
    Route::get('/courses', [LmsManagementController::class, 'courses'])->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/courses', [LmsManagementController::class, 'storeCourse'])->middleware(['permission:lms.create', 'subscription.feature:lms']);
    Route::get('/courses/{id}', [LmsManagementController::class, 'showCourse'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/courses/{id}/publish', [LmsManagementController::class, 'publishCourse'])->whereNumber('id')->middleware(['permission:lms.publish', 'subscription.feature:lms']);
    Route::post('/courses/{id}/enroll', [LmsManagementController::class, 'enroll'])->whereNumber('id')->middleware(['permission:lms.enroll', 'subscription.feature:lms']);
    Route::get('/courses/{id}/lessons', [LmsManagementController::class, 'lessons'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/courses/{id}/lessons', [LmsManagementController::class, 'storeLesson'])->whereNumber('id')->middleware(['permission:lms.create', 'subscription.feature:lms']);
    Route::get('/courses/{id}/progress', [LmsManagementController::class, 'courseProgress'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/lessons/{id}/progress', [LmsManagementController::class, 'progress'])->whereNumber('id')->middleware(['permission:lms.progress', 'subscription.feature:lms']);
    Route::get('/question-banks', [LmsManagementController::class, 'questionBanks'])->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/question-banks', [LmsManagementController::class, 'storeQuestionBank'])->middleware(['permission:lms.create', 'subscription.feature:lms']);
    Route::get('/question-banks/{id}', [LmsManagementController::class, 'showQuestionBank'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/question-banks/{id}/questions', [LmsManagementController::class, 'addQuestionBankQuestions'])->whereNumber('id')->middleware(['permission:lms.create', 'subscription.feature:lms']);
    Route::get('/quizzes', [LmsManagementController::class, 'quizzes'])->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/quizzes', [LmsManagementController::class, 'storeQuiz'])->middleware(['permission:lms.create', 'subscription.feature:lms']);
    Route::get('/quizzes/{id}', [LmsManagementController::class, 'showQuiz'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/quizzes/{id}/publish', [LmsManagementController::class, 'publishQuiz'])->whereNumber('id')->middleware(['permission:lms.publish', 'subscription.feature:lms']);
    Route::get('/quizzes/{id}/attempts', [LmsManagementController::class, 'attempts'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/quizzes/{id}/attempts', [LmsManagementController::class, 'startAttempt'])->whereNumber('id')->middleware(['permission:lms.submit', 'subscription.feature:lms']);
    Route::post('/quiz-attempts/{id}/submit', [LmsManagementController::class, 'submitAttempt'])->whereNumber('id')->middleware(['permission:lms.submit', 'subscription.feature:lms']);
    Route::post('/quiz-attempts/{id}/evaluate', [LmsManagementController::class, 'evaluateAttempt'])->whereNumber('id')->middleware(['permission:lms.evaluate', 'subscription.feature:lms']);
};

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerLmsRoutes);
Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerLmsRoutes);

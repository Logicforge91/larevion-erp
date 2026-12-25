<?php

use App\Http\Controllers\LmsLearnerController;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth',
    'tenant.resolve',
    'tenant.member',
    'role:student',
    'subscription.feature:lms',
])->prefix('student/lms')->name('student.lms.')->group(function (): void {
    Route::get('/courses/{course}', [LmsLearnerController::class, 'course'])
        ->whereNumber('course')->name('courses.show');
    Route::get('/courses/{course}/progress', [LmsLearnerController::class, 'course'])
        ->whereNumber('course')->name('courses.progress');
    Route::post('/lessons/{lesson}/progress', [LmsLearnerController::class, 'progress'])
        ->whereNumber('lesson')->name('lessons.progress');
    Route::get('/quizzes/{quiz}', [LmsLearnerController::class, 'quiz'])
        ->whereNumber('quiz')->name('quizzes.show');
    Route::get('/quizzes/{quiz}/attempts', [LmsLearnerController::class, 'quiz'])
        ->whereNumber('quiz')->name('quizzes.attempts');
    Route::post('/quizzes/{quiz}/attempts', [LmsLearnerController::class, 'startQuizAttempt'])
        ->whereNumber('quiz')->name('quizzes.attempts.start');
    Route::post('/quiz-attempts/{attempt}/submit', [LmsLearnerController::class, 'submitQuizAttempt'])
        ->whereNumber('attempt')->name('quiz-attempts.submit');
});

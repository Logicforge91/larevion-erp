<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LmsWebParityTest extends TestCase
{
    public function test_web_lms_routes_expose_api_equivalent_domain_workflows(): void
    {
        $routes = Route::getRoutes();

        foreach ([
            'school-admin.lms.courses.show',
            'school-admin.lms.courses.lessons',
            'school-admin.lms.courses.lessons.store',
            'school-admin.lms.question-banks.show',
            'school-admin.lms.quizzes.show',
            'school-admin.lms.quiz-attempts.evaluate',
            'student.lms.courses.show',
            'student.lms.assignments.index',
            'student.lms.assignments.show',
            'student.lms.assignments.submit',
            'student.lms.assignments.attachments.download',
            'student.lms.courses.progress',
            'student.lms.lessons.progress',
            'student.lms.quizzes.show',
            'student.lms.quizzes.attempts',
            'student.lms.quizzes.attempts.start',
            'student.lms.quiz-attempts.submit',
        ] as $routeName) {
            $this->assertNotNull($routes->getByName($routeName), "Missing LMS web route [{$routeName}].");
        }
    }
}

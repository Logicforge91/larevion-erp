<?php

namespace Tests\Unit;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class StudentProfileActionRoutesTest extends TestCase
{
    public function test_student_ui_navigation_routes_are_registered(): void
    {
        foreach ([
            'school-admin.students.index',
            'school-admin.guardians.index',
            'school-admin.students.show',
            'account.profile',
            'account.notifications',
        ] as $name) {
            $this->assertInstanceOf(Route::class, RouteFacade::getRoutes()->getByName($name), $name.' must be available to student UI navigation.');
        }
    }

    public function test_student_profile_action_routes_are_registered_with_concrete_handlers(): void
    {
        $expectedRoutes = [
            'school-admin.students.guardians.store' => ['POST', 'students/{admissionNumber}/guardians'],
            'school-admin.students.guardians.update' => ['PATCH', 'students/{admissionNumber}/guardians/{guardian}'],
            'school-admin.students.report-card.download' => ['GET', 'students/{admissionNumber}/report-card/download'],
            'school-admin.students.results.show' => ['GET', 'students/{admissionNumber}/results/{result}'],
            'school-admin.students.documents.preview' => ['GET', 'students/{admissionNumber}/documents/{document}/preview'],
            'school-admin.students.activity.export' => ['GET', 'students/{admissionNumber}/activity/export'],
            'school-admin.students.timetable' => ['GET', 'students/{admissionNumber}/timetable'],
        ];

        foreach ($expectedRoutes as $name => [$method, $uri]) {
            $route = RouteFacade::getRoutes()->getByName($name);

            $this->assertInstanceOf(Route::class, $route);
            $this->assertSame($uri, $route->uri());
            $this->assertContains($method, $route->methods());
            $this->assertNotEmpty($route->getControllerClass(), $name.' must resolve to a controller class.');
        }
    }

    public function test_guardian_mutation_routes_keep_workspace_authorization_boundaries(): void
    {
        foreach (['school-admin.students.guardians.store', 'school-admin.students.guardians.update'] as $name) {
            $route = RouteFacade::getRoutes()->getByName($name);

            $this->assertInstanceOf(Route::class, $route);
            $this->assertContains('auth', $route->middleware());
            $this->assertContains('tenant.resolve', $route->middleware());
            $this->assertContains('tenant.member', $route->middleware());
            $this->assertContains('module.permission:students', $route->middleware());
        }
    }
}

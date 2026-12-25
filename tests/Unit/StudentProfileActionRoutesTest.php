<?php

namespace Tests\Unit;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class StudentProfileActionRoutesTest extends TestCase
{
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
}

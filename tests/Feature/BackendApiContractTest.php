<?php

namespace Tests\Feature;

use App\Services\SchoolAdmin\ReportService;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BackendApiContractTest extends TestCase
{
    public function test_school_admin_backend_routes_are_named_and_url_safe(): void
    {
        foreach ([
            'api.students.index', 'api.students.store', 'api.admission-enquiries.index', 'api.admission-applications.index', 'api.academic.years',
            'api.academic.terms', 'api.academic.classes', 'api.academic.subjects', 'api.attendance.index',
            'api.fee-categories.index', 'api.fee-categories.store', 'api.fee-types.index', 'api.fee-types.store',
            'api.fee-structures.index', 'api.fee-structures.store', 'api.fee-structures.assign', 'api.fee-invoices.generate',
            'api.fee-invoices.index', 'api.students.fees', 'api.fee-discounts.store', 'api.scholarships.store',
            'api.fees.outstanding', 'api.fees.collection-summary', 'api.fee-invoices.adjustments', 'api.fee-invoices.penalties', 'api.fee-invoices.cancel',
            'api.reports.index', 'api.settings.index',
        ] as $name) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, $name.' is not registered');
            $this->assertStringNotContainsString('#', $route->uri());
        }
    }

    public function test_report_categories_are_explicitly_supported_by_the_backend(): void
    {
        $this->assertSame([
            'student-reports', 'attendance-reports', 'academic-reports', 'financial-reports',
            'hr-payroll', 'transport-reports', 'inventory-reports', 'vendor-reports',
        ], ReportService::CATEGORIES);
    }

    public function test_timetable_management_routes_cover_configuration_and_publishing_workflows(): void
    {
        $routes = Route::getRoutes();
        $expected = [
            ['GET', 'api/v1/periods'],
            ['POST', 'api/v1/periods'],
            ['GET', 'api/v1/classrooms'],
            ['POST', 'api/v1/classrooms'],
            ['GET', 'api/v1/timetables'],
            ['POST', 'api/v1/timetables'],
            ['GET', 'api/v1/timetables/classes/{id}'],
            ['GET', 'api/v1/timetables/teachers/{id}'],
            ['POST', 'api/v1/timetables/generate'],
            ['POST', 'api/v1/timetables/{id}/validate'],
            ['POST', 'api/v1/timetables/{id}/publish'],
            ['POST', 'api/v1/teacher-substitutions'],
        ];

        foreach ($expected as [$method, $uri]) {
            $this->assertTrue(collect($routes->getRoutes())->contains(fn ($route): bool => in_array($method, $route->methods(), true) && $route->uri() === $uri), $method.' '.$uri.' is not registered');
            $this->assertStringNotContainsString('#', $uri);
        }
    }
}

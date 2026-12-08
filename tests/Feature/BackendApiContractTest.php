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
            'api.fee-invoices.index', 'api.reports.index', 'api.settings.index',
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
}

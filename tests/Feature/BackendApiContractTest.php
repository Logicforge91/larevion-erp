<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureSchoolAccess;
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

        foreach (['api/v1/academic-years', 'api/v1/classes', 'api/v1/teacher-allocations'] as $path) {
            $this->assertTrue(collect(Route::getRoutes()->getRoutes())->contains(fn ($route): bool => $route->uri() === $path), $path.' is not registered under the API version prefix');
        }
    }

    public function test_versioned_api_routes_use_api_middleware_without_browser_csrf_middleware(): void
    {
        foreach (['api/v1/auth/login', 'api/v1/students', 'api/v1/schools/{school}/students'] as $uri) {
            $route = collect(Route::getRoutes()->getRoutes())->first(fn ($route): bool => $route->uri() === $uri);

            $this->assertNotNull($route, $uri.' is not registered');
            $this->assertContains('api', $route->gatherMiddleware());
            $this->assertNotContains('web', $route->gatherMiddleware());
        }

        $schoolStudentsRoute = Route::getRoutes()->getByName('api.students.index');
        $middleware = $schoolStudentsRoute->gatherMiddleware();

        $this->assertLessThan(array_search('auth', $middleware, true), array_search('auth.token', $middleware, true));
        $this->assertContains(EnsureSchoolAccess::class, $middleware);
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

    public function test_payment_management_routes_cover_gateway_and_refund_workflows(): void
    {
        $routes = Route::getRoutes();
        $expected = [
            ['GET', 'api/v1/schools/{school}/payments'],
            ['POST', 'api/v1/schools/{school}/payments/initiate'],
            ['POST', 'api/v1/schools/{school}/payments/offline'],
            ['POST', 'api/v1/schools/{school}/payments/verify'],
            ['POST', 'api/v1/payments/webhooks/{provider}'],
            ['GET', 'api/v1/schools/{school}/payments/{payment}'],
            ['POST', 'api/v1/schools/{school}/payments/{payment}/retry'],
            ['GET', 'api/v1/schools/{school}/payments/{payment}/receipt'],
            ['POST', 'api/v1/schools/{school}/refund-requests'],
            ['POST', 'api/v1/schools/{school}/refund-requests/{refundRequest}/approve'],
            ['GET', 'api/v1/schools/{school}/refunds/{refund}'],
            ['GET', 'api/v1/schools/{school}/payments/reconciliation'],
            ['POST', 'api/v1/schools/{school}/payment-gateway-accounts'],
        ];

        foreach ($expected as [$method, $uri]) {
            $this->assertTrue(collect($routes->getRoutes())->contains(fn ($route): bool => in_array($method, $route->methods(), true) && $route->uri() === $uri), $method.' '.$uri.' is not registered');
            $this->assertStringNotContainsString('#', $uri);
        }
    }

    public function test_finance_management_routes_cover_accounting_and_reporting_workflows(): void
    {
        $routes = Route::getRoutes();
        $expected = [
            ['GET', 'api/v1/schools/{school}/finance/accounts'],
            ['POST', 'api/v1/schools/{school}/finance/accounts'],
            ['GET', 'api/v1/schools/{school}/finance/journal-entries'],
            ['POST', 'api/v1/schools/{school}/finance/journal-entries'],
            ['POST', 'api/v1/schools/{school}/finance/journal-entries/{entry}/post'],
            ['POST', 'api/v1/schools/{school}/finance/journal-entries/{entry}/reverse'],
            ['GET', 'api/v1/schools/{school}/finance/expenses'],
            ['POST', 'api/v1/schools/{school}/finance/expenses'],
            ['GET', 'api/v1/schools/{school}/finance/income'],
            ['POST', 'api/v1/schools/{school}/finance/income'],
            ['GET', 'api/v1/schools/{school}/finance/budgets'],
            ['POST', 'api/v1/schools/{school}/finance/budgets'],
            ['GET', 'api/v1/schools/{school}/finance/general-ledger'],
            ['GET', 'api/v1/schools/{school}/finance/trial-balance'],
            ['GET', 'api/v1/schools/{school}/finance/profit-loss'],
            ['GET', 'api/v1/schools/{school}/finance/balance-sheet'],
            ['GET', 'api/v1/schools/{school}/finance/cash-flow'],
            ['GET', 'api/v1/schools/{school}/finance/bank-transactions'],
            ['POST', 'api/v1/schools/{school}/finance/bank-transactions'],
            ['GET', 'api/v1/schools/{school}/finance/bank-reconciliations'],
            ['POST', 'api/v1/schools/{school}/finance/periods/{period}/close'],
        ];

        foreach ($expected as [$method, $uri]) {
            $this->assertTrue(collect($routes->getRoutes())->contains(fn ($route): bool => in_array($method, $route->methods(), true) && $route->uri() === $uri), $method.' '.$uri.' is not registered');
            $this->assertStringNotContainsString('#', $uri);
        }
    }
}

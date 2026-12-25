<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class RouteOrganizationTest extends TestCase
{
    public function test_route_table_has_no_duplicate_method_and_uri_pairs(): void
    {
        $seen = [];

        foreach (RouteFacade::getRoutes() as $route) {
            /** @var Route $route */
            $key = implode('|', $route->methods()).' '.$route->uri();

            $this->assertArrayNotHasKey($key, $seen, "Duplicate route: {$key}");

            $seen[$key] = true;
        }
    }

    public function test_concrete_module_routes_win_over_workspace_fallbacks(): void
    {
        $matchedRoute = RouteFacade::getRoutes()->match(Request::create('/lms/courses', 'GET'));
        $platformRoute = RouteFacade::getRoutes()->match(Request::create('/schools/export', 'GET'));

        $this->assertSame('school-admin.lms.screen', $matchedRoute->getName());
        $this->assertSame('super-admin.schools.export', $platformRoute->getName());
    }

    public function test_finance_and_attendance_action_endpoints_are_registered(): void
    {
        foreach ([
            ['/api/v1/schools/1/payments/reconciliation/auto-match', 'POST', 'PaymentController'],
            ['/api/v1/schools/1/finance/reminders', 'POST', 'PaymentController'],
            ['/api/v1/attendance/reminders', 'POST', 'AttendanceManagementController'],
            ['/api/v1/attendance/notifications', 'POST', 'AttendanceManagementController'],
        ] as [$uri, $method, $controller]) {
            $route = RouteFacade::getRoutes()->match(Request::create($uri, $method));
            $this->assertStringContainsString($controller, $route->getActionName());
        }
    }
}

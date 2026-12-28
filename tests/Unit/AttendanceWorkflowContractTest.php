<?php

namespace Tests\Unit;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class AttendanceWorkflowContractTest extends TestCase
{
    public function test_attendance_detail_routes_are_scoped_and_authorized(): void
    {
        foreach ([
            'api/v1/attendance/students/{id}/history',
            'api/v1/attendance/notification-logs/{id}',
        ] as $uri) {
            $route = collect(RouteFacade::getRoutes()->getRoutes())
                ->first(fn (Route $candidate): bool => $candidate->uri() === $uri);

            $this->assertNotNull($route, "Missing route: {$uri}");
            $this->assertContains('GET', $route->methods());
            $this->assertContains('auth.token', $route->middleware());
            $this->assertContains('tenant.resolve', $route->middleware());
            $this->assertContains('tenant.member', $route->middleware());
            $this->assertContains('permission', $route->middleware());
            $this->assertContains('subscription.feature:attendance', $route->middleware());
        }
    }

    public function test_attendance_reports_are_available_to_the_shared_export_scheduler(): void
    {
        foreach (['school-admin.reports.screen', 'school-admin.reports.export'] as $name) {
            $route = collect(RouteFacade::getRoutes()->getRoutes())
                ->first(fn (Route $candidate): bool => $candidate->getName() === $name);

            $this->assertNotNull($route, "Missing route: {$name}");
            $this->assertStringContainsString('attendance-reports', (string) ($route->wheres['screen'] ?? ''));
        }
    }
}

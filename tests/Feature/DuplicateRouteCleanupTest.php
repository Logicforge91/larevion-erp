<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\Platform\SchoolManagementController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Phase 1 legacy cleanup: bare (non api/v1) duplicates of API routes registered
 * alongside api/v1/* were removed. The canonical api/v1 routes must remain and
 * named routes used by application code must keep working.
 */
class DuplicateRouteCleanupTest extends TestCase
{
    public function test_no_api_controller_is_routed_without_the_api_v1_prefix(): void
    {
        $bare = [];
        foreach (Route::getRoutes() as $route) {
            $action = $route->getAction('uses');
            if (! is_string($action)) {
                continue;
            }
            if (str_contains($action, 'Controllers\\Api\\') && ! str_starts_with($route->uri(), 'api/')) {
                $bare[] = $route->methods()[0].' '.$route->uri().' -> '.$action;
            }
        }

        $this->assertSame([], $bare, 'Bare duplicate API routes remain: '.implode(', ', $bare));
    }

    public function test_canonical_api_v1_routes_still_exist(): void
    {
        $uris = collect(Route::getRoutes())->map(fn ($route): string => $route->uri())->all();

        foreach ([
            'api/v1/assignments',
            'api/v1/courses',
            'api/v1/timetables',
            'api/v1/exams',
            'api/v1/students',
            'api/v1/auth/login',
            'api/v1/auth/verify-email/{id}/{hash}',
            'api/v1/admissions/applications/{id}/payment-arrangement',
            'api/v1/platform/schools',
            'api/v1/branches',
            'api/v1/roles',
        ] as $uri) {
            $this->assertContains($uri, $uris, "Missing canonical route {$uri}");
        }

        // 'students', 'branches' and 'roles' are legitimate web URIs now
        // (school-admin /students, platform /branches and /roles writes);
        // the Api-controller guard above covers the bare-duplicate intent.
        foreach (['assignments', 'auth/login', 'courses', 'exams'] as $uri) {
            $this->assertNotContains($uri, $uris, "Bare duplicate route {$uri} still registered");
        }
    }

    public function test_named_routes_used_by_application_code_survive_the_cleanup(): void
    {
        $this->assertTrue(Route::has('verification.verify'));
        $this->assertTrue(Route::has('api.v1.examinations.student-report-card-pdf'));
        $this->assertFalse(Route::has('examinations.student-report-card-pdf'));
    }

    public function test_unrouted_platform_dashboard_method_was_removed_with_its_bare_route(): void
    {
        $this->assertFalse(method_exists(SchoolManagementController::class, 'dashboard'));
    }
}

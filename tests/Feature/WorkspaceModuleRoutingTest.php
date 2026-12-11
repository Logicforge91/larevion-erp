<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Tests\TestCase;

class WorkspaceModuleRoutingTest extends TestCase
{
    public function test_school_workspace_routes_use_module_based_urls(): void
    {
        $expectedRoutes = [
            'school-admin.dashboard' => 'workspace',
            'school-admin.admissions.index' => 'workspace/modules/admissions',
            'school-admin.students.index' => 'workspace/modules/students',
            'school-admin.academics.index' => 'workspace/modules/academics',
            'school-admin.attendance.index' => 'workspace/modules/attendance',
            'school-admin.timetable.index' => 'workspace/modules/timetable',
            'school-admin.examinations.index' => 'workspace/modules/examinations',
            'school-admin.finance.index' => 'workspace/modules/finance',
            'school-admin.documents.index' => 'workspace/modules/documents',
            'school-admin.operations.index' => 'workspace/modules/{module}',
        ];

        foreach ($expectedRoutes as $name => $uri) {
            $route = $this->app['router']->getRoutes()->getByName($name);

            $this->assertNotNull($route, $name.' should be registered.');
            $this->assertSame($uri, $route->uri(), $name.' should use the workspace URL.');
        }
    }

    public function test_versioned_report_card_pdf_route_has_the_name_used_by_portals(): void
    {
        $route = $this->app['router']->getRoutes()->getByName('api.v1.examinations.student-report-card-pdf');

        $this->assertNotNull($route);
        $this->assertSame('api/v1/students/{id}/report-cards/{reportCard}/pdf', $route->uri());
        $this->assertSame(
            '/api/v1/students/12/report-cards/34/pdf',
            route('api.v1.examinations.student-report-card-pdf', ['id' => 12, 'reportCard' => 34], false),
        );
    }

    public function test_workspace_module_routes_require_module_permission_middleware(): void
    {
        $workspaceModuleRoutes = collect($this->app['router']->getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'workspace/modules/'));

        $this->assertNotEmpty($workspaceModuleRoutes);

        $workspaceModuleRoutes->each(function (Route $route): void {
            $this->assertTrue(
                collect($route->middleware())->contains(fn (string $middleware): bool => str_starts_with($middleware, 'module.permission')),
                $route->getName().' should be module protected.',
            );
        });
    }

    public function test_workspace_crud_routes_are_registered_and_module_protected(): void
    {
        $expectedRoutes = [
            'school-admin.users.store' => ['POST', 'workspace/modules/settings/users'],
            'school-admin.branches.store' => ['POST', 'workspace/modules/settings/branches'],
            'school-admin.branches.update' => ['PATCH', 'workspace/modules/settings/branches/{branch}'],
            'school-admin.branches.destroy' => ['DELETE', 'workspace/modules/settings/branches/{branch}'],
            'school-admin.departments.store' => ['POST', 'workspace/modules/hr/departments'],
            'school-admin.departments.update' => ['PATCH', 'workspace/modules/hr/departments/{department}'],
            'school-admin.departments.destroy' => ['DELETE', 'workspace/modules/hr/departments/{department}'],
            'school-admin.school-profile.update' => ['PATCH', 'workspace/modules/settings/profile'],
            'school-admin.branding.update' => ['POST', 'workspace/modules/settings/branding'],
            'school-admin.settings.update' => ['PATCH', 'workspace/modules/settings/{screen}'],
            'school-admin.users.status' => ['PATCH', 'workspace/modules/settings/users/{user}'],
            'school-admin.roles.store' => ['POST', 'workspace/modules/settings/roles'],
            'school-admin.roles.permissions' => ['PUT', 'workspace/modules/settings/roles/{role}/permissions'],
            'school-admin.users.roles' => ['PUT', 'workspace/modules/settings/users/{user}/roles'],
        ];

        foreach ($expectedRoutes as $name => [$method, $uri]) {
            $route = $this->app['router']->getRoutes()->getByName($name);

            $this->assertNotNull($route, $name.' should be registered.');
            $this->assertSame($uri, $route->uri(), $name.' should use the workspace URL.');
            $this->assertContains($method, $route->methods(), $name.' should accept '.$method.'.');
            $this->assertTrue(
                collect($route->middleware())->contains(fn (string $middleware): bool => str_starts_with($middleware, 'module.permission')),
                $name.' should be module protected.',
            );
        }
    }

    public function test_school_admin_module_routes_do_not_keep_the_legacy_path(): void
    {
        $schoolAdminRoutes = collect($this->app['router']->getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with((string) $route->getName(), 'school-admin.'))
            ->reject(fn (Route $route): bool => in_array($route->getName(), ['school-admin.login', 'school-admin.login.store', 'school-admin.register', 'school-admin.register.store'], true));

        $schoolAdminRoutes->each(function (Route $route): void {
            $this->assertTrue(
                $route->uri() === 'workspace' || str_starts_with($route->uri(), 'workspace/modules/'),
                $route->getName().' should not use the legacy school-admin path.',
            );
        });
    }

    public function test_each_role_workspace_uses_its_module_prefix(): void
    {
        $expectedRoutes = [
            'platform.home' => 'platform',
            'school-admin.dashboard' => 'workspace',
            'principal.portal' => 'principal',
            'teacher.portal' => 'teacher',
            'student.portal' => 'student',
            'parent.portal' => 'parent',
            'accountant.portal' => 'accountant',
            'hr.portal' => 'hr',
            'vendor.dashboard' => 'vendor',
        ];

        foreach ($expectedRoutes as $name => $uri) {
            $route = $this->app['router']->getRoutes()->getByName($name);

            $this->assertNotNull($route, $name.' should be registered.');
            $this->assertSame($uri, $route->uri(), $name.' should use its module prefix.');
        }
    }

    public function test_role_login_urls_are_dedicated_and_module_routes_are_not_duplicated(): void
    {
        $loginRoutes = [
            'super-admin' => 'super-admin/login',
            'school-admin' => 'school-admin/login',
            'student' => 'student/login',
            'teacher' => 'teacher/login',
            'parent' => 'parent/login',
            'principal' => 'principal/login',
            'accountant' => 'accountant/login',
            'hr' => 'hr/login',
            'vendor' => 'vendor/login',
        ];

        foreach ($loginRoutes as $module => $uri) {
            $routeName = $module.'.login';
            $route = $this->app['router']->getRoutes()->getByName($routeName);

            $this->assertNotNull($route, $routeName.' should have a dedicated login route.');
            $this->assertSame($uri, $route->uri());
        }

        $this->assertNull($this->app['router']->getRoutes()->getByName('module.login'));
        $this->assertNull($this->app['router']->getRoutes()->getByName('module.register'));
    }

    public function test_role_workspaces_have_exclusive_role_middleware(): void
    {
        $workspaceRoles = [
            'student.portal' => 'student',
            'teacher.portal' => 'teacher',
            'parent.portal' => 'parent',
            'principal.portal' => 'principal',
            'accountant.portal' => 'accountant',
            'hr.portal' => 'hr',
            'vendor.dashboard' => 'vendor',
        ];

        foreach ($workspaceRoles as $name => $role) {
            $route = $this->app['router']->getRoutes()->getByName($name);
            $middleware = collect($route?->middleware() ?? []);

            $this->assertTrue($middleware->contains('role:'.$role), $name.' should require the '.$role.' role.');
            $this->assertFalse(
                $middleware->contains(fn (string $item): bool => str_starts_with($item, 'role:') && $item !== 'role:'.$role),
                $name.' should not accept another role workspace.',
            );
        }
    }
}

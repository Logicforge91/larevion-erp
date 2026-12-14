<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Phase 4 legacy removal: deprecated controllers, routes, services,
 * views and navigation keys must stay gone while the canonical
 * boundaries (/login, /register, /dashboard, api/v1) keep working.
 * The flag-gated compatibility layer (config/legacy.php) is off by
 * default; flipping it on in staging is how telemetry was collected.
 */
class LegacyRemovalTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> */
    private function deprecatedRouteNames(): array
    {
        return [
            ...config('legacy.deprecated_route_names', []),
            'super-admin.login', 'super-admin.register',
            'school-admin.login', 'school-admin.register',
            'school-owner.login',
            'principal.login', 'principal.register',
            'teacher.login', 'teacher.register', 'teacher.login.store', 'teacher.register.store',
            'student.login', 'student.register',
            'parent.login', 'parent.register',
            'accountant.login', 'accountant.register',
            'hr.login', 'hr.register',
            'librarian.login',
            'transport-manager.login',
            'vendor.login', 'vendor.register', 'vendor.register.store',
        ];
    }

    public function test_no_route_points_to_a_deprecated_controller(): void
    {
        $deprecated = config('legacy.deprecated_classes', []);
        $this->assertNotEmpty($deprecated);

        foreach (Route::getRoutes() as $route) {
            $action = $route->getAction('uses');
            if (! is_string($action)) {
                continue;
            }
            foreach ($deprecated as $class) {
                $this->assertStringStartsNotWith($class, $action, "Route {$route->uri()} still points at deprecated {$class}");
            }
        }
    }

    public function test_deprecated_route_names_are_not_registered(): void
    {
        $this->assertFalse((bool) config('legacy.compatibility_redirects', false), 'Compatibility redirects must ship disabled.');

        foreach ($this->deprecatedRouteNames() as $name) {
            $this->assertFalse(Route::has($name), "Deprecated route name {$name} is still registered");
        }

        foreach (['login', 'register', 'register.store', 'dashboard', 'dashboard.workspace', 'vendor.dashboard'] as $name) {
            $this->assertTrue(Route::has($name), "Canonical route {$name} missing");
        }
    }

    public function test_deprecated_classes_and_views_are_removed(): void
    {
        foreach (config('legacy.deprecated_classes', []) as $class) {
            // Assert on the source file rather than class_exists(): a stale
            // optimized classmap would still try to include the deleted file.
            $relative = str($class)->after('App\\')->replace('\\', DIRECTORY_SEPARATOR)->append('.php');

            $this->assertFileDoesNotExist(app_path((string) $relative), "Deprecated class {$class} still exists");
        }

        $this->assertFileDoesNotExist(resource_path('views/ui-kit.blade.php'));
    }

    public function test_edunexa_config_has_no_deprecated_navigation_keys(): void
    {
        $workspaces = [
            ...array_values(config('edunexa.workspaces', [])),
            config('edunexa.vendor_workspace'),
        ];

        foreach ($workspaces as $workspace) {
            $this->assertIsArray($workspace);
            $this->assertArrayNotHasKey('legacy_login', $workspace);
            $this->assertArrayNotHasKey('legacy_home', $workspace);
        }

        $this->assertSame('dashboard', config('edunexa.workspaces.platform.home_route'));
    }

    public function test_no_blade_view_references_deprecated_routes_or_keys(): void
    {
        $needles = ["'school-admin.dashboard'", "'platform.home'", "'legacy_login'", "'legacy_home'", 'legacy_home', 'legacy_login'];

        $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
        foreach ($views as $file) {
            if ($file->isDir() || ! str_ends_with($file->getPathname(), '.blade.php')) {
                continue;
            }
            $contents = (string) file_get_contents($file->getPathname());
            foreach ($needles as $needle) {
                $this->assertStringNotContainsString($needle, $contents, "{$file->getPathname()} still references {$needle}");
            }
        }
    }

    public function test_no_javascript_imports_deprecated_bundles(): void
    {
        $needles = ['LegacyAuth', 'VendorAuth', 'UiKitController', 'ui-kit.blade'];

        $sources = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('js')));
        foreach ($sources as $file) {
            if ($file->isDir() || ! str_ends_with($file->getPathname(), '.js')) {
                continue;
            }
            $contents = (string) file_get_contents($file->getPathname());
            foreach ($needles as $needle) {
                $this->assertStringNotContainsString($needle, $contents, "{$file->getPathname()} still imports {$needle}");
            }
        }

        $vite = (string) file_get_contents(base_path('vite.config.js'));
        foreach ($needles as $needle) {
            $this->assertStringNotContainsString($needle, $vite);
        }
    }

    public function test_deprecated_urls_404_and_canonical_urls_work(): void
    {
        foreach (['/teacher/login', '/student/register', '/vendor/login', '/vendor/register', '/accountant/login', '/ui-kit'] as $uri) {
            $this->get($uri)->assertNotFound();
        }

        $this->get('/login')->assertOk();
        $this->get('/register?module=vendor')
            ->assertOk()
            ->assertSee('Business name', false);
    }

    public function test_menu_items_do_not_use_deprecated_route_names(): void
    {
        $routes = DB::table('workspace_menu_items')->pluck('route')->unique();

        foreach ($routes as $routeName) {
            $this->assertNotContains((string) $routeName, $this->deprecatedRouteNames());
            $this->assertTrue(Route::has((string) $routeName), "Menu item targets missing route {$routeName}");
        }
    }
}

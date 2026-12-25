<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LegacyRouteOptimizationTest extends TestCase
{
    public function test_legacy_post_login_routes_are_not_shadowed_by_get_routes(): void
    {
        config(['legacy.compatibility_redirects' => true]);

        require base_path('routes/web/auth/legacy.php');

        $postRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => $route->uri() === 'teacher/login')
            ->filter(fn ($route): bool => in_array('POST', $route->methods(), true));

        $this->assertCount(1, $postRoutes);
        $this->assertSame('teacher.login.store', $postRoutes->first()->getName());
        $this->assertContains('throttle:login', $postRoutes->first()->middleware());
    }
}

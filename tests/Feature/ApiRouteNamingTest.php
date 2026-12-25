<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiRouteNamingTest extends TestCase
{
    public function test_every_versioned_api_route_has_a_name(): void
    {
        $unnamedRoutes = collect(Route::getRoutes())
            ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/v1/'))
            ->filter(fn ($route): bool => $route->getName() === null)
            ->map(fn ($route): string => implode('|', $route->methods()).' '.$route->uri())
            ->values()
            ->all();

        self::assertSame([], $unnamedRoutes);
    }

    public function test_unnamed_api_routes_use_the_versioned_auto_naming_convention(): void
    {
        self::assertTrue(Route::has('api.v1.auto.assignments.by-id.submit.post'));
        self::assertTrue(Route::has('api.v1.auto.communication.dashboard.get'));
    }
}

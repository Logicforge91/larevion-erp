<?php

namespace Tests\Unit;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class RouteSecurityContractTest extends TestCase
{
    public function test_api_routes_use_the_api_middleware_group(): void
    {
        $apiRoutes = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/'));

        $this->assertNotEmpty($apiRoutes);

        $apiRoutes->each(function (Route $route): void {
            $this->assertContains('api', $route->middleware(), $this->routeDescription($route));
        });
    }

    public function test_non_public_api_routes_require_token_authentication(): void
    {
        $apiRoutes = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/'))
            ->reject(fn (Route $route): bool => $this->isPublicApiRoute($route));

        $this->assertNotEmpty($apiRoutes);

        $apiRoutes->each(function (Route $route): void {
            $this->assertContains('auth.token', $route->middleware(), $this->routeDescription($route));
        });
    }

    public function test_public_state_changing_api_routes_are_rate_limited(): void
    {
        $publicMutationRoutes = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/'))
            ->filter(fn (Route $route): bool => $this->isPublicApiRoute($route))
            ->filter(fn (Route $route): bool => collect($route->methods())->contains(fn (string $method): bool => ! in_array($method, ['GET', 'HEAD'], true)));

        $this->assertNotEmpty($publicMutationRoutes);

        $publicMutationRoutes->each(function (Route $route): void {
            $this->assertTrue(
                collect($route->middleware())->contains(fn (string $middleware): bool => str_starts_with($middleware, 'throttle:')),
                $this->routeDescription($route),
            );
        });
    }

    public function test_public_api_surface_is_explicitly_allowlisted(): void
    {
        $publicRoutes = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/'))
            ->filter(fn (Route $route): bool => $this->isPublicApiRoute($route));

        $this->assertCount(11, $publicRoutes, 'A new public API route requires an explicit security review and allowlist update.');
    }

    private function isPublicApiRoute(Route $route): bool
    {
        $uri = $route->uri();
        $methods = $route->methods();

        if ($uri === 'api/v1/subscription-plans' && in_array('GET', $methods, true)) {
            return true;
        }

        if ($uri === 'api/v1/platform/schools' && in_array('POST', $methods, true)) {
            return true;
        }

        if ($uri === 'api/v1/certificates/{code}/verify') {
            return true;
        }

        if ($uri === 'api/v1/payments/webhooks/{provider}') {
            return true;
        }

        return in_array($uri, [
            'api/v1/auth/register',
            'api/v1/auth/login',
            'api/v1/auth/forgot-password',
            'api/v1/auth/reset-password',
            'api/v1/auth/verify-otp',
            'api/v1/auth/mfa/verify',
            'api/v1/auth/verify-email/{id}/{hash}',
        ], true);
    }

    private function routeDescription(Route $route): string
    {
        return implode('|', $route->methods()).' '.$route->uri();
    }
}

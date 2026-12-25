<?php

namespace App\Support;

use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;

final class ApiRouteNameStandardizer
{
    /**
     * Assign deterministic names to API routes that do not have an explicit name.
     */
    public static function apply(RouteCollection $routes): void
    {
        foreach ($routes as $route) {
            if (! $route instanceof Route || ! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }

            if ($route->getName() !== null) {
                continue;
            }

            $route->name(self::nameFor($route));
        }
    }

    private static function nameFor(Route $route): string
    {
        $path = trim($route->uri(), '/');
        $path = preg_replace('#^api/v1/?#', '', $path) ?? $path;
        $path = preg_replace_callback(
            '/\{([^}]+)\}/',
            static fn (array $match): string => 'by-'.$match[1],
            $path,
        ) ?? $path;
        $path = str_replace('/', '.', $path);
        $method = strtolower(self::primaryMethod($route));

        return 'api.v1.auto.'.$path.'.'.$method;
    }

    private static function primaryMethod(Route $route): string
    {
        foreach ($route->methods() as $method) {
            if ($method !== 'HEAD') {
                return $method;
            }
        }

        return 'GET';
    }
}

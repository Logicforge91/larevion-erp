<?php

namespace App\Support;

use App\Models\RoutePermissionRequirement;
use Illuminate\Routing\Route;

class RoutePermissions
{
    public static function endpoint(Route $route): string
    {
        return $route->methods()[0].' '.$route->uri();
    }

    /**
     * @param  list<string>  $endpoints
     * @return array<string, list<string>>
     */
    public static function requirements(array $endpoints): array
    {
        return RoutePermissionRequirement::query()
            ->with('permission:id,name')
            ->whereIn('endpoint', array_unique($endpoints))
            ->get()
            ->mapToGroups(fn (RoutePermissionRequirement $requirement): array => [$requirement->endpoint => $requirement->permission?->name])
            ->toArray();
    }
}

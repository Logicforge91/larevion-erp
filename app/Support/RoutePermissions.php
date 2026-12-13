<?php

namespace App\Support;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;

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
        return DB::table('route_permission_requirements')
            ->join('permissions', 'permissions.id', '=', 'route_permission_requirements.permission_id')
            ->whereIn('endpoint', array_unique($endpoints))
            ->get(['endpoint', 'permissions.name'])
            ->mapToGroups(fn (object $row): array => [$row->endpoint => $row->name])
            ->toArray();
    }
}

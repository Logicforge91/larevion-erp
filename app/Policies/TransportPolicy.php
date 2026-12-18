<?php

namespace App\Policies;

use App\Models\RouteStop;
use App\Models\StudentTransportAllocation;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\PermissionService;
use Illuminate\Database\Eloquent\Model;

class TransportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Model $resource): bool
    {
        return $this->sameSchool($user, $resource);
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, Model $resource): bool
    {
        return $this->sameSchool($user, $resource);
    }

    public function delete(User $user, Model $resource): bool
    {
        return $this->sameSchool($user, $resource);
    }

    private function sameSchool(User $user, Model $resource): bool
    {
        if (! $this->isTransportResource($resource)) {
            return false;
        }

        return $user->is_active && (
            app(PermissionService::class)->hasPlatformAccess($user)
            || (int) $user->school_id === (int) $resource->school_id
        );
    }

    private function isTransportResource(Model $resource): bool
    {
        return $resource instanceof Vehicle
            || $resource instanceof TransportDriver
            || $resource instanceof TransportRoute
            || $resource instanceof RouteStop
            || $resource instanceof StudentTransportAllocation
            || $resource instanceof VehicleMaintenance;
    }
}

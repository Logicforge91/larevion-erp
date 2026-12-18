<?php

namespace App\Support;

use App\Models\RouteStop;
use App\Models\School;
use App\Models\StudentTransportAllocation;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\PermissionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

final class TransportWorkspace
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
        private readonly TenantContext $tenant,
        private readonly PermissionService $permissions,
    ) {}

    public function schoolFor(Request $request): School
    {
        if ($this->isApiRequest($request)) {
            return $this->apiSchool($request);
        }

        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using transport.');

        return $school;
    }

    public function canAccess(User $user, School $school): bool
    {
        return $this->permissions->hasPlatformAccess($user)
            || (int) $user->school_id === (int) $school->getKey();
    }

    public function vehicle(School $school, int $id, string $ability = 'view'): Vehicle
    {
        return $this->authorized($this->forSchool(Vehicle::class, $school, $id), $ability);
    }

    public function driver(School $school, int $id, string $ability = 'view'): TransportDriver
    {
        return $this->authorized($this->forSchool(TransportDriver::class, $school, $id), $ability);
    }

    public function route(School $school, int $id, string $ability = 'view'): TransportRoute
    {
        return $this->authorized($this->forSchool(TransportRoute::class, $school, $id), $ability);
    }

    public function stop(School $school, int $id, string $ability = 'view'): RouteStop
    {
        return $this->authorized($this->forSchool(RouteStop::class, $school, $id), $ability);
    }

    public function allocation(School $school, int $id, string $ability = 'view'): StudentTransportAllocation
    {
        return $this->authorized($this->forSchool(StudentTransportAllocation::class, $school, $id), $ability);
    }

    public function maintenance(School $school, int $id, string $ability = 'view'): VehicleMaintenance
    {
        return $this->authorized($this->forSchool(VehicleMaintenance::class, $school, $id), $ability);
    }

    private function apiSchool(Request $request): School
    {
        $tenant = $this->tenant->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }

        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage transport.');

        return $tenant->schools()->firstOrFail();
    }

    private function isApiRequest(Request $request): bool
    {
        return str_starts_with($request->path(), 'api/v1/transport');
    }

    private function forSchool(string $modelClass, School $school, int $id): Model
    {
        return $modelClass::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function authorized(Model $model, string $ability): mixed
    {
        $user = Auth::user();
        abort_unless($user, 401, 'Authentication is required.');
        Gate::forUser($user)->authorize($ability, $model);

        return $model;
    }
}

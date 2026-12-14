<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Transport;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Domain\Transport\Entities\Route;
use App\Domain\Transport\Repositories\RouteRepository;
use App\Domain\Transport\ValueObjects\RouteId;
use App\Domain\Transport\ValueObjects\RouteStatus;
use App\Infrastructure\Persistence\EloquentRepository;
use App\Models\TransportRoute;
use Illuminate\Database\Eloquent\Model;

class EloquentRouteRepository extends EloquentRepository implements RouteRepository
{
    public function __construct()
    {
        parent::__construct(TransportRoute::class);
    }

    public function findById(RouteId $id): ?Route
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(RouteId $id): Route
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(Route::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByRouteNumber(string $tenantId, string $routeNumber): ?Route
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('route_number', $routeNumber)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return Route[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('route_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Route[]
     */
    public function findByStatus(string $tenantId, RouteStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->orderBy('route_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Route[]
     */
    public function findActiveRoutes(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', RouteStatus::ACTIVE)
            ->orderBy('route_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Route[]
     */
    public function findByVehicle(string $vehicleId): array
    {
        return $this->modelClass::where('vehicle_id', $vehicleId)
            ->orderBy('route_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Route $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->route_number = $entity->route_number;
        $model->route_name = $entity->route_name;
        $model->description = $entity->description;
        $model->start_location = $entity->start_location;
        $model->end_location = $entity->end_location;
        $model->distance_km = $entity->distance_km;
        $model->estimated_time_minutes = $entity->estimated_time_minutes;
        $model->vehicle_id = $entity->vehicle_id;
        $model->driver_id = $entity->driver_id;
        $model->status = $entity->status->value;
        $model->morning_start_time = $entity->morning_start_time;
        $model->evening_start_time = $entity->evening_start_time;
        $model->stops = $entity->stops;
        $model->total_students = $entity->total_students;
        $model->monthly_charge = $entity->monthly_charge;

        return $model;
    }

    protected function toEntity(Model $model): Route
    {
        $route = new Route([
            'id' => new RouteId($model->id),
            'tenant_id' => $model->tenant_id,
            'route_number' => $model->route_number,
            'route_name' => $model->route_name,
            'description' => $model->description,
            'start_location' => $model->start_location,
            'end_location' => $model->end_location,
            'distance_km' => $model->distance_km,
            'estimated_time_minutes' => $model->estimated_time_minutes,
            'vehicle_id' => $model->vehicle_id,
            'driver_id' => $model->driver_id,
            'status' => new RouteStatus($model->status),
            'morning_start_time' => $model->morning_start_time,
            'evening_start_time' => $model->evening_start_time,
            'stops' => $model->stops ?? [],
            'total_students' => $model->total_students,
            'monthly_charge' => $model->monthly_charge,
        ]);
        $route->setRawAttributes($model->getAttributes(), true);

        return $route;
    }
}

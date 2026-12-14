<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Transport;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Domain\Transport\Entities\Vehicle;
use App\Domain\Transport\Repositories\VehicleRepository;
use App\Domain\Transport\ValueObjects\VehicleId;
use App\Domain\Transport\ValueObjects\VehicleStatus;
use App\Domain\Transport\ValueObjects\VehicleType;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentVehicleRepository extends EloquentRepository implements VehicleRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Vehicle::class);
    }

    public function findById(VehicleId $id): ?Vehicle
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(VehicleId $id): Vehicle
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(Vehicle::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByRegistrationNumber(string $tenantId, string $registrationNumber): ?Vehicle
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('registration_number', $registrationNumber)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return Vehicle[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('vehicle_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Vehicle[]
     */
    public function findByStatus(string $tenantId, VehicleStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->orderBy('vehicle_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Vehicle[]
     */
    public function findByType(string $tenantId, VehicleType $type): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('type', $type->value)
            ->orderBy('vehicle_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Vehicle[]
     */
    public function findActiveVehicles(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', VehicleStatus::ACTIVE)
            ->orderBy('vehicle_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Vehicle $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->registration_number = $entity->registration_number;
        $model->vehicle_number = $entity->vehicle_number;
        $model->model = $entity->model;
        $model->manufacturer = $entity->manufacturer;
        $model->year = $entity->year;
        $model->type = $entity->type->value;
        $model->seating_capacity = $entity->seating_capacity;
        $model->fuel_type = $entity->fuel_type;
        $model->mileage = $entity->mileage;
        $model->status = $entity->status->value;
        $model->insurance_expiry_date = $entity->insurance_expiry_date;
        $model->fitness_expiry_date = $entity->fitness_expiry_date;
        $model->permit_expiry_date = $entity->permit_expiry_date;
        $model->pollution_certificate_expiry = $entity->pollution_certificate_expiry;
        $model->driver_id = $entity->driver_id;
        $model->driver_name = $entity->driver_name;
        $model->driver_phone = $entity->driver_phone;
        $model->conductor_id = $entity->conductor_id;
        $model->conductor_name = $entity->conductor_name;
        $model->conductor_phone = $entity->conductor_phone;
        $model->has_gps = $entity->has_gps;
        $model->has_ac = $entity->has_ac;
        $model->description = $entity->description;

        return $model;
    }

    protected function toEntity(Model $model): Vehicle
    {
        $vehicle = new Vehicle([
            'id' => new VehicleId($model->id),
            'tenant_id' => $model->tenant_id,
            'registration_number' => $model->registration_number,
            'vehicle_number' => $model->vehicle_number,
            'model' => $model->model,
            'manufacturer' => $model->manufacturer,
            'year' => $model->year,
            'type' => new VehicleType($model->type),
            'seating_capacity' => $model->seating_capacity,
            'fuel_type' => $model->fuel_type,
            'mileage' => $model->mileage,
            'status' => new VehicleStatus($model->status),
            'insurance_expiry_date' => $model->insurance_expiry_date,
            'fitness_expiry_date' => $model->fitness_expiry_date,
            'permit_expiry_date' => $model->permit_expiry_date,
            'pollution_certificate_expiry' => $model->pollution_certificate_expiry,
            'driver_id' => $model->driver_id,
            'driver_name' => $model->driver_name,
            'driver_phone' => $model->driver_phone,
            'conductor_id' => $model->conductor_id,
            'conductor_name' => $model->conductor_name,
            'conductor_phone' => $model->conductor_phone,
            'has_gps' => $model->has_gps,
            'has_ac' => $model->has_ac,
            'description' => $model->description,
        ]);
        $vehicle->setRawAttributes($model->getAttributes(), true);

        return $vehicle;
    }
}

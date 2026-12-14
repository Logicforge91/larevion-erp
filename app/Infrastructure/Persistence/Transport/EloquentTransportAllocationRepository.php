<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Transport;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Domain\Transport\Entities\TransportAllocation;
use App\Domain\Transport\Repositories\TransportAllocationRepository;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentTransportAllocationRepository extends EloquentRepository implements TransportAllocationRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\TransportAllocation::class);
    }

    public function findById(string $id): ?TransportAllocation
    {
        $model = $this->modelClass::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(string $id): TransportAllocation
    {
        $model = $this->modelClass::find($id);
        if (! $model) {
            throw new EntityNotFoundException(TransportAllocation::class, $id);
        }

        return $this->toEntity($model);
    }

    public function findByStudent(string $studentId): ?TransportAllocation
    {
        $model = $this->modelClass::where('student_id', $studentId)
            ->where('is_active', true)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return TransportAllocation[]
     */
    public function findByRoute(string $routeId): array
    {
        return $this->modelClass::where('route_id', $routeId)
            ->orderBy('student_name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return TransportAllocation[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('student_name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return TransportAllocation[]
     */
    public function findActiveByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('student_name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return TransportAllocation[]
     */
    public function findActiveByRoute(string $routeId): array
    {
        return $this->modelClass::where('route_id', $routeId)
            ->where('is_active', true)
            ->orderBy('student_name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var TransportAllocation $entity */
        $model = $this->modelClass::find($entity->id) ?? new $this->modelClass;
        $model->id = $entity->id;
        $model->tenant_id = $entity->tenant_id;
        $model->student_id = $entity->student_id;
        $model->student_name = $entity->student_name;
        $model->route_id = $entity->route_id;
        $model->route_name = $entity->route_name;
        $model->pickup_point = $entity->pickup_point;
        $model->pickup_time = $entity->pickup_time;
        $model->drop_point = $entity->drop_point;
        $model->drop_time = $entity->drop_time;
        $model->allocation_start_date = $entity->allocation_start_date;
        $model->allocation_end_date = $entity->allocation_end_date;
        $model->monthly_charge = $entity->monthly_charge;
        $model->is_active = $entity->is_active;
        $model->guardian_contacts = $entity->guardian_contacts;

        return $model;
    }

    protected function toEntity(Model $model): TransportAllocation
    {
        $allocation = new TransportAllocation([
            'id' => $model->id,
            'tenant_id' => $model->tenant_id,
            'student_id' => $model->student_id,
            'student_name' => $model->student_name,
            'route_id' => $model->route_id,
            'route_name' => $model->route_name,
            'pickup_point' => $model->pickup_point,
            'pickup_time' => $model->pickup_time,
            'drop_point' => $model->drop_point,
            'drop_time' => $model->drop_time,
            'allocation_start_date' => $model->allocation_start_date,
            'allocation_end_date' => $model->allocation_end_date,
            'monthly_charge' => $model->monthly_charge,
            'is_active' => $model->is_active,
            'guardian_contacts' => $model->guardian_contacts ?? [],
        ]);
        $allocation->setRawAttributes($model->getAttributes(), true);

        return $allocation;
    }
}

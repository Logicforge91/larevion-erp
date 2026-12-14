<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Hostel;

use App\Domain\Hostel\Entities\Hostel;
use App\Domain\Hostel\Repositories\HostelRepository;
use App\Domain\Hostel\ValueObjects\HostelId;
use App\Domain\Hostel\ValueObjects\HostelType;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentHostelRepository extends EloquentRepository implements HostelRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Hostel::class);
    }

    public function findById(HostelId $id): ?Hostel
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(HostelId $id): Hostel
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(Hostel::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByCode(string $tenantId, string $code): ?Hostel
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return Hostel[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Hostel[]
     */
    public function findActiveHostels(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Hostel[]
     */
    public function findByType(string $tenantId, HostelType $type): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('type', $type->value)
            ->orderBy('name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findByWarden(string $wardenId): ?Hostel
    {
        $model = $this->modelClass::where('warden_id', $wardenId)->first();

        return $model ? $this->toEntity($model) : null;
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Hostel $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->name = $entity->name;
        $model->code = $entity->code;
        $model->description = $entity->description;
        $model->type = $entity->type->value;
        $model->address = $entity->address;
        $model->warden_id = $entity->warden_id;
        $model->warden_name = $entity->warden_name;
        $model->warden_phone = $entity->warden_phone;
        $model->warden_email = $entity->warden_email;
        $model->total_rooms = $entity->total_rooms;
        $model->total_beds = $entity->total_beds;
        $model->occupied_beds = $entity->occupied_beds;
        $model->available_beds = $entity->available_beds;
        $model->is_active = $entity->is_active;
        $model->facilities = $entity->facilities;
        $model->building_name = $entity->building_name;
        $model->floors = $entity->floors;

        return $model;
    }

    protected function toEntity(Model $model): Hostel
    {
        $hostel = new Hostel([
            'id' => new HostelId($model->id),
            'tenant_id' => $model->tenant_id,
            'name' => $model->name,
            'code' => $model->code,
            'description' => $model->description,
            'type' => new HostelType($model->type),
            'address' => $model->address,
            'warden_id' => $model->warden_id,
            'warden_name' => $model->warden_name,
            'warden_phone' => $model->warden_phone,
            'warden_email' => $model->warden_email,
            'total_rooms' => $model->total_rooms,
            'total_beds' => $model->total_beds,
            'occupied_beds' => $model->occupied_beds,
            'available_beds' => $model->available_beds,
            'is_active' => $model->is_active,
            'facilities' => $model->facilities ?? [],
            'building_name' => $model->building_name,
            'floors' => $model->floors,
        ]);
        $hostel->setRawAttributes($model->getAttributes(), true);

        return $hostel;
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Hostel;

use App\Domain\Hostel\Entities\Room;
use App\Domain\Hostel\Repositories\RoomRepository;
use App\Domain\Hostel\ValueObjects\RoomId;
use App\Domain\Hostel\ValueObjects\RoomStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use App\Models\HostelRoom;
use Illuminate\Database\Eloquent\Model;

class EloquentRoomRepository extends EloquentRepository implements RoomRepository
{
    public function __construct()
    {
        parent::__construct(HostelRoom::class);
    }

    public function findById(RoomId $id): ?Room
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(RoomId $id): Room
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(Room::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByRoomNumber(string $hostelId, string $roomNumber): ?Room
    {
        $model = $this->modelClass::where('hostel_id', $hostelId)
            ->where('room_number', $roomNumber)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return Room[]
     */
    public function findByHostel(string $hostelId): array
    {
        return $this->modelClass::where('hostel_id', $hostelId)
            ->orderBy('room_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Room[]
     */
    public function findByStatus(string $tenantId, RoomStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->orderBy('room_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Room[]
     */
    public function findAvailableRooms(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', RoomStatus::AVAILABLE)
            ->orWhere('status', RoomStatus::PARTIALLY_OCCUPIED)
            ->where('available_beds', '>', 0)
            ->orderBy('room_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Room[]
     */
    public function findByFloor(string $hostelId, int $floor): array
    {
        return $this->modelClass::where('hostel_id', $hostelId)
            ->where('floor', $floor)
            ->orderBy('room_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Room $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->hostel_id = $entity->hostel_id;
        $model->room_number = $entity->room_number;
        $model->room_name = $entity->room_name;
        $model->floor = $entity->floor;
        $model->total_beds = $entity->total_beds;
        $model->occupied_beds = $entity->occupied_beds;
        $model->available_beds = $entity->available_beds;
        $model->status = $entity->status->value;
        $model->monthly_charge = $entity->monthly_charge;
        $model->room_type = $entity->room_type;
        $model->has_attached_bathroom = $entity->has_attached_bathroom;
        $model->has_ac = $entity->has_ac;
        $model->amenities = $entity->amenities;
        $model->description = $entity->description;

        return $model;
    }

    protected function toEntity(Model $model): Room
    {
        $room = new Room([
            'id' => new RoomId($model->id),
            'tenant_id' => $model->tenant_id,
            'hostel_id' => $model->hostel_id,
            'room_number' => $model->room_number,
            'room_name' => $model->room_name,
            'floor' => $model->floor,
            'total_beds' => $model->total_beds,
            'occupied_beds' => $model->occupied_beds,
            'available_beds' => $model->available_beds,
            'status' => new RoomStatus($model->status),
            'monthly_charge' => $model->monthly_charge,
            'room_type' => $model->room_type,
            'has_attached_bathroom' => $model->has_attached_bathroom,
            'has_ac' => $model->has_ac,
            'amenities' => $model->amenities ?? [],
            'description' => $model->description,
        ]);
        $room->setRawAttributes($model->getAttributes(), true);

        return $room;
    }
}

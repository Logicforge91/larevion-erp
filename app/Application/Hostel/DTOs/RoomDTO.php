<?php

declare(strict_types=1);

namespace App\Application\Hostel\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Hostel\Entities\Room;

final class RoomDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $hostelId,
        public readonly string $roomNumber,
        public readonly string $roomName,
        public readonly int $floor,
        public readonly int $totalBeds,
        public readonly int $occupiedBeds,
        public readonly int $availableBeds,
        public readonly string $status,
        public readonly int $monthlyCharge,
        public readonly ?string $roomType,
        public readonly bool $hasAttachedBathroom,
        public readonly bool $hasAc,
        public readonly array $amenities,
        public readonly ?string $description,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            hostelId: $data['hostel_id'],
            roomNumber: $data['room_number'],
            roomName: $data['room_name'],
            floor: $data['floor'],
            totalBeds: $data['total_beds'],
            occupiedBeds: $data['occupied_beds'],
            availableBeds: $data['available_beds'],
            status: $data['status'],
            monthlyCharge: $data['monthly_charge'],
            roomType: $data['room_type'] ?? null,
            hasAttachedBathroom: (bool) $data['has_attached_bathroom'],
            hasAc: (bool) $data['has_ac'],
            amenities: $data['amenities'] ?? [],
            description: $data['description'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Room $room): self
    {
        return new self(
            id: $room->id->value,
            tenantId: $room->tenant_id,
            hostelId: $room->hostel_id,
            roomNumber: $room->room_number,
            roomName: $room->room_name,
            floor: $room->floor,
            totalBeds: $room->total_beds,
            occupiedBeds: $room->occupied_beds,
            availableBeds: $room->available_beds,
            status: $room->status->value,
            monthlyCharge: $room->monthly_charge,
            roomType: $room->room_type,
            hasAttachedBathroom: $room->has_attached_bathroom,
            hasAc: $room->has_ac,
            amenities: $room->amenities,
            description: $room->description,
            createdAt: $room->created_at?->toISOString(),
            updatedAt: $room->updated_at?->toISOString(),
        );
    }

    public function isAvailable(): bool
    {
        return ($this->status === 'available' || $this->status === 'partially_occupied')
            && $this->availableBeds > 0;
    }

    public function getOccupancyRate(): float
    {
        if ($this->totalBeds === 0) {
            return 0;
        }

        return ($this->occupiedBeds / $this->totalBeds) * 100;
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Hostel\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Hostel\Entities\Hostel;

final class HostelDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $code,
        public readonly string $description,
        public readonly string $type,
        public readonly string $address,
        public readonly string $wardenId,
        public readonly string $wardenName,
        public readonly string $wardenPhone,
        public readonly ?string $wardenEmail,
        public readonly int $totalRooms,
        public readonly int $totalBeds,
        public readonly int $occupiedBeds,
        public readonly int $availableBeds,
        public readonly bool $isActive,
        public readonly array $facilities,
        public readonly ?string $buildingName,
        public readonly int $floors,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            name: $data['name'],
            code: $data['code'],
            description: $data['description'],
            type: $data['type'],
            address: $data['address'],
            wardenId: $data['warden_id'],
            wardenName: $data['warden_name'],
            wardenPhone: $data['warden_phone'],
            wardenEmail: $data['warden_email'] ?? null,
            totalRooms: $data['total_rooms'],
            totalBeds: $data['total_beds'],
            occupiedBeds: $data['occupied_beds'],
            availableBeds: $data['available_beds'],
            isActive: (bool) $data['is_active'],
            facilities: $data['facilities'] ?? [],
            buildingName: $data['building_name'] ?? null,
            floors: $data['floors'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Hostel $hostel): self
    {
        return new self(
            id: $hostel->id->value,
            tenantId: $hostel->tenant_id,
            name: $hostel->name,
            code: $hostel->code,
            description: $hostel->description,
            type: $hostel->type->value,
            address: $hostel->address,
            wardenId: $hostel->warden_id,
            wardenName: $hostel->warden_name,
            wardenPhone: $hostel->warden_phone,
            wardenEmail: $hostel->warden_email,
            totalRooms: $hostel->total_rooms,
            totalBeds: $hostel->total_beds,
            occupiedBeds: $hostel->occupied_beds,
            availableBeds: $hostel->available_beds,
            isActive: $hostel->is_active,
            facilities: $hostel->facilities,
            buildingName: $hostel->building_name,
            floors: $hostel->floors,
            createdAt: $hostel->created_at?->toISOString(),
            updatedAt: $hostel->updated_at?->toISOString(),
        );
    }

    public function getOccupancyRate(): float
    {
        if ($this->totalBeds === 0) {
            return 0;
        }

        return ($this->occupiedBeds / $this->totalBeds) * 100;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }
}

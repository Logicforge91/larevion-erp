<?php

declare(strict_types=1);

namespace App\Domain\Hostel\Entities;

use App\Domain\Hostel\ValueObjects\RoomId;
use App\Domain\Hostel\ValueObjects\RoomStatus;
use App\Domain\Shared\Kernel\Entity;

final class Room extends Entity
{
    public function __construct(
        public readonly RoomId $id,
        public readonly string $tenant_id,
        public readonly string $hostel_id,
        public readonly string $room_number,
        public readonly string $room_name,
        public readonly int $floor,
        public readonly int $total_beds,
        public readonly int $occupied_beds,
        public readonly int $available_beds,
        public readonly RoomStatus $status,
        public readonly int $monthly_charge,
        public readonly ?string $room_type,
        public readonly bool $has_attached_bathroom,
        public readonly bool $has_ac,
        public readonly array $amenities,
        public readonly ?string $description,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? RoomId::generate(),
            tenant_id: $data['tenant_id'],
            hostel_id: $data['hostel_id'],
            room_number: $data['room_number'],
            room_name: $data['room_name'] ?? $data['room_number'],
            floor: $data['floor'] ?? 1,
            total_beds: $data['total_beds'] ?? 1,
            occupied_beds: 0,
            available_beds: $data['total_beds'] ?? 1,
            status: new RoomStatus(RoomStatus::AVAILABLE),
            monthly_charge: $data['monthly_charge'] ?? 0,
            room_type: $data['room_type'] ?? 'standard',
            has_attached_bathroom: $data['has_attached_bathroom'] ?? false,
            has_ac: $data['has_ac'] ?? false,
            amenities: $data['amenities'] ?? [],
            description: $data['description'] ?? null,
        );
    }

    public function update(array $data): void
    {
        if (isset($data['room_number'])) {
            $this->room_number = $data['room_number'];
        }
        if (isset($data['room_name'])) {
            $this->room_name = $data['room_name'];
        }
        if (isset($data['floor'])) {
            $this->floor = $data['floor'];
        }
        if (isset($data['total_beds'])) {
            $this->total_beds = $data['total_beds'];
            $this->available_beds = $this->total_beds - $this->occupied_beds;
        }
        if (isset($data['status'])) {
            $this->status = $data['status'] instanceof RoomStatus ? $data['status'] : new RoomStatus($data['status']);
        }
        if (isset($data['monthly_charge'])) {
            $this->monthly_charge = $data['monthly_charge'];
        }
        if (isset($data['room_type'])) {
            $this->room_type = $data['room_type'];
        }
        if (isset($data['has_attached_bathroom'])) {
            $this->has_attached_bathroom = $data['has_attached_bathroom'];
        }
        if (isset($data['has_ac'])) {
            $this->has_ac = $data['has_ac'];
        }
        if (isset($data['amenities'])) {
            $this->amenities = $data['amenities'];
        }
        if (isset($data['description'])) {
            $this->description = $data['description'];
        }
    }

    public function occupyBed(): void
    {
        if ($this->available_beds <= 0) {
            throw new \DomainException('No beds available in this room');
        }
        $this->occupied_beds++;
        $this->available_beds--;
        $this->updateStatus();
    }

    public function vacateBed(): void
    {
        if ($this->occupied_beds <= 0) {
            throw new \DomainException('No occupied beds to vacate');
        }
        $this->occupied_beds--;
        $this->available_beds++;
        $this->updateStatus();
    }

    private function updateStatus(): void
    {
        if ($this->occupied_beds === 0) {
            $this->status = new RoomStatus(RoomStatus::AVAILABLE);
        } elseif ($this->occupied_beds === $this->total_beds) {
            $this->status = new RoomStatus(RoomStatus::OCCUPIED);
        } elseif ($this->occupied_beds > 0) {
            $this->status = new RoomStatus(RoomStatus::PARTIALLY_OCCUPIED);
        }
    }

    public function setMaintenance(): void
    {
        $this->status = new RoomStatus(RoomStatus::MAINTENANCE);
    }

    public function setAvailable(): void
    {
        $this->updateStatus();
    }

    public function isAvailable(): bool
    {
        return $this->status->isAvailable() && $this->available_beds > 0;
    }

    public function getOccupancyRate(): float
    {
        if ($this->total_beds === 0) {
            return 0;
        }

        return ($this->occupied_beds / $this->total_beds) * 100;
    }
}

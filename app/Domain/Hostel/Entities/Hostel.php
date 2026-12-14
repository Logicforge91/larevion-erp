<?php

declare(strict_types=1);

namespace App\Domain\Hostel\Entities;

use App\Domain\Hostel\ValueObjects\HostelId;
use App\Domain\Hostel\ValueObjects\HostelType;
use App\Domain\Shared\Kernel\Entity;

final class Hostel extends Entity
{
    public function __construct(
        public HostelId $id,
        public string $tenant_id,
        public string $name,
        public string $code,
        public string $description,
        public HostelType $type,
        public string $address,
        public string $warden_id,
        public string $warden_name,
        public string $warden_phone,
        public ?string $warden_email,
        public int $total_rooms,
        public int $total_beds,
        public int $occupied_beds,
        public int $available_beds,
        public bool $is_active,
        public array $facilities,
        public ?string $building_name,
        public int $floors,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? HostelId::generate(),
            tenant_id: $data['tenant_id'],
            name: $data['name'],
            code: $data['code'],
            description: $data['description'] ?? '',
            type: $data['type'] instanceof HostelType ? $data['type'] : new HostelType($data['type'] ?? HostelType::BOYS),
            address: $data['address'] ?? '',
            warden_id: $data['warden_id'],
            warden_name: $data['warden_name'],
            warden_phone: $data['warden_phone'],
            warden_email: $data['warden_email'] ?? null,
            total_rooms: $data['total_rooms'] ?? 0,
            total_beds: $data['total_beds'] ?? 0,
            occupied_beds: 0,
            available_beds: $data['total_beds'] ?? 0,
            is_active: true,
            facilities: $data['facilities'] ?? [],
            building_name: $data['building_name'] ?? null,
            floors: $data['floors'] ?? 1,
        );
    }

    public function updateDetails(array $data): void
    {
        if (isset($data['name'])) {
            $this->name = $data['name'];
        }
        if (isset($data['code'])) {
            $this->code = $data['code'];
        }
        if (isset($data['description'])) {
            $this->description = $data['description'];
        }
        if (isset($data['type'])) {
            $this->type = $data['type'] instanceof HostelType ? $data['type'] : new HostelType($data['type']);
        }
        if (isset($data['address'])) {
            $this->address = $data['address'];
        }
        if (isset($data['warden_id'])) {
            $this->warden_id = $data['warden_id'];
        }
        if (isset($data['warden_name'])) {
            $this->warden_name = $data['warden_name'];
        }
        if (isset($data['warden_phone'])) {
            $this->warden_phone = $data['warden_phone'];
        }
        if (isset($data['warden_email'])) {
            $this->warden_email = $data['warden_email'];
        }
        if (isset($data['total_rooms'])) {
            $this->total_rooms = $data['total_rooms'];
        }
        if (isset($data['is_active'])) {
            $this->is_active = $data['is_active'];
        }
        if (isset($data['facilities'])) {
            $this->facilities = $data['facilities'];
        }
        if (isset($data['building_name'])) {
            $this->building_name = $data['building_name'];
        }
        if (isset($data['floors'])) {
            $this->floors = $data['floors'];
        }
    }

    public function occupyBed(): void
    {
        if ($this->available_beds <= 0) {
            throw new \DomainException('No beds available in this hostel');
        }
        $this->occupied_beds++;
        $this->available_beds--;
    }

    public function vacateBed(): void
    {
        if ($this->occupied_beds <= 0) {
            throw new \DomainException('No occupied beds to vacate');
        }
        $this->occupied_beds--;
        $this->available_beds++;
    }

    public function addRoom(int $beds): void
    {
        $this->total_rooms++;
        $this->total_beds += $beds;
        $this->available_beds += $beds;
    }

    public function getOccupancyRate(): float
    {
        if ($this->total_beds === 0) {
            return 0;
        }

        return ($this->occupied_beds / $this->total_beds) * 100;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }
}

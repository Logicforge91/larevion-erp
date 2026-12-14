<?php

declare(strict_types=1);

namespace App\Domain\Transport\Entities;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Transport\ValueObjects\VehicleId;
use App\Domain\Transport\ValueObjects\VehicleStatus;
use App\Domain\Transport\ValueObjects\VehicleType;

final class Vehicle extends Entity
{
    public function __construct(
        public readonly VehicleId $id,
        public readonly string $tenant_id,
        public readonly string $registration_number,
        public readonly string $vehicle_number,
        public readonly string $model,
        public readonly string $manufacturer,
        public readonly int $year,
        public readonly VehicleType $type,
        public readonly int $seating_capacity,
        public readonly string $fuel_type,
        public readonly int $mileage,
        public readonly VehicleStatus $status,
        public readonly ?string $insurance_expiry_date,
        public readonly ?string $fitness_expiry_date,
        public readonly ?string $permit_expiry_date,
        public readonly ?string $pollution_certificate_expiry,
        public readonly ?string $driver_id,
        public readonly ?string $driver_name,
        public readonly ?string $driver_phone,
        public readonly ?string $conductor_id,
        public readonly ?string $conductor_name,
        public readonly ?string $conductor_phone,
        public readonly bool $has_gps,
        public readonly bool $has_ac,
        public readonly ?string $description,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? VehicleId::generate(),
            tenant_id: $data['tenant_id'],
            registration_number: $data['registration_number'],
            vehicle_number: $data['vehicle_number'],
            model: $data['model'],
            manufacturer: $data['manufacturer'] ?? '',
            year: $data['year'] ?? date('Y'),
            type: $data['type'] instanceof VehicleType ? $data['type'] : new VehicleType($data['type'] ?? VehicleType::BUS),
            seating_capacity: $data['seating_capacity'] ?? 30,
            fuel_type: $data['fuel_type'] ?? 'diesel',
            mileage: $data['mileage'] ?? 0,
            status: new VehicleStatus(VehicleStatus::ACTIVE),
            insurance_expiry_date: $data['insurance_expiry_date'] ?? null,
            fitness_expiry_date: $data['fitness_expiry_date'] ?? null,
            permit_expiry_date: $data['permit_expiry_date'] ?? null,
            pollution_certificate_expiry: $data['pollution_certificate_expiry'] ?? null,
            driver_id: $data['driver_id'] ?? null,
            driver_name: $data['driver_name'] ?? null,
            driver_phone: $data['driver_phone'] ?? null,
            conductor_id: $data['conductor_id'] ?? null,
            conductor_name: $data['conductor_name'] ?? null,
            conductor_phone: $data['conductor_phone'] ?? null,
            has_gps: $data['has_gps'] ?? false,
            has_ac: $data['has_ac'] ?? false,
            description: $data['description'] ?? null,
        );
    }

    public function update(array $data): void
    {
        if (isset($data['registration_number'])) {
            $this->registration_number = $data['registration_number'];
        }
        if (isset($data['vehicle_number'])) {
            $this->vehicle_number = $data['vehicle_number'];
        }
        if (isset($data['model'])) {
            $this->model = $data['model'];
        }
        if (isset($data['manufacturer'])) {
            $this->manufacturer = $data['manufacturer'];
        }
        if (isset($data['year'])) {
            $this->year = $data['year'];
        }
        if (isset($data['type'])) {
            $this->type = $data['type'] instanceof VehicleType ? $data['type'] : new VehicleType($data['type']);
        }
        if (isset($data['seating_capacity'])) {
            $this->seating_capacity = $data['seating_capacity'];
        }
        if (isset($data['fuel_type'])) {
            $this->fuel_type = $data['fuel_type'];
        }
        if (isset($data['mileage'])) {
            $this->mileage = $data['mileage'];
        }
        if (isset($data['status'])) {
            $this->status = $data['status'] instanceof VehicleStatus ? $data['status'] : new VehicleStatus($data['status']);
        }
        if (isset($data['insurance_expiry_date'])) {
            $this->insurance_expiry_date = $data['insurance_expiry_date'];
        }
        if (isset($data['fitness_expiry_date'])) {
            $this->fitness_expiry_date = $data['fitness_expiry_date'];
        }
        if (isset($data['permit_expiry_date'])) {
            $this->permit_expiry_date = $data['permit_expiry_date'];
        }
        if (isset($data['pollution_certificate_expiry'])) {
            $this->pollution_certificate_expiry = $data['pollution_certificate_expiry'];
        }
        if (isset($data['driver_id'])) {
            $this->driver_id = $data['driver_id'];
        }
        if (isset($data['driver_name'])) {
            $this->driver_name = $data['driver_name'];
        }
        if (isset($data['driver_phone'])) {
            $this->driver_phone = $data['driver_phone'];
        }
        if (isset($data['conductor_id'])) {
            $this->conductor_id = $data['conductor_id'];
        }
        if (isset($data['conductor_name'])) {
            $this->conductor_name = $data['conductor_name'];
        }
        if (isset($data['conductor_phone'])) {
            $this->conductor_phone = $data['conductor_phone'];
        }
        if (isset($data['has_gps'])) {
            $this->has_gps = $data['has_gps'];
        }
        if (isset($data['has_ac'])) {
            $this->has_ac = $data['has_ac'];
        }
        if (isset($data['description'])) {
            $this->description = $data['description'];
        }
    }

    public function assignDriver(string $driverId, string $driverName, string $driverPhone): void
    {
        $this->driver_id = $driverId;
        $this->driver_name = $driverName;
        $this->driver_phone = $driverPhone;
    }

    public function assignConductor(string $conductorId, string $conductorName, string $conductorPhone): void
    {
        $this->conductor_id = $conductorId;
        $this->conductor_name = $conductorName;
        $this->conductor_phone = $conductorPhone;
    }

    public function setMaintenance(): void
    {
        $this->status = new VehicleStatus(VehicleStatus::MAINTENANCE);
    }

    public function setActive(): void
    {
        $this->status = new VehicleStatus(VehicleStatus::ACTIVE);
    }

    public function retire(): void
    {
        $this->status = new VehicleStatus(VehicleStatus::RETIRED);
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function hasDriver(): bool
    {
        return ! empty($this->driver_id);
    }
}

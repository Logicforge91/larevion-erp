<?php

declare(strict_types=1);

namespace App\Application\Transport\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Transport\Entities\Vehicle;

final class VehicleDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $registrationNumber,
        public readonly string $vehicleNumber,
        public readonly string $model,
        public readonly string $manufacturer,
        public readonly int $year,
        public readonly string $type,
        public readonly int $seatingCapacity,
        public readonly string $fuelType,
        public readonly int $mileage,
        public readonly string $status,
        public readonly ?string $insuranceExpiryDate,
        public readonly ?string $fitnessExpiryDate,
        public readonly ?string $permitExpiryDate,
        public readonly ?string $pollutionCertificateExpiry,
        public readonly ?string $driverId,
        public readonly ?string $driverName,
        public readonly ?string $driverPhone,
        public readonly ?string $conductorId,
        public readonly ?string $conductorName,
        public readonly ?string $conductorPhone,
        public readonly bool $hasGps,
        public readonly bool $hasAc,
        public readonly ?string $description,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            registrationNumber: $data['registration_number'],
            vehicleNumber: $data['vehicle_number'],
            model: $data['model'],
            manufacturer: $data['manufacturer'],
            year: $data['year'],
            type: $data['type'],
            seatingCapacity: $data['seating_capacity'],
            fuelType: $data['fuel_type'],
            mileage: $data['mileage'],
            status: $data['status'],
            insuranceExpiryDate: $data['insurance_expiry_date'] ?? null,
            fitnessExpiryDate: $data['fitness_expiry_date'] ?? null,
            permitExpiryDate: $data['permit_expiry_date'] ?? null,
            pollutionCertificateExpiry: $data['pollution_certificate_expiry'] ?? null,
            driverId: $data['driver_id'] ?? null,
            driverName: $data['driver_name'] ?? null,
            driverPhone: $data['driver_phone'] ?? null,
            conductorId: $data['conductor_id'] ?? null,
            conductorName: $data['conductor_name'] ?? null,
            conductorPhone: $data['conductor_phone'] ?? null,
            hasGps: (bool) $data['has_gps'],
            hasAc: (bool) $data['has_ac'],
            description: $data['description'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Vehicle $vehicle): self
    {
        return new self(
            id: $vehicle->id->value,
            tenantId: $vehicle->tenant_id,
            registrationNumber: $vehicle->registration_number,
            vehicleNumber: $vehicle->vehicle_number,
            model: $vehicle->model,
            manufacturer: $vehicle->manufacturer,
            year: $vehicle->year,
            type: $vehicle->type->value,
            seatingCapacity: $vehicle->seating_capacity,
            fuelType: $vehicle->fuel_type,
            mileage: $vehicle->mileage,
            status: $vehicle->status->value,
            insuranceExpiryDate: $vehicle->insurance_expiry_date,
            fitnessExpiryDate: $vehicle->fitness_expiry_date,
            permitExpiryDate: $vehicle->permit_expiry_date,
            pollutionCertificateExpiry: $vehicle->pollution_certificate_expiry,
            driverId: $vehicle->driver_id,
            driverName: $vehicle->driver_name,
            driverPhone: $vehicle->driver_phone,
            conductorId: $vehicle->conductor_id,
            conductorName: $vehicle->conductor_name,
            conductorPhone: $vehicle->conductor_phone,
            hasGps: $vehicle->has_gps,
            hasAc: $vehicle->has_ac,
            description: $vehicle->description,
            createdAt: $vehicle->created_at?->toISOString(),
            updatedAt: $vehicle->updated_at?->toISOString(),
        );
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}

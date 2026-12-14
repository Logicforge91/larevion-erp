<?php

declare(strict_types=1);

namespace App\Application\Transport\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateVehicleCommand implements Command
{
    public function __construct(
        public readonly string $vehicleId,
        public readonly string $tenantId,
        public readonly ?string $registrationNumber,
        public readonly ?string $vehicleNumber,
        public readonly ?string $model,
        public readonly ?string $manufacturer,
        public readonly ?int $year,
        public readonly ?string $type,
        public readonly ?int $seatingCapacity,
        public readonly ?string $fuelType,
        public readonly ?int $mileage,
        public readonly ?string $status,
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
        public readonly ?bool $hasGps,
        public readonly ?bool $hasAc,
        public readonly ?string $description,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            vehicleId: $dto->vehicleId ?? throw new \InvalidArgumentException('vehicleId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            registrationNumber: $dto->registrationNumber,
            vehicleNumber: $dto->vehicleNumber,
            model: $dto->model,
            manufacturer: $dto->manufacturer,
            year: $dto->year,
            type: $dto->type,
            seatingCapacity: $dto->seatingCapacity,
            fuelType: $dto->fuelType,
            mileage: $dto->mileage,
            status: $dto->status,
            insuranceExpiryDate: $dto->insuranceExpiryDate,
            fitnessExpiryDate: $dto->fitnessExpiryDate,
            permitExpiryDate: $dto->permitExpiryDate,
            pollutionCertificateExpiry: $dto->pollutionCertificateExpiry,
            driverId: $dto->driverId,
            driverName: $dto->driverName,
            driverPhone: $dto->driverPhone,
            conductorId: $dto->conductorId,
            conductorName: $dto->conductorName,
            conductorPhone: $dto->conductorPhone,
            hasGps: $dto->hasGps,
            hasAc: $dto->hasAc,
            description: $dto->description,
        );
    }
}

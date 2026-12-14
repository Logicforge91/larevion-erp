<?php

declare(strict_types=1);

namespace App\Application\Transport\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\Transport\ValueObjects\VehicleType;

final class CreateVehicleCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $registrationNumber,
        public readonly string $vehicleNumber,
        public readonly string $model,
        public readonly string $manufacturer,
        public readonly int $year,
        public readonly VehicleType $type,
        public readonly int $seatingCapacity,
        public readonly string $fuelType,
        public readonly int $mileage,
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
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            registrationNumber: $dto->registrationNumber ?? throw new \InvalidArgumentException('registrationNumber is required'),
            vehicleNumber: $dto->vehicleNumber ?? throw new \InvalidArgumentException('vehicleNumber is required'),
            model: $dto->model ?? throw new \InvalidArgumentException('model is required'),
            manufacturer: $dto->manufacturer ?? '',
            year: $dto->year ?? (int) date('Y'),
            type: new VehicleType($dto->type ?? VehicleType::BUS),
            seatingCapacity: $dto->seatingCapacity ?? 30,
            fuelType: $dto->fuelType ?? 'diesel',
            mileage: $dto->mileage ?? 0,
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
            hasGps: $dto->hasGps ?? false,
            hasAc: $dto->hasAc ?? false,
            description: $dto->description,
        );
    }
}

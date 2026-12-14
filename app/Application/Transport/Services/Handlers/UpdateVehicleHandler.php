<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Transport\Commands\UpdateVehicleCommand;
use App\Domain\Transport\Repositories\VehicleRepository;
use App\Domain\Transport\ValueObjects\VehicleId;
use App\Domain\Transport\ValueObjects\VehicleStatus;
use App\Domain\Transport\ValueObjects\VehicleType;

final class UpdateVehicleHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly VehicleRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateVehicleCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $vehicle = $this->repository->findByIdOrFail(new VehicleId($command->vehicleId));

        if ($command->tenantId !== $vehicle->tenant_id) {
            throw new \InvalidArgumentException('Vehicle does not belong to this tenant');
        }

        $vehicle->updateDetails([
            'registration_number' => $command->registrationNumber,
            'vehicle_number' => $command->vehicleNumber,
            'model' => $command->model,
            'manufacturer' => $command->manufacturer,
            'year' => $command->year,
            'type' => $command->type ? new VehicleType($command->type) : null,
            'seating_capacity' => $command->seatingCapacity,
            'fuel_type' => $command->fuelType,
            'mileage' => $command->mileage,
            'status' => $command->status ? new VehicleStatus($command->status) : null,
            'insurance_expiry_date' => $command->insuranceExpiryDate,
            'fitness_expiry_date' => $command->fitnessExpiryDate,
            'permit_expiry_date' => $command->permitExpiryDate,
            'pollution_certificate_expiry' => $command->pollutionCertificateExpiry,
            'driver_id' => $command->driverId,
            'driver_name' => $command->driverName,
            'driver_phone' => $command->driverPhone,
            'conductor_id' => $command->conductorId,
            'conductor_name' => $command->conductorName,
            'conductor_phone' => $command->conductorPhone,
            'has_gps' => $command->hasGps,
            'has_ac' => $command->hasAc,
            'description' => $command->description,
        ]);

        $this->repository->save($vehicle);
    }
}

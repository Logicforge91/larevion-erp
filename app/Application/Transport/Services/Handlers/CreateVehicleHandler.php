<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Transport\Commands\CreateVehicleCommand;
use App\Domain\Shared\Kernel\DomainEventBus;
use App\Domain\Transport\Entities\Vehicle;
use App\Domain\Transport\Events\VehicleAdded;
use App\Domain\Transport\Repositories\VehicleRepository;

final class CreateVehicleHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly VehicleRepository $repository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateVehicleCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $vehicle = Vehicle::create([
            'tenant_id' => $command->tenantId,
            'registration_number' => $command->registrationNumber,
            'vehicle_number' => $command->vehicleNumber,
            'model' => $command->model,
            'manufacturer' => $command->manufacturer,
            'year' => $command->year,
            'type' => $command->type,
            'seating_capacity' => $command->seatingCapacity,
            'fuel_type' => $command->fuelType,
            'mileage' => $command->mileage,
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

        $this->eventBus->dispatch(new VehicleAdded(
            vehicleId: $vehicle->id->value,
            tenantId: $vehicle->tenant_id,
            registrationNumber: $vehicle->registration_number,
            model: $vehicle->model,
        ));
    }
}

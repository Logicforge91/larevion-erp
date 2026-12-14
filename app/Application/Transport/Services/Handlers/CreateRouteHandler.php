<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Transport\Commands\CreateRouteCommand;
use App\Domain\Shared\Kernel\DomainEventBus;
use App\Domain\Transport\Entities\Route;
use App\Domain\Transport\Events\RouteCreated;
use App\Domain\Transport\Repositories\RouteRepository;
use App\Domain\Transport\Repositories\VehicleRepository;
use App\Domain\Transport\ValueObjects\VehicleId;

final class CreateRouteHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly RouteRepository $repository,
        private readonly VehicleRepository $vehicleRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateRouteCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $vehicle = $this->vehicleRepository->findByIdOrFail(new VehicleId($command->vehicleId));

        if ($command->tenantId !== $vehicle->tenant_id) {
            throw new \InvalidArgumentException('Vehicle does not belong to this tenant');
        }

        $route = Route::create([
            'tenant_id' => $command->tenantId,
            'route_number' => $command->routeNumber,
            'route_name' => $command->routeName,
            'description' => $command->description,
            'start_location' => $command->startLocation,
            'end_location' => $command->endLocation,
            'distance_km' => $command->distanceKm,
            'estimated_time_minutes' => $command->estimatedTimeMinutes,
            'vehicle_id' => $command->vehicleId,
            'driver_id' => $command->driverId,
            'morning_start_time' => $command->morningStartTime,
            'evening_start_time' => $command->eveningStartTime,
            'stops' => $command->stops,
            'monthly_charge' => $command->monthlyCharge,
        ]);

        $this->repository->save($route);

        $this->eventBus->dispatch(new RouteCreated(
            routeId: $route->id->value,
            tenantId: $route->tenant_id,
            routeNumber: $route->route_number,
            routeName: $route->route_name,
            vehicleId: $route->vehicle_id,
        ));
    }
}

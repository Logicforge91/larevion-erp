<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Transport\Commands\UpdateRouteCommand;
use App\Domain\Transport\Repositories\RouteRepository;
use App\Domain\Transport\ValueObjects\RouteId;
use App\Domain\Transport\ValueObjects\RouteStatus;

final class UpdateRouteHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly RouteRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateRouteCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $route = $this->repository->findByIdOrFail(new RouteId($command->routeId));

        if ($command->tenantId !== $route->tenant_id) {
            throw new \InvalidArgumentException('Route does not belong to this tenant');
        }

        $route->updateDetails([
            'route_name' => $command->routeName,
            'description' => $command->description,
            'start_location' => $command->startLocation,
            'end_location' => $command->endLocation,
            'distance_km' => $command->distanceKm,
            'estimated_time_minutes' => $command->estimatedTimeMinutes,
            'vehicle_id' => $command->vehicleId,
            'driver_id' => $command->driverId,
            'status' => $command->status ? new RouteStatus($command->status) : null,
            'morning_start_time' => $command->morningStartTime,
            'evening_start_time' => $command->eveningStartTime,
            'stops' => $command->stops,
            'monthly_charge' => $command->monthlyCharge,
        ]);

        $this->repository->save($route);
    }
}

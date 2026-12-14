<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Transport\Commands\AllocateStudentToRouteCommand;
use App\Domain\Shared\Kernel\DomainEventBus;
use App\Domain\Transport\Entities\TransportAllocation;
use App\Domain\Transport\Events\StudentAllocated;
use App\Domain\Transport\Repositories\RouteRepository;
use App\Domain\Transport\Repositories\TransportAllocationRepository;
use App\Domain\Transport\ValueObjects\RouteId;

final class AllocateStudentToRouteHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly TransportAllocationRepository $repository,
        private readonly RouteRepository $routeRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof AllocateStudentToRouteCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $route = $this->routeRepository->findByIdOrFail(new RouteId($command->routeId));

        if ($command->tenantId !== $route->tenant_id) {
            throw new \InvalidArgumentException('Route does not belong to this tenant');
        }

        // Check if student already has an active allocation
        $existing = $this->repository->findByStudent($command->studentId);
        if ($existing && $existing->is_active) {
            throw new \DomainException('Student already has an active transport allocation');
        }

        $allocation = TransportAllocation::create([
            'tenant_id' => $command->tenantId,
            'student_id' => $command->studentId,
            'student_name' => $command->studentName,
            'route_id' => $command->routeId,
            'route_name' => $route->route_name,
            'pickup_point' => $command->pickupPoint,
            'pickup_time' => $command->pickupTime,
            'drop_point' => $command->dropPoint,
            'drop_time' => $command->dropTime,
            'allocation_start_date' => $command->allocationStartDate,
            'allocation_end_date' => $command->allocationEndDate,
            'monthly_charge' => $command->monthlyCharge,
            'guardian_contacts' => $command->guardianContacts,
        ]);

        $this->repository->save($allocation);

        $this->eventBus->dispatch(new StudentAllocated(
            allocationId: $allocation->id,
            tenantId: $allocation->tenant_id,
            studentId: $allocation->student_id,
            routeId: $allocation->route_id,
            pickupPoint: $allocation->pickup_point,
        ));
    }
}

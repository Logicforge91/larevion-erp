<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\Commands\DeallocateStudentFromHostelCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Hostel\Repositories\HostelAllocationRepository;
use App\Domain\Hostel\Repositories\HostelRepository;
use App\Domain\Hostel\Repositories\RoomRepository;
use App\Domain\Hostel\ValueObjects\HostelId;
use App\Domain\Hostel\ValueObjects\RoomId;

final class DeallocateStudentFromHostelHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly HostelAllocationRepository $repository,
        private readonly HostelRepository $hostelRepository,
        private readonly RoomRepository $roomRepository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof DeallocateStudentFromHostelCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $allocation = $this->repository->findByIdOrFail($command->allocationId);

        if ($command->tenantId !== $allocation->tenant_id) {
            throw new \InvalidArgumentException('Allocation does not belong to this tenant');
        }

        if (! $allocation->isActive()) {
            throw new \DomainException('Allocation is already inactive');
        }

        $hostel = $this->hostelRepository->findByIdOrFail(new HostelId($allocation->hostel_id));
        $room = $this->roomRepository->findByIdOrFail(new RoomId($allocation->room_id));

        // Vacate bed
        $allocation->vacate($command->endDate);
        $this->repository->save($allocation);

        $room->vacateBed();
        $this->roomRepository->save($room);

        $hostel->vacateBed();
        $this->hostelRepository->save($hostel);
    }
}

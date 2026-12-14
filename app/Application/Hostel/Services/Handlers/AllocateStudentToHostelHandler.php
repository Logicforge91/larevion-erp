<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\Commands\AllocateStudentToHostelCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Hostel\Entities\HostelAllocation;
use App\Domain\Hostel\Events\StudentAllocatedToHostel;
use App\Domain\Hostel\Repositories\HostelAllocationRepository;
use App\Domain\Hostel\Repositories\HostelRepository;
use App\Domain\Hostel\Repositories\RoomRepository;
use App\Domain\Hostel\ValueObjects\HostelId;
use App\Domain\Hostel\ValueObjects\RoomId;
use App\Domain\Shared\Kernel\DomainEventBus;

final class AllocateStudentToHostelHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly HostelAllocationRepository $repository,
        private readonly HostelRepository $hostelRepository,
        private readonly RoomRepository $roomRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof AllocateStudentToHostelCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $hostel = $this->hostelRepository->findByIdOrFail(new HostelId($command->hostelId));
        $room = $this->roomRepository->findByIdOrFail(new RoomId($command->roomId));

        if ($command->tenantId !== $hostel->tenant_id || $command->tenantId !== $room->tenant_id) {
            throw new \InvalidArgumentException('Hostel or room does not belong to this tenant');
        }

        if ($room->hostel_id !== $command->hostelId) {
            throw new \InvalidArgumentException('Room does not belong to this hostel');
        }

        if (! $room->isAvailable()) {
            throw new \DomainException('Room is not available for allocation');
        }

        // Check if student already has an active allocation
        $existing = $this->repository->findByStudent($command->studentId);
        if ($existing && $existing->isActive()) {
            throw new \DomainException('Student already has an active hostel allocation');
        }

        $allocation = HostelAllocation::create([
            'tenant_id' => $command->tenantId,
            'student_id' => $command->studentId,
            'student_name' => $command->studentName,
            'hostel_id' => $command->hostelId,
            'hostel_name' => $hostel->name,
            'room_id' => $command->roomId,
            'room_number' => $room->room_number,
            'bed_number' => $command->bedNumber,
            'allocation_start_date' => $command->allocationStartDate,
            'allocation_end_date' => $command->allocationEndDate,
            'monthly_charge' => $command->monthlyCharge ?: $room->monthly_charge,
            'security_deposit' => $command->securityDeposit,
            'guardian_contacts' => $command->guardianContacts,
            'medical_notes' => $command->medicalNotes,
            'documents' => $command->documents,
        ]);

        // Occupy bed in room and hostel
        $room->occupyBed();
        $this->roomRepository->save($room);

        $hostel->occupyBed();
        $this->hostelRepository->save($hostel);

        $this->repository->save($allocation);

        $this->eventBus->dispatch(new StudentAllocatedToHostel(
            allocationId: $allocation->id,
            tenantId: $allocation->tenant_id,
            studentId: $allocation->student_id,
            hostelId: $allocation->hostel_id,
            roomId: $allocation->room_id,
            bedNumber: $allocation->bed_number,
        ));
    }
}

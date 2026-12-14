<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\Commands\CreateRoomCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Hostel\Entities\Room;
use App\Domain\Hostel\Events\RoomCreated;
use App\Domain\Hostel\Repositories\HostelRepository;
use App\Domain\Hostel\Repositories\RoomRepository;
use App\Domain\Hostel\ValueObjects\HostelId;
use App\Domain\Shared\Kernel\DomainEventBus;

final class CreateRoomHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly RoomRepository $repository,
        private readonly HostelRepository $hostelRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateRoomCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $hostel = $this->hostelRepository->findByIdOrFail(new HostelId($command->hostelId));

        if ($command->tenantId !== $hostel->tenant_id) {
            throw new \InvalidArgumentException('Hostel does not belong to this tenant');
        }

        $room = Room::create([
            'tenant_id' => $command->tenantId,
            'hostel_id' => $command->hostelId,
            'room_number' => $command->roomNumber,
            'room_name' => $command->roomName,
            'floor' => $command->floor,
            'total_beds' => $command->totalBeds,
            'monthly_charge' => $command->monthlyCharge,
            'room_type' => $command->roomType,
            'has_attached_bathroom' => $command->hasAttachedBathroom,
            'has_ac' => $command->hasAc,
            'amenities' => $command->amenities,
            'description' => $command->description,
        ]);

        $this->repository->save($room);

        // Update hostel stats
        $hostel->addRoom($command->totalBeds);
        $this->hostelRepository->save($hostel);

        $this->eventBus->dispatch(new RoomCreated(
            roomId: $room->id->value,
            tenantId: $room->tenant_id,
            hostelId: $room->hostel_id,
            roomNumber: $room->room_number,
            totalBeds: $room->total_beds,
        ));
    }
}

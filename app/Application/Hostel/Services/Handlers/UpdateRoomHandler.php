<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\Commands\UpdateRoomCommand;
use App\Application\Hostel\DTOs\RoomDTO;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Hostel\Repositories\RoomRepository;
use App\Domain\Hostel\ValueObjects\RoomId;
use App\Domain\Hostel\ValueObjects\RoomStatus;

final class UpdateRoomHandler implements CommandHandler
{
    public function __construct(
        private readonly RoomRepository $repository,
    ) {}

    public function handle(UpdateRoomCommand $command): RoomDTO
    {
        $room = $this->repository->findByIdOrFail(new RoomId($command->roomId));

        if ($command->tenantId !== $room->tenant_id) {
            throw new \InvalidArgumentException('Room does not belong to this tenant');
        }

        $room->update([
            'room_number' => $command->roomNumber,
            'room_name' => $command->roomName,
            'floor' => $command->floor,
            'total_beds' => $command->totalBeds,
            'status' => $command->status ? new RoomStatus($command->status) : null,
            'monthly_charge' => $command->monthlyCharge,
            'room_type' => $command->roomType,
            'has_attached_bathroom' => $command->hasAttachedBathroom,
            'has_ac' => $command->hasAc,
            'amenities' => $command->amenities,
            'description' => $command->description,
        ]);

        $this->repository->save($room);

        return RoomDTO::fromEntity($room);
    }
}

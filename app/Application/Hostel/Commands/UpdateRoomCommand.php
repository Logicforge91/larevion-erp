<?php

declare(strict_types=1);

namespace App\Application\Hostel\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateRoomCommand implements Command
{
    public function __construct(
        public readonly string $roomId,
        public readonly string $tenantId,
        public readonly ?string $roomNumber,
        public readonly ?string $roomName,
        public readonly ?int $floor,
        public readonly ?int $totalBeds,
        public readonly ?string $status,
        public readonly ?int $monthlyCharge,
        public readonly ?string $roomType,
        public readonly ?bool $hasAttachedBathroom,
        public readonly ?bool $hasAc,
        public readonly ?array $amenities,
        public readonly ?string $description,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            roomId: $dto->roomId ?? throw new \InvalidArgumentException('roomId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            roomNumber: $dto->roomNumber,
            roomName: $dto->roomName,
            floor: $dto->floor,
            totalBeds: $dto->totalBeds,
            status: $dto->status,
            monthlyCharge: $dto->monthlyCharge,
            roomType: $dto->roomType,
            hasAttachedBathroom: $dto->hasAttachedBathroom,
            hasAc: $dto->hasAc,
            amenities: $dto->amenities,
            description: $dto->description,
        );
    }
}

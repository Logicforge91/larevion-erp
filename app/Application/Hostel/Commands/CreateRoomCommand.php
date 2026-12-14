<?php

declare(strict_types=1);

namespace App\Application\Hostel\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class CreateRoomCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $hostelId,
        public readonly string $roomNumber,
        public readonly string $roomName,
        public readonly int $floor,
        public readonly int $totalBeds,
        public readonly int $monthlyCharge,
        public readonly ?string $roomType,
        public readonly bool $hasAttachedBathroom,
        public readonly bool $hasAc,
        public readonly array $amenities,
        public readonly ?string $description,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            hostelId: $dto->hostelId ?? throw new \InvalidArgumentException('hostelId is required'),
            roomNumber: $dto->roomNumber ?? throw new \InvalidArgumentException('roomNumber is required'),
            roomName: $dto->roomName ?? $dto->roomNumber,
            floor: $dto->floor ?? 1,
            totalBeds: $dto->totalBeds ?? 1,
            monthlyCharge: $dto->monthlyCharge ?? 0,
            roomType: $dto->roomType ?? 'standard',
            hasAttachedBathroom: $dto->hasAttachedBathroom ?? false,
            hasAc: $dto->hasAc ?? false,
            amenities: $dto->amenities ?? [],
            description: $dto->description,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Hostel\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateHostelCommand implements Command
{
    public function __construct(
        public readonly string $hostelId,
        public readonly string $tenantId,
        public readonly ?string $name,
        public readonly ?string $code,
        public readonly ?string $description,
        public readonly ?string $type,
        public readonly ?string $address,
        public readonly ?string $wardenId,
        public readonly ?string $wardenName,
        public readonly ?string $wardenPhone,
        public readonly ?string $wardenEmail,
        public readonly ?int $totalRooms,
        public readonly ?array $facilities,
        public readonly ?string $buildingName,
        public readonly ?int $floors,
        public readonly ?bool $isActive,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            hostelId: $dto->hostelId ?? throw new \InvalidArgumentException('hostelId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            name: $dto->name,
            code: $dto->code,
            description: $dto->description,
            type: $dto->type,
            address: $dto->address,
            wardenId: $dto->wardenId,
            wardenName: $dto->wardenName,
            wardenPhone: $dto->wardenPhone,
            wardenEmail: $dto->wardenEmail,
            totalRooms: $dto->totalRooms,
            facilities: $dto->facilities,
            buildingName: $dto->buildingName,
            floors: $dto->floors,
            isActive: $dto->isActive,
        );
    }
}

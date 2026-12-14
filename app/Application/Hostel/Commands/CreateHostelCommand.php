<?php

declare(strict_types=1);

namespace App\Application\Hostel\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\Hostel\ValueObjects\HostelType;

final class CreateHostelCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $code,
        public readonly string $description,
        public readonly HostelType $type,
        public readonly string $address,
        public readonly string $wardenId,
        public readonly string $wardenName,
        public readonly string $wardenPhone,
        public readonly ?string $wardenEmail,
        public readonly int $totalRooms,
        public readonly int $totalBeds,
        public readonly array $facilities,
        public readonly ?string $buildingName,
        public readonly int $floors,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            name: $dto->name ?? throw new \InvalidArgumentException('name is required'),
            code: $dto->code ?? throw new \InvalidArgumentException('code is required'),
            description: $dto->description ?? '',
            type: new HostelType($dto->type ?? HostelType::BOYS),
            address: $dto->address ?? '',
            wardenId: $dto->wardenId ?? throw new \InvalidArgumentException('wardenId is required'),
            wardenName: $dto->wardenName ?? throw new \InvalidArgumentException('wardenName is required'),
            wardenPhone: $dto->wardenPhone ?? throw new \InvalidArgumentException('wardenPhone is required'),
            wardenEmail: $dto->wardenEmail,
            totalRooms: $dto->totalRooms ?? 0,
            totalBeds: $dto->totalBeds ?? 0,
            facilities: $dto->facilities ?? [],
            buildingName: $dto->buildingName,
            floors: $dto->floors ?? 1,
        );
    }
}

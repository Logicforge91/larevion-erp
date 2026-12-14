<?php

declare(strict_types=1);

namespace App\Application\Hostel\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class ListRoomsQuery implements Query
{
    public function __construct(
        public readonly string $tenantId,
        public readonly ?string $hostelId = null,
        public readonly ?string $status = null,
        public readonly ?int $floor = null,
        public readonly bool $availableOnly = false,
        public readonly int $page = 1,
        public readonly int $perPage = 15,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            hostelId: $dto->hostelId,
            status: $dto->status,
            floor: $dto->floor,
            availableOnly: $dto->availableOnly ?? false,
            page: $dto->page ?? 1,
            perPage: $dto->perPage ?? 15,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Hostel\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class GetRoomQuery implements Query
{
    public function __construct(
        public readonly string $roomId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            roomId: $dto->roomId ?? throw new \InvalidArgumentException('roomId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}

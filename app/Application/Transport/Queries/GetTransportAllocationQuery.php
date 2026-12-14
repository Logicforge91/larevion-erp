<?php

declare(strict_types=1);

namespace App\Application\Transport\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class GetTransportAllocationQuery implements Query
{
    public function __construct(
        public readonly string $allocationId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            allocationId: $dto->allocationId ?? throw new \InvalidArgumentException('allocationId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}

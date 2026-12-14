<?php

declare(strict_types=1);

namespace App\Application\Transport\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class GetRouteQuery implements Query
{
    public function __construct(
        public readonly string $routeId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            routeId: $dto->routeId ?? throw new \InvalidArgumentException('routeId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}

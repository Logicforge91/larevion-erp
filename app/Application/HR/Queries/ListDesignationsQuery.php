<?php

declare(strict_types=1);

namespace App\Application\HR\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class ListDesignationsQuery implements Query
{
    public function __construct(
        public readonly string $tenantId,
        public readonly bool $activeOnly = false,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            activeOnly: $dto->activeOnly ?? false,
        );
    }
}

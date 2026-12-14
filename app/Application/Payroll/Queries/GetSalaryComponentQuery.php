<?php

declare(strict_types=1);

namespace App\Application\Payroll\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class GetSalaryComponentQuery implements Query
{
    public function __construct(
        public readonly string $componentId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            componentId: $dto->componentId ?? throw new \InvalidArgumentException('componentId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}

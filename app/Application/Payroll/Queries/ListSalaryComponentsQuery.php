<?php

declare(strict_types=1);

namespace App\Application\Payroll\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class ListSalaryComponentsQuery implements Query
{
    public function __construct(
        public readonly string $tenantId,
        public readonly ?string $type = null,
        public readonly bool $activeOnly = false,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            type: $dto->type,
            activeOnly: $dto->activeOnly ?? false,
        );
    }
}

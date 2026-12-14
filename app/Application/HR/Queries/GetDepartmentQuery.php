<?php

declare(strict_types=1);

namespace App\Application\HR\Queries;

use App\Application\Shared\Kernel\Query;
use App\Domain\Shared\Kernel\DTO;

final class GetDepartmentQuery implements Query
{
    public function __construct(
        public readonly string $departmentId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            departmentId: $dto->departmentId ?? throw new \InvalidArgumentException('departmentId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}

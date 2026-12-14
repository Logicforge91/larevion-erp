<?php

declare(strict_types=1);

namespace App\Application\HR\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class ListEmployeesQuery implements Query
{
    public function __construct(
        public readonly string $tenantId,
        public readonly ?string $departmentId = null,
        public readonly ?string $designationId = null,
        public readonly ?string $status = null,
        public readonly ?string $managerId = null,
        public readonly int $page = 1,
        public readonly int $perPage = 15,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            departmentId: $dto->departmentId,
            designationId: $dto->designationId,
            status: $dto->status,
            managerId: $dto->managerId,
            page: $dto->page ?? 1,
            perPage: $dto->perPage ?? 15,
        );
    }
}

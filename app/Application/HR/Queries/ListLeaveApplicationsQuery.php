<?php

declare(strict_types=1);

namespace App\Application\HR\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class ListLeaveApplicationsQuery implements Query
{
    public function __construct(
        public readonly string $tenantId,
        public readonly ?string $employeeId = null,
        public readonly ?string $status = null,
        public readonly ?string $startDate = null,
        public readonly ?string $endDate = null,
        public readonly int $page = 1,
        public readonly int $perPage = 15,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            employeeId: $dto->employeeId,
            status: $dto->status,
            startDate: $dto->startDate,
            endDate: $dto->endDate,
            page: $dto->page ?? 1,
            perPage: $dto->perPage ?? 15,
        );
    }
}

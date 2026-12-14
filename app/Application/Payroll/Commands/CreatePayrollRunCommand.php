<?php

declare(strict_types=1);

namespace App\Application\Payroll\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class CreatePayrollRunCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $periodStart,
        public readonly string $periodEnd,
        public readonly array $employeeIds,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            name: $dto->name ?? throw new \InvalidArgumentException('name is required'),
            periodStart: $dto->periodStart ?? throw new \InvalidArgumentException('periodStart is required'),
            periodEnd: $dto->periodEnd ?? throw new \InvalidArgumentException('periodEnd is required'),
            employeeIds: $dto->employeeIds ?? [],
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Application\HR\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class PromoteEmployeeCommand implements Command
{
    public function __construct(
        public readonly string $employeeId,
        public readonly string $tenantId,
        public readonly string $newDesignationId,
        public readonly int $newSalary,
        public readonly string $effectiveDate,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            employeeId: $dto->employeeId ?? throw new \InvalidArgumentException('employeeId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            newDesignationId: $dto->newDesignationId ?? throw new \InvalidArgumentException('newDesignationId is required'),
            newSalary: $dto->newSalary ?? throw new \InvalidArgumentException('newSalary is required'),
            effectiveDate: $dto->effectiveDate ?? throw new \InvalidArgumentException('effectiveDate is required'),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Application\HR\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class TerminateEmployeeCommand implements Command
{
    public function __construct(
        public readonly string $employeeId,
        public readonly string $tenantId,
        public readonly string $reason,
        public readonly string $terminationDate,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            employeeId: $dto->employeeId ?? throw new \InvalidArgumentException('employeeId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            reason: $dto->reason ?? throw new \InvalidArgumentException('reason is required'),
            terminationDate: $dto->terminationDate ?? throw new \InvalidArgumentException('terminationDate is required'),
        );
    }
}

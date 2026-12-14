<?php

declare(strict_types=1);

namespace App\Application\Payroll\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class ProcessPayrollRunCommand implements Command
{
    public function __construct(
        public readonly string $payrollRunId,
        public readonly string $tenantId,
        public readonly string $processedBy,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            payrollRunId: $dto->payrollRunId ?? throw new \InvalidArgumentException('payrollRunId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            processedBy: $dto->processedBy ?? throw new \InvalidArgumentException('processedBy is required'),
        );
    }
}

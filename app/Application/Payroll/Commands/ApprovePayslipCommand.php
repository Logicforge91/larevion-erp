<?php

declare(strict_types=1);

namespace App\Application\Payroll\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class ApprovePayslipCommand implements Command
{
    public function __construct(
        public readonly string $payslipId,
        public readonly string $tenantId,
        public readonly string $approvedBy,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            payslipId: $dto->payslipId ?? throw new \InvalidArgumentException('payslipId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            approvedBy: $dto->approvedBy ?? throw new \InvalidArgumentException('approvedBy is required'),
        );
    }
}

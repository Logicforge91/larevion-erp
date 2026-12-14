<?php

declare(strict_types=1);

namespace App\Application\Payroll\Queries;

use App\Application\Shared\Kernel\Query;
use App\Domain\Shared\Kernel\DTO;

final class GetPayslipQuery implements Query
{
    public function __construct(
        public readonly string $payslipId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            payslipId: $dto->payslipId ?? throw new \InvalidArgumentException('payslipId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}

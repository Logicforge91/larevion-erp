<?php

declare(strict_types=1);

namespace App\Application\Payroll\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\Payroll\ValueObjects\Money;
use App\Domain\Payroll\ValueObjects\PayFrequency;

final class CreateEmployeeSalaryStructureCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $employeeId,
        public readonly PayFrequency $payFrequency,
        public readonly Money $basicSalary,
        public readonly array $components,
        public readonly string $effectiveFrom,
        public readonly ?string $effectiveTo,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            employeeId: $dto->employeeId ?? throw new \InvalidArgumentException('employeeId is required'),
            payFrequency: new PayFrequency($dto->payFrequency ?? throw new \InvalidArgumentException('payFrequency is required')),
            basicSalary: Money::fromDecimal((string) ($dto->basicSalary ?? throw new \InvalidArgumentException('basicSalary is required'))),
            components: $dto->components ?? [],
            effectiveFrom: $dto->effectiveFrom ?? throw new \InvalidArgumentException('effectiveFrom is required'),
            effectiveTo: $dto->effectiveTo,
        );
    }
}

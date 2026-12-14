<?php

declare(strict_types=1);

namespace App\Application\Payroll\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\Payroll\ValueObjects\Money;

final class UpdateEmployeeSalaryStructureCommand implements Command
{
    public function __construct(
        public readonly string $structureId,
        public readonly string $tenantId,
        public readonly ?string $payFrequency,
        public readonly ?string $basicSalary,
        public readonly ?array $components,
        public readonly ?string $effectiveTo,
        public readonly ?bool $isActive,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            structureId: $dto->structureId ?? throw new \InvalidArgumentException('structureId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            payFrequency: $dto->payFrequency,
            basicSalary: $dto->basicSalary ? Money::fromDecimal((string) $dto->basicSalary) : null,
            components: $dto->components,
            effectiveTo: $dto->effectiveTo,
            isActive: $dto->isActive,
        );
    }
}

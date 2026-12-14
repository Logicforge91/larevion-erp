<?php

declare(strict_types=1);

namespace App\Application\Payroll\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\Payroll\ValueObjects\SalaryComponentType;

final class CreateSalaryComponentCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $code,
        public readonly string $name,
        public readonly string $description,
        public readonly SalaryComponentType $type,
        public readonly bool $isTaxable,
        public readonly bool $isStatutory,
        public readonly int $displayOrder,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            code: $dto->code ?? throw new \InvalidArgumentException('code is required'),
            name: $dto->name ?? throw new \InvalidArgumentException('name is required'),
            description: $dto->description ?? '',
            type: new SalaryComponentType($dto->type ?? throw new \InvalidArgumentException('type is required')),
            isTaxable: $dto->isTaxable ?? false,
            isStatutory: $dto->isStatutory ?? false,
            displayOrder: $dto->displayOrder ?? 0,
        );
    }
}

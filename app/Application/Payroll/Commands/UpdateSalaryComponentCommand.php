<?php

declare(strict_types=1);

namespace App\Application\Payroll\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateSalaryComponentCommand implements Command
{
    public function __construct(
        public readonly string $componentId,
        public readonly string $tenantId,
        public readonly ?string $name,
        public readonly ?string $description,
        public readonly ?string $type,
        public readonly ?bool $isTaxable,
        public readonly ?bool $isStatutory,
        public readonly ?int $displayOrder,
        public readonly ?bool $isActive,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            componentId: $dto->componentId ?? throw new \InvalidArgumentException('componentId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            name: $dto->name,
            description: $dto->description,
            type: $dto->type,
            isTaxable: $dto->isTaxable,
            isStatutory: $dto->isStatutory,
            displayOrder: $dto->displayOrder,
            isActive: $dto->isActive,
        );
    }
}

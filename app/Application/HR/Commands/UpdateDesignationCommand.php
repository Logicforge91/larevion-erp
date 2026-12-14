<?php

declare(strict_types=1);

namespace App\Application\HR\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateDesignationCommand implements Command
{
    public function __construct(
        public readonly string $designationId,
        public readonly string $tenantId,
        public readonly ?string $name,
        public readonly ?string $code,
        public readonly ?string $description,
        public readonly ?int $grade,
        public readonly ?int $minSalary,
        public readonly ?int $maxSalary,
        public readonly ?bool $isActive,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            designationId: $dto->designationId ?? throw new \InvalidArgumentException('designationId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            name: $dto->name,
            code: $dto->code,
            description: $dto->description,
            grade: $dto->grade,
            minSalary: $dto->minSalary,
            maxSalary: $dto->maxSalary,
            isActive: $dto->isActive,
        );
    }
}

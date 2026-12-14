<?php

declare(strict_types=1);

namespace App\Application\HR\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class CreateDesignationCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $code,
        public readonly string $description,
        public readonly int $grade,
        public readonly int $minSalary,
        public readonly int $maxSalary,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            name: $dto->name ?? throw new \InvalidArgumentException('name is required'),
            code: $dto->code ?? throw new \InvalidArgumentException('code is required'),
            description: $dto->description ?? throw new \InvalidArgumentException('description is required'),
            grade: $dto->grade ?? throw new \InvalidArgumentException('grade is required'),
            minSalary: $dto->minSalary ?? throw new \InvalidArgumentException('minSalary is required'),
            maxSalary: $dto->maxSalary ?? throw new \InvalidArgumentException('maxSalary is required'),
        );
    }
}

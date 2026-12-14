<?php

declare(strict_types=1);

namespace App\Application\HR\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateDepartmentCommand implements Command
{
    public function __construct(
        public readonly string $departmentId,
        public readonly string $tenantId,
        public readonly ?string $name,
        public readonly ?string $code,
        public readonly ?string $description,
        public readonly ?string $parentId,
        public readonly ?string $headId,
        public readonly ?bool $isActive,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            departmentId: $dto->departmentId ?? throw new \InvalidArgumentException('departmentId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            name: $dto->name,
            code: $dto->code,
            description: $dto->description,
            parentId: $dto->parentId,
            headId: $dto->headId,
            isActive: $dto->isActive,
        );
    }
}

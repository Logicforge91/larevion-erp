<?php

declare(strict_types=1);

namespace App\Application\Identity\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Identity\Role;

final class RoleDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $guardName,
        public readonly ?string $description,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            guardName: $data['guard_name'],
            description: $data['description'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Role $role): self
    {
        return new self(
            id: $role->id,
            name: $role->name,
            guardName: $role->guard_name,
            description: $role->description,
            createdAt: $role->created_at?->toISOString(),
            updatedAt: $role->updated_at?->toISOString(),
        );
    }
}

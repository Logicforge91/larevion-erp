<?php

declare(strict_types=1);

namespace App\Application\Finance\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Finance\ChartOfAccount;

final class ChartOfAccountDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $code,
        public readonly string $name,
        public readonly string $type,
        public readonly string $subType,
        public readonly ?string $parentId,
        public readonly string $description,
        public readonly bool $isActive,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            code: $data['code'],
            name: $data['name'],
            type: $data['type'],
            subType: $data['sub_type'],
            parentId: $data['parent_id'] ?? null,
            description: $data['description'],
            isActive: $data['is_active'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(ChartOfAccount $account): self
    {
        return new self(
            id: $account->id->value,
            tenantId: $account->tenant_id,
            code: $account->code,
            name: $account->name,
            type: $account->type,
            subType: $account->sub_type,
            parentId: $account->parent_id,
            description: $account->description,
            isActive: $account->is_active,
            createdAt: $account->created_at?->toISOString(),
            updatedAt: $account->updated_at?->toISOString(),
        );
    }
}

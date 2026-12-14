<?php

declare(strict_types=1);

namespace App\Application\Payroll\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Payroll\Entities\SalaryComponent;

final class SalaryComponentDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $code,
        public readonly string $name,
        public readonly string $description,
        public readonly string $type,
        public readonly bool $isTaxable,
        public readonly bool $isStatutory,
        public readonly int $displayOrder,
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
            description: $data['description'],
            type: $data['type'],
            isTaxable: (bool) $data['is_taxable'],
            isStatutory: (bool) $data['is_statutory'],
            displayOrder: $data['display_order'],
            isActive: (bool) $data['is_active'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(SalaryComponent $component): self
    {
        return new self(
            id: $component->id,
            tenantId: $component->tenant_id,
            code: $component->code,
            name: $component->name,
            description: $component->description,
            type: $component->type->value,
            isTaxable: $component->is_taxable,
            isStatutory: $component->is_statutory,
            displayOrder: $component->display_order,
            isActive: $component->is_active,
            createdAt: $component->created_at?->toISOString(),
            updatedAt: $component->updated_at?->toISOString(),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Entities;

use App\Domain\Payroll\ValueObjects\SalaryComponentType;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Str;

final class SalaryComponent extends Entity
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenant_id,
        public readonly string $code,
        public readonly string $name,
        public readonly string $description,
        public readonly SalaryComponentType $type,
        public readonly bool $is_taxable,
        public readonly bool $is_statutory,
        public readonly int $display_order,
        public readonly bool $is_active,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? Str::uuid()->toString(),
            tenant_id: $data['tenant_id'],
            code: $data['code'],
            name: $data['name'],
            description: $data['description'] ?? '',
            type: $data['type'] instanceof SalaryComponentType ? $data['type'] : new SalaryComponentType($data['type']),
            is_taxable: $data['is_taxable'] ?? false,
            is_statutory: $data['is_statutory'] ?? false,
            display_order: $data['display_order'] ?? 0,
            is_active: $data['is_active'] ?? true,
        );
    }

    public function update(array $data): void
    {
        if (isset($data['name'])) {
            $this->name = $data['name'];
        }
        if (isset($data['description'])) {
            $this->description = $data['description'];
        }
        if (isset($data['type'])) {
            $this->type = $data['type'] instanceof SalaryComponentType ? $data['type'] : new SalaryComponentType($data['type']);
        }
        if (isset($data['is_taxable'])) {
            $this->is_taxable = $data['is_taxable'];
        }
        if (isset($data['is_statutory'])) {
            $this->is_statutory = $data['is_statutory'];
        }
        if (isset($data['display_order'])) {
            $this->display_order = $data['display_order'];
        }
        if (isset($data['is_active'])) {
            $this->is_active = $data['is_active'];
        }
    }

    public function isEarning(): bool
    {
        return $this->type->isEarning();
    }

    public function isDeduction(): bool
    {
        return $this->type->isDeduction();
    }
}

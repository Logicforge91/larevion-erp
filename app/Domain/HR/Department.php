<?php

declare(strict_types=1);

namespace App\Domain\HR;

use App\Domain\HR\ValueObjects\DepartmentId;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

/**
 * @property DepartmentId $id
 * @property string $tenant_id
 * @property string $name
 * @property string $code
 * @property string $description
 * @property string|null $parent_id
 * @property string|null $head_id
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Department extends Entity
{
    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'description',
        'parent_id',
        'head_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function create(
        string $tenantId,
        string $name,
        string $code,
        string $description = '',
        ?string $parentId = null
    ): self {
        return new self([
            'id' => DepartmentId::generate()->value,
            'tenant_id' => $tenantId,
            'name' => $name,
            'code' => $code,
            'description' => $description,
            'parent_id' => $parentId,
            'is_active' => true,
        ]);
    }

    public function activate(): void
    {
        $this->is_active = true;
    }

    public function deactivate(): void
    {
        $this->is_active = false;
    }

    public function assignHead(string $employeeId): void
    {
        $this->head_id = $employeeId;
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

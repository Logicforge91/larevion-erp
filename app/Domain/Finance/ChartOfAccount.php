<?php

declare(strict_types=1);

namespace App\Domain\Finance;

use App\Domain\Finance\ValueObjects\AccountId;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

/**
 * @property AccountId $id
 * @property string $tenant_id
 * @property string $code
 * @property string $name
 * @property string $type
 * @property string $sub_type
 * @property string|null $parent_id
 * @property string $description
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ChartOfAccount extends Entity
{
    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'type',
        'sub_type',
        'parent_id',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public const TYPE_ASSET = 'asset';

    public const TYPE_LIABILITY = 'liability';

    public const TYPE_EQUITY = 'equity';

    public const TYPE_INCOME = 'income';

    public const TYPE_EXPENSE = 'expense';

    public static function create(
        string $tenantId,
        string $code,
        string $name,
        string $type,
        string $subType = '',
        ?string $parentId = null,
        string $description = ''
    ): self {
        return new self([
            'id' => AccountId::generate()->value,
            'tenant_id' => $tenantId,
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'sub_type' => $subType,
            'parent_id' => $parentId,
            'description' => $description,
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

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

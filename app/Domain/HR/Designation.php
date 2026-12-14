<?php

declare(strict_types=1);

namespace App\Domain\HR;

use App\Domain\HR\ValueObjects\DesignationId;
use App\Domain\HR\ValueObjects\Money;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

/**
 * @property DesignationId $id
 * @property string $tenant_id
 * @property string $name
 * @property string $code
 * @property string $description
 * @property int $grade
 * @property Money $min_salary
 * @property Money $max_salary
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Designation extends Entity
{
    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'description',
        'grade',
        'min_salary',
        'max_salary',
        'is_active',
    ];

    protected $casts = [
        'min_salary' => 'integer',
        'max_salary' => 'integer',
        'is_active' => 'boolean',
    ];

    public static function create(
        string $tenantId,
        string $name,
        string $code,
        int $grade,
        Money $minSalary,
        Money $maxSalary,
        string $description = ''
    ): self {
        return new self([
            'id' => DesignationId::generate()->value,
            'tenant_id' => $tenantId,
            'name' => $name,
            'code' => $code,
            'description' => $description,
            'grade' => $grade,
            'min_salary' => $minSalary->getAmount(),
            'max_salary' => $maxSalary->getAmount(),
            'is_active' => true,
        ]);
    }

    public function getMinSalary(): Money
    {
        return new Money($this->min_salary);
    }

    public function getMaxSalary(): Money
    {
        return new Money($this->max_salary);
    }

    public function updateSalaryRange(Money $minSalary, Money $maxSalary): void
    {
        $this->min_salary = $minSalary->getAmount();
        $this->max_salary = $maxSalary->getAmount();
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

<?php

declare(strict_types=1);

namespace App\Domain\Finance;

use App\Domain\Finance\ValueObjects\FeeStructureId;
use App\Domain\Finance\ValueObjects\Money;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

/**
 * @property FeeStructureId $id
 * @property string $tenant_id
 * @property string $name
 * @property string $code
 * @property string $description
 * @property string $applicable_for
 * @property Money $amount
 * @property string $frequency
 * @property bool $is_active
 * @property array $rules
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class FeeStructure extends Entity
{
    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'description',
        'applicable_for',
        'amount',
        'frequency',
        'is_active',
        'rules',
    ];

    protected $casts = [
        'amount' => 'integer',
        'is_active' => 'boolean',
        'rules' => 'array',
    ];

    public const FREQUENCY_MONTHLY = 'monthly';

    public const FREQUENCY_QUARTERLY = 'quarterly';

    public const FREQUENCY_HALF_YEARLY = 'half_yearly';

    public const FREQUENCY_YEARLY = 'yearly';

    public const FREQUENCY_ONE_TIME = 'one_time';

    public static function create(
        string $tenantId,
        string $name,
        string $code,
        Money $amount,
        string $frequency = self::FREQUENCY_MONTHLY,
        string $applicableFor = 'all',
        string $description = ''
    ): self {
        return new self([
            'id' => FeeStructureId::generate()->value,
            'tenant_id' => $tenantId,
            'name' => $name,
            'code' => $code,
            'description' => $description,
            'applicable_for' => $applicableFor,
            'amount' => $amount->getAmount(),
            'frequency' => $frequency,
            'is_active' => true,
            'rules' => [],
        ]);
    }

    public function getAmount(): Money
    {
        return new Money($this->amount, $this->getCurrency());
    }

    public function updateAmount(Money $amount): void
    {
        $this->amount = $amount->getAmount();
    }

    public function updateRules(array $rules): void
    {
        $this->rules = $rules;
    }

    public function activate(): void
    {
        $this->is_active = true;
    }

    public function deactivate(): void
    {
        $this->is_active = false;
    }

    protected function getCurrency(): string
    {
        return 'INR';
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

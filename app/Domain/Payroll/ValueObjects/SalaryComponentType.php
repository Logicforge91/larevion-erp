<?php

declare(strict_types=1);

namespace App\Domain\Payroll\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class SalaryComponentType extends ValueObject
{
    public const EARNING = 'earning';

    public const DEDUCTION = 'deduction';

    public const REIMBURSEMENT = 'reimbursement';

    private const VALID_TYPES = [
        self::EARNING,
        self::DEDUCTION,
        self::REIMBURSEMENT,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid salary component type: {$value}");
        }
    }

    protected function properties(): array
    {
        return ['value' => $this->value];
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public static function fromString(string $type): self
    {
        return new self($type);
    }

    public function isEarning(): bool
    {
        return $this->value === self::EARNING;
    }

    public function isDeduction(): bool
    {
        return $this->value === self::DEDUCTION;
    }
}

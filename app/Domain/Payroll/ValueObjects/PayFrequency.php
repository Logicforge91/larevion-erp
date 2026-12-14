<?php

declare(strict_types=1);

namespace App\Domain\Payroll\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class PayFrequency extends ValueObject
{
    public const MONTHLY = 'monthly';

    public const BIWEEKLY = 'biweekly';

    public const WEEKLY = 'weekly';

    public const SEMIMONTHLY = 'semimonthly';

    private const VALID_FREQUENCIES = [
        self::MONTHLY,
        self::BIWEEKLY,
        self::WEEKLY,
        self::SEMIMONTHLY,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_FREQUENCIES, true)) {
            throw new \InvalidArgumentException("Invalid pay frequency: {$value}");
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

    public static function fromString(string $frequency): self
    {
        return new self($frequency);
    }

    public function getPeriodsPerYear(): int
    {
        return match ($this->value) {
            self::WEEKLY => 52,
            self::BIWEEKLY => 26,
            self::SEMIMONTHLY => 24,
            self::MONTHLY => 12,
        };
    }
}

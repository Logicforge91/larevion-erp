<?php

declare(strict_types=1);

namespace App\Domain\Payroll\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class TaxRegime extends ValueObject
{
    public const OLD = 'old';

    public const NEW = 'new';

    private const VALID_REGIMES = [
        self::OLD,
        self::NEW,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_REGIMES, true)) {
            throw new \InvalidArgumentException("Invalid tax regime: {$value}");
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

    public static function fromString(string $regime): self
    {
        return new self($regime);
    }
}

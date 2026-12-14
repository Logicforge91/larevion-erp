<?php

declare(strict_types=1);

namespace App\Domain\HR\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class LeaveType extends ValueObject
{
    public const CASUAL = 'casual';

    public const SICK = 'sick';

    public const ANNUAL = 'annual';

    public const MATERNITY = 'maternity';

    public const PATERNITY = 'paternity';

    public const BEREAVEMENT = 'bereavement';

    public const COMPENSATORY = 'compensatory';

    public const UNPAID = 'unpaid';

    private const VALID_TYPES = [
        self::CASUAL,
        self::SICK,
        self::ANNUAL,
        self::MATERNITY,
        self::PATERNITY,
        self::BEREAVEMENT,
        self::COMPENSATORY,
        self::UNPAID,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid leave type: {$value}");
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

    public function isPaid(): bool
    {
        return in_array($this->value, [
            self::CASUAL,
            self::SICK,
            self::ANNUAL,
            self::MATERNITY,
            self::PATERNITY,
            self::BEREAVEMENT,
            self::COMPENSATORY,
        ], true);
    }
}

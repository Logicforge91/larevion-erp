<?php

declare(strict_types=1);

namespace App\Domain\HR\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class EmploymentStatus extends ValueObject
{
    public const ACTIVE = 'active';

    public const ON_LEAVE = 'on_leave';

    public const SUSPENDED = 'suspended';

    public const TERMINATED = 'terminated';

    public const RETIRED = 'retired';

    public const PROBATION = 'probation';

    private const VALID_STATUSES = [
        self::ACTIVE,
        self::ON_LEAVE,
        self::SUSPENDED,
        self::TERMINATED,
        self::RETIRED,
        self::PROBATION,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid employment status: {$value}");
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

    public static function fromString(string $status): self
    {
        return new self($status);
    }

    public function isActive(): bool
    {
        return $this->value === self::ACTIVE;
    }
}

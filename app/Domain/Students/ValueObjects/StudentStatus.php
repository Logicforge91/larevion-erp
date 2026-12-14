<?php

declare(strict_types=1);

namespace App\Domain\Students\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class StudentStatus extends ValueObject
{
    public const ACTIVE = 'active';

    public const INACTIVE = 'inactive';

    public const GRADUATED = 'graduated';

    public const TRANSFERRED = 'transferred';

    public const SUSPENDED = 'suspended';

    public const EXPELLED = 'expelled';

    public const ON_LEAVE = 'on_leave';

    private const VALID_STATUSES = [
        self::ACTIVE,
        self::INACTIVE,
        self::GRADUATED,
        self::TRANSFERRED,
        self::SUSPENDED,
        self::EXPELLED,
        self::ON_LEAVE,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid student status: {$value}");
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

    public function isTerminal(): bool
    {
        return in_array($this->value, [self::GRADUATED, self::TRANSFERRED, self::EXPELLED], true);
    }
}

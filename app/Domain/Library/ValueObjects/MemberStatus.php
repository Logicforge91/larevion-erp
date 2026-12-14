<?php

declare(strict_types=1);

namespace App\Domain\Library\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class MemberStatus extends ValueObject
{
    public const ACTIVE = 'active';
    public const INACTIVE = 'inactive';
    public const SUSPENDED = 'suspended';
    public const EXPIRED = 'expired';

    private const VALID_STATUSES = [
        self::ACTIVE,
        self::INACTIVE,
        self::SUSPENDED,
        self::EXPIRED,
    ];

    public function __construct(public readonly string $value)
    {
        if (!in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid member status: {$value}");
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
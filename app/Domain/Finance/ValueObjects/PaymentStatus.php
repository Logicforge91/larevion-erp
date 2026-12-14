<?php

declare(strict_types=1);

namespace App\Domain\Finance\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class PaymentStatus extends ValueObject
{
    public const PENDING = 'pending';

    public const COMPLETED = 'completed';

    public const FAILED = 'failed';

    public const REFUNDED = 'refunded';

    public const CANCELLED = 'cancelled';

    private const VALID_STATUSES = [
        self::PENDING,
        self::COMPLETED,
        self::FAILED,
        self::REFUNDED,
        self::CANCELLED,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid payment status: {$value}");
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

    public function isCompleted(): bool
    {
        return $this->value === self::COMPLETED;
    }

    public function isPending(): bool
    {
        return $this->value === self::PENDING;
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Finance\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class InvoiceStatus extends ValueObject
{
    public const PENDING = 'pending';

    public const PARTIALLY_PAID = 'partially_paid';

    public const PAID = 'paid';

    public const OVERDUE = 'overdue';

    public const CANCELLED = 'cancelled';

    public const REFUNDED = 'refunded';

    private const VALID_STATUSES = [
        self::PENDING,
        self::PARTIALLY_PAID,
        self::PAID,
        self::OVERDUE,
        self::CANCELLED,
        self::REFUNDED,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid invoice status: {$value}");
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

    public function isPaid(): bool
    {
        return $this->value === self::PAID;
    }

    public function isPending(): bool
    {
        return in_array($this->value, [self::PENDING, self::PARTIALLY_PAID], true);
    }
}

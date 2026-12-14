<?php

declare(strict_types=1);

namespace App\Domain\Library\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class TransactionStatus extends ValueObject
{
    public const PENDING = 'pending';
    public const COMPLETED = 'completed';
    public const OVERDUE = 'overdue';
    public const CANCELLED = 'cancelled';

    private const VALID_STATUSES = [
        self::PENDING,
        self::COMPLETED,
        self::OVERDUE,
        self::CANCELLED,
    ];

    public function __construct(public readonly string $value)
    {
        if (!in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid transaction status: {$value}");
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

    public function isOverdue(): bool
    {
        return $this->value === self::OVERDUE;
    }
}
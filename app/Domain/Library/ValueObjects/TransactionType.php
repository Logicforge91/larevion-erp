<?php

declare(strict_types=1);

namespace App\Domain\Library\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class TransactionType extends ValueObject
{
    public const ISSUE = 'issue';
    public const RETURN = 'return';
    public const RENEW = 'renew';
    public const RESERVE = 'reserve';
    public const CANCEL_RESERVATION = 'cancel_reservation';
    public const FINE = 'fine';
    public const LOST_BOOK = 'lost_book';

    private const VALID_TYPES = [
        self::ISSUE,
        self::RETURN,
        self::RENEW,
        self::RESERVE,
        self::CANCEL_RESERVATION,
        self::FINE,
        self::LOST_BOOK,
    ];

    public function __construct(public readonly string $value)
    {
        if (!in_array($value, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid transaction type: {$value}");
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
}
<?php

declare(strict_types=1);

namespace App\Domain\Finance\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class PaymentMethod extends ValueObject
{
    public const CASH = 'cash';

    public const CHEQUE = 'cheque';

    public const BANK_TRANSFER = 'bank_transfer';

    public const UPI = 'upi';

    public const CARD = 'card';

    public const ONLINE = 'online';

    public const WALLET = 'wallet';

    public const OTHER = 'other';

    private const VALID_METHODS = [
        self::CASH,
        self::CHEQUE,
        self::BANK_TRANSFER,
        self::UPI,
        self::CARD,
        self::ONLINE,
        self::WALLET,
        self::OTHER,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_METHODS, true)) {
            throw new \InvalidArgumentException("Invalid payment method: {$value}");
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

    public static function fromString(string $method): self
    {
        return new self($method);
    }

    public function isOnline(): bool
    {
        return in_array($this->value, [self::UPI, self::CARD, self::ONLINE, self::WALLET], true);
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Payroll\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class PayslipStatus extends ValueObject
{
    public const GENERATED = 'generated';

    public const APPROVED = 'approved';

    public const PAID = 'paid';

    public const CANCELLED = 'cancelled';

    private const VALID_STATUSES = [
        self::GENERATED,
        self::APPROVED,
        self::PAID,
        self::CANCELLED,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid payslip status: {$value}");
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
}

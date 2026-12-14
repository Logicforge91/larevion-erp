<?php

declare(strict_types=1);

namespace App\Domain\Payroll\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class PayrollStatus extends ValueObject
{
    public const DRAFT = 'draft';

    public const PROCESSING = 'processing';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    private const VALID_STATUSES = [
        self::DRAFT,
        self::PROCESSING,
        self::COMPLETED,
        self::CANCELLED,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid payroll status: {$value}");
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

    public function isDraft(): bool
    {
        return $this->value === self::DRAFT;
    }

    public function isCompleted(): bool
    {
        return $this->value === self::COMPLETED;
    }
}

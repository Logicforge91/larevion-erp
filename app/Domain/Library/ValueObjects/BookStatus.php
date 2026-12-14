<?php

declare(strict_types=1);

namespace App\Domain\Library\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class BookStatus extends ValueObject
{
    public const AVAILABLE = 'available';
    public const ISSUED = 'issued';
    public const RESERVED = 'reserved';
    public const LOST = 'lost';
    public const DAMAGED = 'damaged';
    public const MAINTENANCE = 'maintenance';
    public const WITHDRAWN = 'withdrawn';

    private const VALID_STATUSES = [
        self::AVAILABLE,
        self::ISSUED,
        self::RESERVED,
        self::LOST,
        self::DAMAGED,
        self::MAINTENANCE,
        self::WITHDRAWN,
    ];

    public function __construct(public readonly string $value)
    {
        if (!in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid book status: {$value}");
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

    public function isAvailable(): bool
    {
        return $this->value === self::AVAILABLE;
    }

    public function isIssued(): bool
    {
        return $this->value === self::ISSUED;
    }
}
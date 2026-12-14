<?php

declare(strict_types=1);

namespace App\Domain\Hostel\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class RoomStatus extends ValueObject
{
    public const AVAILABLE = 'available';

    public const OCCUPIED = 'occupied';

    public const PARTIALLY_OCCUPIED = 'partially_occupied';

    public const MAINTENANCE = 'maintenance';

    public const OUT_OF_SERVICE = 'out_of_service';

    private const VALID_STATUSES = [
        self::AVAILABLE,
        self::OCCUPIED,
        self::PARTIALLY_OCCUPIED,
        self::MAINTENANCE,
        self::OUT_OF_SERVICE,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid room status: {$value}");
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
        return $this->value === self::AVAILABLE || $this->value === self::PARTIALLY_OCCUPIED;
    }
}

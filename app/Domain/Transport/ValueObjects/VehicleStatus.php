<?php

declare(strict_types=1);

namespace App\Domain\Transport\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class VehicleStatus extends ValueObject
{
    public const ACTIVE = 'active';

    public const MAINTENANCE = 'maintenance';

    public const OUT_OF_SERVICE = 'out_of_service';

    public const RETIRED = 'retired';

    private const VALID_STATUSES = [
        self::ACTIVE,
        self::MAINTENANCE,
        self::OUT_OF_SERVICE,
        self::RETIRED,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid vehicle status: {$value}");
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

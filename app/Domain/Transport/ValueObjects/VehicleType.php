<?php

declare(strict_types=1);

namespace App\Domain\Transport\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class VehicleType extends ValueObject
{
    public const BUS = 'bus';

    public const VAN = 'van';

    public const CAR = 'car';

    public const MICROBUS = 'microbus';

    public const TEMPO = 'tempo';

    private const VALID_TYPES = [
        self::BUS,
        self::VAN,
        self::CAR,
        self::MICROBUS,
        self::TEMPO,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid vehicle type: {$value}");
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

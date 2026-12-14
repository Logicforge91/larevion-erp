<?php

declare(strict_types=1);

namespace App\Domain\Hostel\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class HostelType extends ValueObject
{
    public const BOYS = 'boys';

    public const GIRLS = 'girls';

    public const CO_ED = 'co_ed';

    public const STAFF = 'staff';

    public const GUEST = 'guest';

    private const VALID_TYPES = [
        self::BOYS,
        self::GIRLS,
        self::CO_ED,
        self::STAFF,
        self::GUEST,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid hostel type: {$value}");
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

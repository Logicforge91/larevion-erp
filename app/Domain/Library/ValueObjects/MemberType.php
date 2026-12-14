<?php

declare(strict_types=1);

namespace App\Domain\Library\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class MemberType extends ValueObject
{
    public const STUDENT = 'student';
    public const TEACHER = 'teacher';
    public const STAFF = 'staff';
    public const EXTERNAL = 'external';

    private const VALID_TYPES = [
        self::STUDENT,
        self::TEACHER,
        self::STAFF,
        self::EXTERNAL,
    ];

    public function __construct(public readonly string $value)
    {
        if (!in_array($value, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid member type: {$value}");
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

    public function getMaxBooksAllowed(): int
    {
        return match ($this->value) {
            self::STUDENT => 3,
            self::TEACHER => 10,
            self::STAFF => 5,
            self::EXTERNAL => 2,
        };
    }

    public function getLoanPeriodDays(): int
    {
        return match ($this->value) {
            self::STUDENT => 14,
            self::TEACHER => 30,
            self::STAFF => 21,
            self::EXTERNAL => 7,
        };
    }
}
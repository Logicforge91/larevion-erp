<?php

declare(strict_types=1);

namespace App\Domain\Communication\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class AudienceType extends ValueObject
{
    public const ALL = 'all';
    public const STUDENTS = 'students';
    public const PARENTS = 'parents';
    public const STAFF = 'staff';
    public const TEACHERS = 'teachers';

    private const VALID_AUDIENCES = [
        self::ALL,
        self::STUDENTS,
        self::PARENTS,
        self::STAFF,
        self::TEACHERS,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_AUDIENCES, true)) {
            throw new \InvalidArgumentException("Invalid audience type: {$value}");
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

    public static function fromString(string $audience): self
    {
        return new self($audience);
    }
}

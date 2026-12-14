<?php

declare(strict_types=1);

namespace App\Domain\Attendance\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class AttendanceStatus extends ValueObject
{
    public const PRESENT = 'present';

    public const ABSENT = 'absent';

    public const LATE = 'late';

    public const EXCUSED = 'excused';

    public const LEFT_EARLY = 'left_early';

    public const HALF_DAY = 'half_day';

    private const VALID_STATUSES = [
        self::PRESENT,
        self::ABSENT,
        self::LATE,
        self::EXCUSED,
        self::LEFT_EARLY,
        self::HALF_DAY,
    ];

    public const SESSION_SCHEDULED = 'scheduled';

    public const SESSION_IN_PROGRESS = 'in_progress';

    public const SESSION_COMPLETED = 'completed';

    public const SESSION_CANCELLED = 'cancelled';

    private const SESSION_STATUSES = [
        self::SESSION_SCHEDULED,
        self::SESSION_IN_PROGRESS,
        self::SESSION_COMPLETED,
        self::SESSION_CANCELLED,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, [...self::VALID_STATUSES, ...self::SESSION_STATUSES], true)) {
            throw new \InvalidArgumentException("Invalid attendance status: {$value}");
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

    public function isPresent(): bool
    {
        return in_array($this->value, [self::PRESENT, self::LATE, self::HALF_DAY], true);
    }

    public function isAbsent(): bool
    {
        return $this->value === self::ABSENT;
    }

    public function isExcused(): bool
    {
        return $this->value === self::EXCUSED;
    }
}

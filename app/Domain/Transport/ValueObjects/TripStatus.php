<?php

declare(strict_types=1);

namespace App\Domain\Transport\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class TripStatus extends ValueObject
{
    public const SCHEDULED = 'scheduled';

    public const IN_PROGRESS = 'in_progress';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const DELAYED = 'delayed';

    private const VALID_STATUSES = [
        self::SCHEDULED,
        self::IN_PROGRESS,
        self::COMPLETED,
        self::CANCELLED,
        self::DELAYED,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid trip status: {$value}");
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

    public function isInProgress(): bool
    {
        return $this->value === self::IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->value === self::COMPLETED;
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Admissions\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class ApplicationStatus extends ValueObject
{
    public const PENDING = 'pending';

    public const UNDER_REVIEW = 'under_review';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const WAITLISTED = 'waitlisted';

    public const CANCELLED = 'cancelled';

    private const VALID_STATUSES = [
        self::PENDING,
        self::UNDER_REVIEW,
        self::APPROVED,
        self::REJECTED,
        self::WAITLISTED,
        self::CANCELLED,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid application status: {$value}");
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

    public function isTerminal(): bool
    {
        return in_array($this->value, [self::APPROVED, self::REJECTED, self::CANCELLED], true);
    }

    public function canTransitionTo(self $newStatus): bool
    {
        $transitions = [
            self::PENDING => [self::UNDER_REVIEW, self::CANCELLED],
            self::UNDER_REVIEW => [self::APPROVED, self::REJECTED, self::WAITLISTED, self::CANCELLED],
            self::WAITLISTED => [self::APPROVED, self::REJECTED, self::CANCELLED],
            self::APPROVED => [],
            self::REJECTED => [],
            self::CANCELLED => [],
        ];

        return in_array($newStatus->value, $transitions[$this->value] ?? [], true);
    }
}

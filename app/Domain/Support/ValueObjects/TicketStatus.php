<?php

declare(strict_types=1);

namespace App\Domain\Support\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class TicketStatus extends ValueObject
{
    public const OPEN = 'open';

    public const IN_PROGRESS = 'in_progress';

    public const WAITING_ON_CUSTOMER = 'waiting_on_customer';

    public const RESOLVED = 'resolved';

    public const CLOSED = 'closed';

    private const VALID_STATUSES = [
        self::OPEN,
        self::IN_PROGRESS,
        self::WAITING_ON_CUSTOMER,
        self::RESOLVED,
        self::CLOSED,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid ticket status: {$value}");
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

    public function isOpen(): bool
    {
        return in_array($this->value, [self::OPEN, self::IN_PROGRESS, self::WAITING_ON_CUSTOMER], true);
    }

    public function isFinal(): bool
    {
        return in_array($this->value, [self::RESOLVED, self::CLOSED], true);
    }
}

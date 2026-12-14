<?php

declare(strict_types=1);

namespace App\Domain\Communication\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class MessageStatus extends ValueObject
{
    public const DRAFT = 'draft';
    public const SCHEDULED = 'scheduled';
    public const SENT = 'sent';
    public const DELIVERED = 'delivered';
    public const READ = 'read';
    public const FAILED = 'failed';
    public const CANCELLED = 'cancelled';

    private const VALID_STATUSES = [
        self::DRAFT,
        self::SCHEDULED,
        self::SENT,
        self::DELIVERED,
        self::READ,
        self::FAILED,
        self::CANCELLED,
    ];

    public function __construct(public readonly string $value)
    {
        if (!in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid message status: {$value}");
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

    public function isRead(): bool
    {
        return $this->value === self::READ;
    }

    public function isSent(): bool
    {
        return in_array($this->value, [self::SENT, self::DELIVERED, self::READ], true);
    }

    public function canBeSent(): bool
    {
        return in_array($this->value, [self::DRAFT, self::SCHEDULED, self::FAILED], true);
    }

    public function isCancelled(): bool
    {
        return $this->value === self::CANCELLED;
    }
}
<?php

declare(strict_types=1);

namespace App\Domain\Support\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class TicketPriority extends ValueObject
{
    public const LOW = 'low';

    public const NORMAL = 'normal';

    public const HIGH = 'high';

    public const URGENT = 'urgent';

    private const ORDER = [self::LOW, self::NORMAL, self::HIGH, self::URGENT];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::ORDER, true)) {
            throw new \InvalidArgumentException("Invalid ticket priority: {$value}");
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

    public static function fromString(string $priority): self
    {
        return new self($priority);
    }

    public function escalate(): self
    {
        $index = array_search($this->value, self::ORDER, true);
        $next = self::ORDER[min($index + 1, count(self::ORDER) - 1)];

        return new self($next);
    }
}

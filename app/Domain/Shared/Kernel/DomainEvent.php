<?php

declare(strict_types=1);

namespace App\Domain\Shared\Kernel;

use DateTimeImmutable;
use Illuminate\Support\Str;

abstract class DomainEvent
{
    public readonly string $eventId;

    public readonly DateTimeImmutable $occurredAt;

    public readonly string $eventName;

    public function __construct()
    {
        $this->eventId = (string) Str::uuid();
        $this->occurredAt = new DateTimeImmutable;
        $this->eventName = static::class;
    }

    /**
     * Get the payload for the event.
     *
     * @return array<string, mixed>
     */
    abstract public function toArray(): array;
}

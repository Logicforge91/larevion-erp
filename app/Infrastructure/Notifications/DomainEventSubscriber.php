<?php

declare(strict_types=1);

namespace App\Infrastructure\Notifications;

use App\Domain\Shared\Kernel\DomainEvent;

/**
 * @template T of DomainEvent
 */
interface DomainEventSubscriber
{
    /**
     * Get the event class this subscriber handles.
     *
     * @return class-string<T>
     */
    public static function handles(): string;

    /**
     * Handle the domain event.
     */
    public function handle(DomainEvent $event): void;
}

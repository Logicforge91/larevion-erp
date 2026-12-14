<?php

declare(strict_types=1);

namespace App\Infrastructure\Notifications;

use App\Domain\Shared\Kernel\DomainEvent;
use Illuminate\Support\Facades\Event;

class EventBus
{
    /**
     * Dispatch a domain event.
     */
    public function dispatch(DomainEvent $event): void
    {
        Event::dispatch($event);
    }

    /**
     * Dispatch multiple domain events.
     *
     * @param  iterable<DomainEvent>  $events
     */
    public function dispatchMany(iterable $events): void
    {
        foreach ($events as $event) {
            $this->dispatch($event);
        }
    }
}

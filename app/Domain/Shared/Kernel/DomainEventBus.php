<?php

declare(strict_types=1);

namespace App\Domain\Shared\Kernel;

final class DomainEventBus
{
    public function dispatch(DomainEvent $event): void
    {
        event($event);
    }

    public function publish(DomainEvent $event): void
    {
        $this->dispatch($event);
    }
}

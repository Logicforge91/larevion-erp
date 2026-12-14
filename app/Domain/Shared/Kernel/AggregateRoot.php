<?php

declare(strict_types=1);

namespace App\Domain\Shared\Kernel;

use Illuminate\Database\Eloquent\Collection;

/**
 * @template T of Entity
 */
abstract class AggregateRoot extends Entity
{
    /**
     * Record a domain event.
     */
    protected function record(DomainEvent $event): void
    {
        $this->domainEvents->push($event);
    }

    /**
     * Get and clear recorded domain events.
     *
     * @return Collection<int, DomainEvent>
     */
    public function pullDomainEvents(): Collection
    {
        $events = $this->domainEvents;
        $this->domainEvents = new Collection;

        return $events;
    }

    /**
     * Check if aggregate has recorded domain events.
     */
    public function hasDomainEvents(): bool
    {
        return ! $this->domainEvents->isEmpty();
    }
}

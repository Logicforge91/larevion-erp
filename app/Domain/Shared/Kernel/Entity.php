<?php

declare(strict_types=1);

namespace App\Domain\Shared\Kernel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

abstract class Entity extends Model
{
    /**
     * @var Collection<int, DomainEvent>
     */
    protected Collection $domainEvents;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->domainEvents = new Collection;
    }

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
     * Check if entity has recorded domain events.
     */
    public function hasDomainEvents(): bool
    {
        return ! $this->domainEvents->isEmpty();
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Shared\Kernel;

use App\Domain\Shared\Kernel\DomainEvent;

abstract class ApplicationService
{
    /**
     * Dispatch domain events from an aggregate.
     *
     * @param  iterable<DomainEvent>  $events
     */
    protected function dispatchEvents(iterable $events): void
    {
        foreach ($events as $event) {
            event($event);
        }
    }

    /**
     * Run a database transaction.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    protected function transaction(callable $callback): mixed
    {
        return \DB::transaction($callback);
    }
}

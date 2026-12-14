<?php

declare(strict_types=1);

namespace App\Application\Shared\Kernel;

/**
 * @template T of Query
 * @template R
 */
interface QueryHandler
{
    /**
     * @param  T  $query
     * @return R
     */
    public function handle(Query $query): mixed;
}

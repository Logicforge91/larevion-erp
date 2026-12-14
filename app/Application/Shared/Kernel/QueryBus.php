<?php

declare(strict_types=1);

namespace App\Application\Shared\Kernel;

use Illuminate\Support\Facades\App;

class QueryBus
{
    /**
     * @template R
     *
     * @return R
     */
    public function ask(Query $query): mixed
    {
        $handler = App::make(QueryHandler::class.'_'.$query::class);

        return $handler->handle($query);
    }
}

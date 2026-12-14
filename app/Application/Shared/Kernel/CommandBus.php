<?php

declare(strict_types=1);

namespace App\Application\Shared\Kernel;

use Illuminate\Support\Facades\App;

class CommandBus
{
    public function dispatch(Command $command): void
    {
        $handler = App::make(CommandHandler::class.'_'.$command::class);
        $handler->handle($command);
    }
}

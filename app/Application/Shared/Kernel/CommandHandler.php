<?php

declare(strict_types=1);

namespace App\Application\Shared\Kernel;

/**
 * @template T of Command
 */
interface CommandHandler
{
    /**
     * @param  T  $command
     */
    public function handle(Command $command): void;
}

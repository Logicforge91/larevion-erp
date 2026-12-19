<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;

#[Signature('app:cache-clear')]
#[Description('Clear the application caches in a safe, deterministic order.')]
class ClearApplicationCaches extends Command
{
    /**
     * @var list<string>
     */
    private const COMMANDS = [
        'config:cache',
        'cache:clear',
        'route:clear',
        'config:clear',
        'optimize:clear',
    ];

    public function handle(Kernel $kernel): int
    {
        foreach (self::COMMANDS as $command) {
            $status = $kernel->call($command, [], $this->output);

            if ($status !== self::SUCCESS) {
                return $status;
            }
        }

        return self::SUCCESS;
    }
}

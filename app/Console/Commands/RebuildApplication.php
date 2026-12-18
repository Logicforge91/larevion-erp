<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;

#[Signature('app:refresh')]
#[Description('Wipe the database, rebuild it, seed it, and refresh application caches.')]
class RebuildApplication extends Command
{
    /**
     * @var array<int, array{0: string, 1: array<string, bool>}>
     */
    private const COMMANDS = [
        ['db:wipe', ['--force' => true]],
        ['migrate', ['--force' => true]],
        ['db:seed', ['--force' => true]],
        ['config:cache', []],
        ['cache:clear', []],
        ['route:clear', []],
        ['config:clear', []],
        ['optimize:clear', []],
    ];

    public function handle(Kernel $kernel): int
    {
        foreach (self::COMMANDS as [$command, $arguments]) {
            $status = $kernel->call($command, $arguments, $this->output);

            if ($status !== self::SUCCESS) {
                return $status;
            }
        }

        return self::SUCCESS;
    }
}

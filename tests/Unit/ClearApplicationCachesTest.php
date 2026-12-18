<?php

namespace Tests\Unit;

use App\Console\Commands\ClearApplicationCaches;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\OutputInterface;

class ClearApplicationCachesTest extends TestCase
{
    public function test_it_runs_cache_commands_in_order(): void
    {
        $calls = [];
        $kernel = $this->createMock(Kernel::class);
        $kernel->method('call')->willReturnCallback(
            function (string $command, array $arguments, ?OutputInterface $outputBuffer = null) use (&$calls): int {
                $calls[] = [$command, $arguments];

                return Command::SUCCESS;
            },
        );

        $status = (new ClearApplicationCaches)->handle($kernel);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame([
            ['config:cache', []],
            ['cache:clear', []],
            ['route:clear', []],
            ['config:clear', []],
            ['optimize:clear', []],
        ], $calls);
    }

    public function test_it_stops_when_a_cache_command_fails(): void
    {
        $calls = [];
        $kernel = $this->createMock(Kernel::class);
        $kernel->method('call')->willReturnCallback(
            function (string $command, array $arguments, ?OutputInterface $outputBuffer = null) use (&$calls): int {
                $calls[] = [$command, $arguments];

                return $command === 'route:clear' ? Command::FAILURE : Command::SUCCESS;
            },
        );

        $status = (new ClearApplicationCaches)->handle($kernel);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertSame([
            ['config:cache', []],
            ['cache:clear', []],
            ['route:clear', []],
        ], $calls);
    }
}

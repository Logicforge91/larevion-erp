<?php

namespace Tests\Unit;

use App\Console\Commands\RebuildApplication;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\OutputInterface;

class RebuildApplicationTest extends TestCase
{
    public function test_it_runs_the_refresh_commands_in_order(): void
    {
        $calls = [];
        $kernel = $this->createMock(Kernel::class);
        $kernel->method('call')->willReturnCallback(
            function (string $command, array $arguments, ?OutputInterface $outputBuffer = null) use (&$calls): int {
                $calls[] = [$command, $arguments];

                return Command::SUCCESS;
            },
        );

        $status = (new RebuildApplication)->handle($kernel);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame([
            ['db:wipe', ['--force' => true]],
            ['migrate', ['--force' => true]],
            ['db:seed', ['--force' => true]],
            ['config:cache', []],
            ['cache:clear', []],
            ['route:clear', []],
            ['config:clear', []],
            ['optimize:clear', []],
        ], $calls);
    }

    public function test_it_stops_when_a_refresh_command_fails(): void
    {
        $calls = [];
        $kernel = $this->createMock(Kernel::class);
        $kernel->method('call')->willReturnCallback(
            function (string $command, array $arguments, ?OutputInterface $outputBuffer = null) use (&$calls): int {
                $calls[] = [$command, $arguments];

                return $command === 'migrate' ? Command::FAILURE : Command::SUCCESS;
            },
        );

        $status = (new RebuildApplication)->handle($kernel);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertSame([
            ['db:wipe', ['--force' => true]],
            ['migrate', ['--force' => true]],
        ], $calls);
    }
}

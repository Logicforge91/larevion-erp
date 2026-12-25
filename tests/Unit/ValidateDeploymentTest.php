<?php

namespace Tests\Unit;

use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ValidateDeploymentTest extends TestCase
{
    public function test_queue_worker_loop_updates_the_shared_heartbeat(): void
    {
        $key = (string) config('deployment.queue_heartbeat_key');
        Cache::forget($key);

        event(new Looping('redis', 'default'));

        $heartbeat = Cache::get($key);

        self::assertIsInt($heartbeat);
        self::assertLessThanOrEqual(time(), $heartbeat);
        self::assertGreaterThan(time() - 5, $heartbeat);
    }
}

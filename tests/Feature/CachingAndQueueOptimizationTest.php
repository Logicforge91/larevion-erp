<?php

namespace Tests\Feature;

use App\Jobs\IdCardGenerationJob;
use App\Jobs\PdfGenerationJob;
use App\Jobs\ProcessAssignmentAttachment;
use App\Jobs\ProcessCourseMedia;
use App\Jobs\SendAssignmentDeadlineReminder;
use App\Jobs\SendAssignmentEvaluatedNotifications;
use App\Jobs\SendAssignmentPublishedNotifications;
use App\Jobs\SendAssignmentSubmittedNotification;
use App\Jobs\SendCourseNotification;
use App\Jobs\SendFeePaymentNotifications;
use App\Jobs\SendFeeReminder;
use App\Models\Tenant;
use App\Notifications\AssignmentDeadlineReminderNotification;
use App\Notifications\AssignmentWorkflowNotification;
use App\Notifications\CoursePublishedNotification;
use App\Notifications\FeeDueReminderNotification;
use App\Notifications\FeePaymentReceivedNotification;
use App\Notifications\LoginOtpNotification;
use App\Notifications\StudentAbsenceNotification;
use App\Notifications\SubscriptionRenewalReminder;
use App\Notifications\UserInvitationNotification;
use App\Support\TenantCache;
use App\Support\TenantContext;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ReflectionClass;
use Tests\TestCase;

class CachingAndQueueOptimizationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, class-string> */
    private function notificationClasses(): array
    {
        return [
            AssignmentDeadlineReminderNotification::class,
            AssignmentWorkflowNotification::class,
            CoursePublishedNotification::class,
            FeeDueReminderNotification::class,
            FeePaymentReceivedNotification::class,
            LoginOtpNotification::class,
            StudentAbsenceNotification::class,
            SubscriptionRenewalReminder::class,
            UserInvitationNotification::class,
        ];
    }

    /** @return array<int, class-string> */
    private function jobClasses(): array
    {
        return [
            IdCardGenerationJob::class,
            PdfGenerationJob::class,
            ProcessAssignmentAttachment::class,
            ProcessCourseMedia::class,
            SendAssignmentDeadlineReminder::class,
            SendAssignmentEvaluatedNotifications::class,
            SendAssignmentPublishedNotifications::class,
            SendAssignmentSubmittedNotification::class,
            SendCourseNotification::class,
            SendFeePaymentNotifications::class,
            SendFeeReminder::class,
        ];
    }

    public function test_tenant_cache_keys_are_isolated_per_tenant(): void
    {
        $cache = app(TenantCache::class);

        $keyOne = $cache->key('school-report', [7, 'student-reports'], 1);
        $keyTwo = $cache->key('school-report', [7, 'student-reports'], 2);

        $this->assertNotSame($keyOne, $keyTwo);
        $this->assertStringStartsWith('tenant:1:', $keyOne);
        $this->assertStringStartsWith('tenant:2:', $keyTwo);

        $this->assertSame('one', $cache->remember('probe', 60, fn (): string => 'one', [], 1));
        $this->assertSame('two', $cache->remember('probe', 60, fn (): string => 'two', [], 2));
        $this->assertSame('one', $cache->remember('probe', 60, fn (): string => 'changed', [], 1));
    }

    public function test_tenant_cache_uses_resolved_tenant_context(): void
    {
        $tenant = Tenant::forceCreate([
            'name' => 'Cache Tenant',
            'slug' => 'cache-tenant',
            'status' => 'active',
        ]);

        app(TenantContext::class)->set($tenant);

        $cache = app(TenantCache::class);

        $this->assertStringStartsWith('tenant:'.$tenant->getKey().':', $cache->key('probe'));
        $this->assertSame($cache->key('probe'), $cache->key('probe', [], (int) $tenant->getKey()));
    }

    public function test_group_version_bump_invalidates_only_that_group(): void
    {
        $cache = app(TenantCache::class);
        $calls = 0;
        $probe = function () use (&$calls): int {
            return ++$calls;
        };

        $this->assertSame(1, $cache->remember('group-a', 60, $probe, [], 5));
        $this->assertSame(1, $cache->remember('group-a', 60, $probe, [], 5));
        // Shared counter: group-b's first computation is call #2.
        $this->assertSame(2, $cache->remember('group-b', 60, $probe, [], 5));

        $this->assertSame(2, $cache->bumpVersion('group-a', 5));

        // Group A recomputes (call #3); group B serves its cached value.
        $this->assertSame(3, $cache->remember('group-a', 60, $probe, [], 5));
        $this->assertSame(2, $cache->remember('group-b', 60, $probe, [], 5));
        $this->assertSame(2, $cache->version('group-a', 5));
        $this->assertSame(1, $cache->version('group-b', 5));
    }

    public function test_first_version_bump_on_a_fresh_group_sticks(): void
    {
        $cache = app(TenantCache::class);

        $this->assertSame(1, $cache->version('fresh-group', 9));
        $this->assertSame(2, $cache->bumpVersion('fresh-group', 9));
        $this->assertSame(2, $cache->version('fresh-group', 9));
        $this->assertSame(3, $cache->bumpVersion('fresh-group', 9));
    }

    public function test_flush_tenant_invalidates_all_groups_for_that_tenant_only(): void
    {
        $cache = app(TenantCache::class);

        $cache->remember('group-a', 60, fn (): string => 'a1', [], 3);
        $cache->remember('group-b', 60, fn (): string => 'b1', [], 3);
        $cache->remember('group-a', 60, fn (): string => 'a-other', [], 4);

        $cache->flushTenant(3);

        $this->assertSame('recomputed', $cache->remember('group-a', 60, fn (): string => 'recomputed', [], 3));
        $this->assertSame('recomputed', $cache->remember('group-b', 60, fn (): string => 'recomputed', [], 3));
        $this->assertSame('a-other', $cache->remember('group-a', 60, fn (): string => 'changed', [], 4));
    }

    public function test_explicit_forget_removes_a_known_entry(): void
    {
        $cache = app(TenantCache::class);

        $this->assertSame('v1', $cache->remember('site-content', 60, fn (): string => 'v1', ['home.title'], 1));
        $this->assertTrue($cache->forget('site-content', ['home.title'], 1));
        $this->assertSame('v2', $cache->remember('site-content', 60, fn (): string => 'v2', ['home.title'], 1));
        $this->assertFalse(Cache::has('never-written-key'));
    }

    public function test_platform_and_user_scopes_are_stable_regardless_of_tenant_context(): void
    {
        $tenant = Tenant::forceCreate([
            'name' => 'Scope Tenant',
            'slug' => 'scope-tenant',
            'status' => 'active',
        ]);
        $context = app(TenantContext::class);
        $cache = app(TenantCache::class);

        $platformKey = $cache->keyForScope('platform', 'shell.school-options');
        $userKey = $cache->keyForScope('user:42', 'shell.tenant-options');

        $context->set($tenant);

        $this->assertSame($platformKey, $cache->keyForScope('platform', 'shell.school-options'));
        $this->assertSame($userKey, $cache->keyForScope('user:42', 'shell.tenant-options'));
        $this->assertStringStartsWith('tenant:'.$tenant->getKey().':', $cache->key('shell.school-options'));
    }

    public function test_every_notification_is_queued_with_retries(): void
    {
        foreach ($this->notificationClasses() as $class) {
            $this->assertTrue(is_subclass_of($class, ShouldQueue::class), "{$class} must implement ShouldQueue");

            $defaults = (new ReflectionClass($class))->getDefaultProperties();
            $this->assertGreaterThanOrEqual(1, $defaults['tries'] ?? 0, "{$class} must declare tries");
            $this->assertNotEmpty($defaults['backoff'] ?? null, "{$class} must declare a backoff schedule");
        }
    }

    public function test_every_job_is_unique_queued_and_time_bounded(): void
    {
        $retryAfter = min(
            (int) config('queue.connections.redis.retry_after'),
            (int) config('queue.connections.database.retry_after'),
        );

        foreach ($this->jobClasses() as $class) {
            $this->assertTrue(is_subclass_of($class, ShouldQueue::class), "{$class} must implement ShouldQueue");
            $this->assertTrue(is_subclass_of($class, ShouldBeUnique::class), "{$class} must implement ShouldBeUnique");

            $defaults = (new ReflectionClass($class))->getDefaultProperties();
            $this->assertGreaterThanOrEqual(1, $defaults['tries'] ?? 0, "{$class} must declare tries");
            $this->assertNotEmpty($defaults['backoff'] ?? null, "{$class} must declare a backoff schedule");
            $this->assertNotEmpty($defaults['uniqueFor'] ?? null, "{$class} must declare uniqueFor");
            $this->assertGreaterThan(0, $defaults['timeout'] ?? 0, "{$class} must declare a timeout");
            $this->assertLessThanOrEqual(
                $retryAfter,
                $defaults['timeout'],
                "{$class} timeout must not exceed queue retry_after ({$retryAfter}s)",
            );
        }
    }

    public function test_redis_backed_cache_queue_and_session_are_configured(): void
    {
        $this->assertSame('redis', config('cache.stores.redis.driver'));
        $this->assertSame('redis', config('queue.connections.redis.driver'));
        $this->assertSame('redis', config('cache.stores.failover.stores')[0]);
        $this->assertContains('database', config('cache.stores.failover.stores'));
        $this->assertSame('redis', config('session.store'));
        $this->assertGreaterThanOrEqual(300, (int) config('queue.connections.redis.retry_after'));
        $this->assertTrue((bool) config('queue.connections.redis.after_commit'));
    }

    public function test_scheduled_commands_cannot_run_twice_concurrently_or_on_two_servers(): void
    {
        $events = app(Schedule::class)->events();

        $this->assertNotEmpty($events);

        $commands = collect($events)->map(fn ($event): string => (string) ($event->command ?? ''))->implode(' ');

        foreach (['subscriptions:check-expired', 'fees:send-reminders', 'failed-jobs:report', 'queue:prune-failed'] as $expected) {
            $this->assertStringContainsString($expected, $commands);
        }

        foreach ($events as $event) {
            $this->assertTrue($event->onOneServer, 'Every scheduled event must run on one server only.');
            $this->assertTrue($event->withoutOverlapping, 'Every scheduled event must be overlap-guarded.');
        }
    }

    public function test_failed_jobs_report_exits_zero_below_threshold_and_non_zero_above_it(): void
    {
        $this->artisan('failed-jobs:report --hours=24 --threshold=5')->assertExitCode(0);

        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'redis',
            'queue' => 'notifications',
            'payload' => json_encode([
                'displayName' => SendFeeReminder::class,
                'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                'data' => ['commandName' => SendFeeReminder::class],
            ]),
            'exception' => 'RuntimeException: smtp down',
            'failed_at' => now(),
        ]);

        $this->artisan('failed-jobs:report --hours=24 --threshold=5')->assertExitCode(0);
        $this->artisan('failed-jobs:report --hours=24 --threshold=1')->assertExitCode(1);
    }

    public function test_failed_jobs_report_ignores_failures_outside_the_window(): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => SendFeeReminder::class]),
            'exception' => 'RuntimeException: old failure',
            'failed_at' => now()->subDays(30),
        ]);

        $this->artisan('failed-jobs:report --hours=24 --threshold=1')->assertExitCode(0);
    }
}

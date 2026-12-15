<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordResetNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use ReflectionClass;
use Tests\TestCase;

class QueuedAuthNotificationsTest extends TestCase
{
    public function test_auth_emails_are_queued_with_retries(): void
    {
        foreach ([PasswordResetNotification::class, VerifyEmailNotification::class] as $class) {
            $this->assertTrue(is_subclass_of($class, ShouldQueue::class), "{$class} must implement ShouldQueue");

            $defaults = (new ReflectionClass($class))->getDefaultProperties();
            $this->assertGreaterThanOrEqual(1, $defaults['tries'] ?? 0, "{$class} must declare tries");
            $this->assertNotEmpty($defaults['backoff'] ?? null, "{$class} must declare a backoff schedule");

            $notification = $class === PasswordResetNotification::class
                ? new $class('test-token')
                : new $class;

            $this->assertSame('notifications', $notification->queue, "{$class} must use the notifications queue");
        }
    }

    public function test_user_sends_queued_password_reset_and_verification_notifications(): void
    {
        Notification::fake();

        $user = new User;
        $user->forceFill(['email' => 'person@example.test']);

        $user->sendPasswordResetNotification('test-token');
        $user->sendEmailVerificationNotification();

        Notification::assertSentTo($user, PasswordResetNotification::class, function (PasswordResetNotification $notification): bool {
            return $notification->token === 'test-token'
                && $notification->queue === 'notifications';
        });
        Notification::assertSentTo($user, VerifyEmailNotification::class, function (VerifyEmailNotification $notification): bool {
            return $notification->queue === 'notifications';
        });
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_username_and_use_a_bearer_token(): void
    {
        $user = User::factory()->create(['username' => 'amina', 'email' => 'amina@example.test', 'password' => 'SafePass12345']);
        $response = $this->postJson('/api/v1/auth/login', ['login' => 'amina', 'password' => 'SafePass12345'])->assertOk();
        $token = $response->json('data.token');
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_inactive_users_cannot_login_and_failed_attempts_are_recorded(): void
    {
        $user = User::factory()->create(['email' => 'blocked@example.test', 'password' => 'SafePass12345', 'is_active' => false]);
        $this->postJson('/api/v1/auth/login', ['login' => $user->email, 'password' => 'SafePass12345'])->assertUnprocessable();
        $this->assertDatabaseHas('login_attempts', ['login' => $user->email, 'successful' => false]);
    }

    public function test_mfa_enabled_users_must_verify_email_otp_before_receiving_a_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'mfa@example.test', 'password' => 'SafePass12345', 'mfa_enabled' => true]);
        $this->postJson('/api/v1/auth/login', ['login' => $user->email, 'password' => 'SafePass12345'])->assertStatus(202);
        Notification::assertSentOnDemand(LoginOtpNotification::class);
    }
}

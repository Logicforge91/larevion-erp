<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class WebAuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_sign_in_accepts_a_username_and_records_the_attempt(): void
    {
        $user = User::factory()->create([
            'username' => 'teacher.maya',
            'role' => 'teacher',
            'password' => 'TeacherSecure123',
        ]);

        $this->post(route('module.login.store', ['module' => 'teacher']), [
            'login' => 'TEACHER.MAYA',
            'password' => 'TeacherSecure123',
        ])->assertRedirect(route('teacher.portal', [], false));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('login_attempts', ['login' => 'teacher.maya', 'successful' => true]);
    }

    public function test_mfa_sign_in_requires_a_valid_email_code_before_establishing_a_session(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'role' => 'teacher',
            'password' => 'TeacherSecure123',
        ]);
        $user->forceFill(['mfa_enabled' => true])->save();

        $this->post(route('module.login.store', ['module' => 'teacher']), [
            'login' => $user->email,
            'password' => 'TeacherSecure123',
        ])->assertRedirect(route('auth.challenge', [], false));
        $this->assertGuest();

        $code = null;
        Notification::assertSentOnDemand(LoginOtpNotification::class, function (LoginOtpNotification $notification) use (&$code): bool {
            $code = $notification->code;

            return true;
        });

        $this->get(route('auth.challenge'))->assertOk()->assertSee('Verify it’s you');
        $this->post(route('auth.challenge.otp'), ['code' => $code])
            ->assertRedirect(route('teacher.portal', [], false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_password_reset_changes_the_password_and_revokes_bearer_tokens(): void
    {
        $user = User::factory()->create(['password' => 'OldSecurePassword123']);
        $token = Password::broker()->createToken($user);
        DB::table('personal_access_tokens')->insert([
            'user_id' => $user->id,
            'name' => 'test session',
            'token_hash' => hash('sha256', 'existing-token'),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('password.reset', ['token' => $token]).'?email='.urlencode($user->email))
            ->assertOk()
            ->assertSee('Choose a new password');
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecurePassword123',
            'password_confirmation' => 'NewSecurePassword123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(password_verify('NewSecurePassword123', $user->fresh()->password));
        $this->assertDatabaseMissing('personal_access_tokens', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_forgot_password_response_does_not_disclose_whether_an_email_exists(): void
    {
        $this->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account matches that email, a password reset link will be sent.');
    }
}

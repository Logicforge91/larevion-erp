<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_update_revokes_other_sessions_and_tokens(): void
    {
        $user = User::factory()->create();

        DB::table('sessions')->insert([
            'id' => 'other-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test-agent',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        DB::table('personal_access_tokens')->insert([
            'user_id' => $user->id,
            'tenant_id' => null,
            'name' => 'other-device',
            'token_hash' => hash('sha256', 'plain-token'),
            'expires_at' => now()->addDays(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertRedirect();

        $this->assertFalse(
            DB::table('sessions')->where('id', 'other-session')->exists(),
            'Other web sessions must be revoked on password change.'
        );
        $this->assertFalse(
            DB::table('personal_access_tokens')->where('user_id', $user->id)->exists(),
            'API tokens must be revoked on password change.'
        );
        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
    }

    public function test_password_update_rejects_passwords_shorter_than_twelve_characters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'short1',
                'password_confirmation' => 'short1',
            ])
            ->assertSessionHasErrors('password');
    }
}

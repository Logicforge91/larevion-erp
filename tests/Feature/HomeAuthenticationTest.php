<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HomeAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_links_to_the_role_based_authentication_flow(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('One calm workspace for every part of school life.')
            ->assertSee('Super Admin')
            ->assertSee('School Admin')
            ->assertSee(route('login', ['module' => 'teacher']), false)
            ->assertSee(route('register'), false);
    }

    public function test_login_rejects_a_user_from_the_wrong_selected_module(): void
    {
        $user = User::factory()->create(['role' => 'teacher', 'password' => 'TeacherPass123']);

        $this->post(route('login.store'), [
            'module' => 'parent',
            'email' => $user->email,
            'password' => 'TeacherPass123',
        ])->assertRedirect()
            ->assertSessionHasErrors('module');

        $this->assertGuest();
    }

    public function test_super_admin_can_sign_in_from_the_platform_module(): void
    {
        $user = User::factory()->create([
            'role' => 'super_admin',
            'password' => 'PlatformPass123',
        ]);

        $this->post(route('login.store'), [
            'module' => 'platform',
            'email' => $user->email,
            'password' => 'PlatformPass123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_super_admin_can_register_with_a_platform_invitation(): void
    {
        Notification::fake();
        $token = 'platform-invitation-token';
        DB::table('user_invitations')->insert([
            'email' => 'invited-platform@example.test',
            'role' => 'super_admin',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Super Admin');

        $this->post(route('register.store'), [
            'module' => 'platform',
            'invitation_token' => $token,
            'name' => 'Invited Platform Admin',
            'password' => 'PlatformPass123',
            'password_confirmation' => 'PlatformPass123',
        ])->assertRedirect(route('login', ['module' => 'platform']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'invited-platform@example.test',
            'role' => 'super_admin',
        ]);
        $this->assertGuest();
    }

    public function test_super_admin_can_register_without_a_platform_invitation(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'module' => 'platform',
            'email' => 'platform-without-invitation@example.test',
            'name' => 'Platform Admin',
            'password' => 'PlatformPass123',
            'password_confirmation' => 'PlatformPass123',
        ])->assertRedirect(route('login', ['module' => 'platform']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'platform-without-invitation@example.test',
            'role' => 'super_admin',
        ]);
        $this->assertGuest();
    }

    public function test_non_platform_registration_still_requires_an_invitation_token(): void
    {
        $this->post(route('register.store'), [
            'module' => 'teacher',
            'email' => 'teacher-without-invitation@example.test',
            'name' => 'Uninvited Teacher',
            'password' => 'TeacherPass123',
            'password_confirmation' => 'TeacherPass123',
        ])->assertRedirect()
            ->assertSessionHasErrors('invitation_token');

        $this->assertDatabaseMissing('users', [
            'email' => 'teacher-without-invitation@example.test',
        ]);
        $this->assertGuest();
    }

    public function test_an_invitation_registers_the_selected_module_account(): void
    {
        Notification::fake();
        $token = 'teacher-invitation-token';
        DB::table('user_invitations')->insert([
            'email' => 'invited-teacher@example.test',
            'role' => 'teacher',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post(route('register.store'), [
            'module' => 'teacher',
            'invitation_token' => $token,
            'name' => 'Invited Teacher',
            'password' => 'TeacherPass123',
            'password_confirmation' => 'TeacherPass123',
        ])->assertRedirect(route('login', ['module' => 'teacher']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'invited-teacher@example.test',
            'role' => 'teacher',
        ]);
        $this->assertGuest();
    }

    public function test_dashboard_is_separate_from_the_public_home(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}

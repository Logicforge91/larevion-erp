<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_creates_an_individual_school_scoped_login(): void
    {
        $school = $this->createSchool('Northbridge Academy');
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        $this->actingAs($admin);

        $response = $this->post(route('school-admin.users.store'), [
            'name' => 'Riya Teacher',
            'email' => 'riya@northbridge.example',
            'role' => 'teacher',
            'password' => 'Teaching1234',
            'password_confirmation' => 'Teaching1234',
        ]);

        $createdUser = User::query()->where('email', 'riya@northbridge.example')->firstOrFail();
        $response->assertRedirect(route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'users']));
        $this->assertModelExists($createdUser);
        $this->assertSame($school->id, $createdUser->school_id);
        $this->assertSame('teacher', $createdUser->role);
        $this->assertTrue(Hash::check('Teaching1234', $createdUser->password));
    }

    public function test_multiple_active_accounts_can_sign_in_to_their_role_portals(): void
    {
        $school = $this->createSchool('Riverside School');
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'password' => 'TeacherPass123']);
        $accountant = User::factory()->create(['school_id' => $school->id, 'role' => 'accountant', 'password' => 'AccountsPass123']);

        $this->post(route('login.store'), ['email' => $teacher->email, 'password' => 'TeacherPass123'])
            ->assertRedirect(route('teacher.portal'));
        $this->assertAuthenticatedAs($teacher);
        $this->assertNotNull($teacher->fresh()->last_login_at);

        $this->post(route('account.logout'));
        $this->post(route('login.store'), ['email' => $accountant->email, 'password' => 'AccountsPass123'])
            ->assertRedirect(route('accountant.portal'));
        $this->assertAuthenticatedAs($accountant);
    }

    public function test_login_does_not_redirect_a_user_into_another_roles_workspace(): void
    {
        $school = $this->createSchool('Fern School');
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'password' => 'TeacherPass123']);

        $this->post(route('login.store', ['intended' => '/school-admin']), [
            'email' => $teacher->email,
            'password' => 'TeacherPass123',
        ])->assertRedirect(route('teacher.portal'));
    }

    public function test_disabled_account_cannot_sign_in(): void
    {
        $school = $this->createSchool('Cedar School');
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'password' => 'TeacherPass123', 'is_active' => false]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'TeacherPass123'])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_portal_requires_a_matching_signed_in_account(): void
    {
        $school = $this->createSchool('Hillview School');
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        $accountant = User::factory()->create(['school_id' => $school->id, 'role' => 'accountant']);

        $this->get(route('teacher.portal'))->assertRedirect(route('login'));
        $this->actingAs($accountant)->get(route('teacher.portal'))->assertForbidden();
        $this->actingAs($teacher)->get(route('teacher.portal'))->assertOk();
    }

    public function test_disabled_user_is_signed_out_on_their_next_request(): void
    {
        $school = $this->createSchool('Maple School');
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        $this->actingAs($admin);

        $this->patch(route('school-admin.users.status', ['user' => $teacher->id]), ['is_active' => false])->assertRedirect();
        $this->actingAs($teacher->fresh())
            ->get(route('teacher.portal'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_school_admin_cannot_create_a_privileged_platform_login(): void
    {
        $school = $this->createSchool('Pine School');
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        $this->actingAs($admin);

        $this->post(route('school-admin.users.store'), [
            'name' => 'Platform Owner',
            'email' => 'owner@platform.example',
            'role' => 'super_admin',
            'password' => 'PlatformPass123',
            'password_confirmation' => 'PlatformPass123',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'owner@platform.example']);
    }

    public function test_school_admin_can_disable_a_user_and_the_user_loses_access(): void
    {
        $school = $this->createSchool('Willow School');
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);

        $this->actingAs($admin)
            ->patch(route('school-admin.users.status', ['user' => $teacher->id]), ['is_active' => false])
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $teacher->id, 'is_active' => false]);

        $this->actingAs($teacher->fresh())
            ->get(route('teacher.portal'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_school_admin_cannot_view_or_change_another_school_users(): void
    {
        $firstSchool = $this->createSchool('First School');
        $secondSchool = $this->createSchool('Second School');
        $admin = User::factory()->create(['school_id' => $firstSchool->id, 'role' => 'school_admin']);
        $otherSchoolUser = User::factory()->create(['school_id' => $secondSchool->id, 'role' => 'teacher']);
        $this->actingAs($admin);

        $this->get(route('school-admin.users.index'))->assertOk();
        $this->patch(route('school-admin.users.status', ['user' => $otherSchoolUser->id]), ['is_active' => false])->assertNotFound();
        $this->assertTrue($otherSchoolUser->fresh()->is_active);
    }

    public function test_non_administrator_cannot_open_school_user_management(): void
    {
        $school = $this->createSchool('Harbor School');
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);

        $this->actingAs($teacher)
            ->get(route('school-admin.users.index'))
            ->assertForbidden();
    }

    private function createSchool(string $name): School
    {
        return School::query()->create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'currency' => 'INR',
            'timezone' => 'Asia/Colombo',
            'status' => 'active',
        ]);
    }
}

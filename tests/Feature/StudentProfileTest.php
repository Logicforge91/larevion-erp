<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_create_screen_only_lists_sections_stored_for_the_school(): void
    {
        [$tenant, $school, $admin] = $this->workspace();

        $response = $this->actingAs($admin)
            ->get(route('school-admin.students.create'));

        $response->assertOk()->assertDontSee('value="A"', false);
        $this->assertSame($tenant->id, $school->tenant_id);
    }

    public function test_student_profile_renders_without_fabricated_module_records(): void
    {
        [, $school, $admin] = $this->workspace();
        $student = Student::forceCreate([
            'school_id' => $school->id,
            'admission_number' => 'STU-TEST-000001',
            'first_name' => 'Asha',
            'last_name' => 'Rao',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('school-admin.students.show', ['admissionNumber' => $student->admission_number]));

        $response->assertOk()
            ->assertSee('No examination records')
            ->assertSee('No library loans')
            ->assertSee('Not assigned')
            ->assertDontSee('Assigned teacher')
            ->assertDontSee('System user');
    }

    /**
     * @return array{0: Tenant, 1: School, 2: User}
     */
    private function workspace(): array
    {
        $tenant = Tenant::create([
            'name' => 'Student Profile Tenant',
            'slug' => 'student-profile-tenant',
            'status' => 'active',
        ]);
        $school = School::forceCreate([
            'name' => 'Student Profile School',
            'slug' => 'student-profile-school',
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($tenant);
        $admin = User::forceCreate([
            'name' => 'Platform Owner',
            'email' => 'student-profile-admin@example.test',
            'password' => 'password',
            'role' => 'super_admin',
            'school_id' => null,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id,
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        return [$tenant, $school, $admin];
    }
}

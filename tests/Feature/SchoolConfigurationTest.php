<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AttendancePolicy;
use App\Models\GradeRange;
use App\Models\GradingSystem;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchoolConfigurationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_school_admin_can_save_and_read_the_institution_configuration(): void
    {
        ['school' => $school, 'user' => $admin] = $this->createSchoolAdmin();
        $year = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2027–2028',
            'starts_on' => '2027-04-01',
            'ends_on' => '2028-03-31',
            'is_current' => true,
            'status' => 'open',
        ]);
        $gradingSystem = GradingSystem::query()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->id,
            'name' => 'CBSE grades',
            'code' => 'CBSE-GRADES',
            'pass_percentage' => 33,
        ]);
        GradeRange::query()->create([
            'grading_system_id' => $gradingSystem->id,
            'minimum_percentage' => 90,
            'maximum_percentage' => 100,
            'grade' => 'A1',
            'grade_point' => 10,
        ]);

        $response = $this->actingAs($admin)->putJson('/api/v1/school-configuration', [
            'school' => [
                'name' => 'ABC Public School',
                'timezone' => 'Asia/Colombo',
                'currency' => 'INR',
            ],
            'academic' => [
                'current_year_id' => $year->id,
                'curriculum' => 'CBSE',
                'grading' => 'grades',
                'grading_system_id' => $gradingSystem->id,
                'working_days' => [1, 2, 3, 4, 5, 6],
                'school_start_time' => '09:00',
                'school_end_time' => '16:00',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.school.name', 'ABC Public School')
            ->assertJsonPath('data.academic.current_year_id', $year->id)
            ->assertJsonPath('data.academic.curriculum', 'CBSE')
            ->assertJsonPath('data.academic.grading', 'grades')
            ->assertJsonPath('data.academic.working_days', [1, 2, 3, 4, 5, 6])
            ->assertJsonPath('data.academic.school_start_time', '09:00')
            ->assertJsonPath('data.academic.school_end_time', '16:00');

        $this->assertDatabaseHas('school_settings', ['school_id' => $school->id, 'key' => 'academic.curriculum']);
        $this->assertDatabaseHas('attendance_policies', ['school_id' => $school->id]);
        $this->assertTrue($year->refresh()->is_current);
        $this->assertTrue($gradingSystem->refresh()->is_default);
        $policy = AttendancePolicy::withoutGlobalScopes()->where('school_id', $school->id)->firstOrFail();
        $this->assertSame([1, 2, 3, 4, 5, 6], $policy->working_days);
        $this->assertSame('09:00', substr((string) $policy->late_after, 0, 5));
        $this->assertSame('16:00', substr((string) $policy->early_before, 0, 5));

        $this->actingAs($admin)
            ->getJson('/api/v1/school-configuration')
            ->assertOk()
            ->assertJsonPath('data.grading_systems.0.id', $gradingSystem->id)
            ->assertJsonPath('data.grading_systems.0.grade_ranges.0.grade', 'A1');
    }

    public function test_school_configuration_cannot_reference_another_tenant(): void
    {
        ['user' => $admin] = $this->createSchoolAdmin('one');
        ['school' => $otherSchool] = $this->createSchoolAdmin('two');
        $otherYear = AcademicYear::query()->create([
            'school_id' => $otherSchool->id,
            'name' => 'Other year',
            'starts_on' => '2027-04-01',
            'ends_on' => '2028-03-31',
            'is_current' => true,
            'status' => 'open',
        ]);

        $this->actingAs($admin)
            ->putJson('/api/v1/school-configuration', ['academic' => ['current_year_id' => $otherYear->id]])
            ->assertNotFound();
    }

    public function test_school_admin_can_configure_academic_defaults_from_the_workspace(): void
    {
        ['school' => $school, 'user' => $admin] = $this->createSchoolAdmin();

        $this->actingAs($admin)
            ->get(route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'academic']))
            ->assertOk()
            ->assertSee('Institution academic configuration');

        $this->actingAs($admin)
            ->patch(route('school-admin.settings.update', ['screen' => 'academic']), [
                'curriculum' => 'ICSE',
                'grading' => 'grades',
                'promotion' => 'manual',
                'working_days' => [1, 2, 3, 4, 5, 6],
                'school_start_time' => '09:00',
                'school_end_time' => '16:00',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Academic settings updated successfully.');

        $this->assertDatabaseHas('school_settings', ['school_id' => $school->id, 'key' => 'academic.curriculum']);
        $this->assertSame('ICSE', SchoolSetting::withoutGlobalScopes()->where('school_id', $school->id)->where('key', 'academic.curriculum')->firstOrFail()->value);
    }

    /**
     * @return array{tenant: Tenant, school: School, user: User}
     */
    private function createSchoolAdmin(string $suffix = ''): array
    {
        $slug = 'school-config-'.($suffix !== '' ? $suffix.'-' : '').Str::lower(Str::random(8));
        $tenant = Tenant::query()->create([
            'name' => 'School Configuration Test '.Str::upper(Str::random(5)),
            'slug' => $slug,
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => 'school_admin',
            'status' => 'active',
        ]);

        return compact('tenant', 'school', 'user');
    }
}

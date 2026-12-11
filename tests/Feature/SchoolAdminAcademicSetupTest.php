<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicHoliday;
use App\Models\AcademicSection;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchoolAdminAcademicSetupTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_school_admin_can_configure_the_academic_workspace(): void
    {
        ['school' => $school, 'user' => $admin] = $this->createSchoolAdmin();
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);

        $yearResponse = $this->actingAs($admin)->postJson('/api/v1/academic-years', [
            'name' => '2027 Academic Year',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'is_current' => true,
        ]);

        $yearResponse->assertCreated()->assertJsonPath('data.name', '2027 Academic Year');
        $year = AcademicYear::withoutGlobalScopes()->findOrFail($yearResponse->json('data.id'));
        $this->assertModelExists($year);

        $classResponse = $this->actingAs($admin)->postJson('/api/v1/classes', [
            'academic_year_id' => $year->id,
            'name' => 'Grade 8',
            'code' => 'G8',
            'capacity' => 40,
        ]);

        $classResponse->assertCreated()->assertJsonPath('data.code', 'G8');
        $class = AcademicClass::withoutGlobalScopes()->findOrFail($classResponse->json('data.id'));
        $this->assertModelExists($class);

        $subjectResponse = $this->actingAs($admin)->postJson('/api/v1/subjects', [
            'code' => 'MAT',
            'name' => 'Mathematics',
            'type' => 'core',
            'maximum_marks' => 100,
        ]);

        $subjectResponse->assertCreated()->assertJsonPath('data.name', 'Mathematics');
        $subject = Subject::withoutGlobalScopes()->findOrFail($subjectResponse->json('data.id'));
        $this->assertModelExists($subject);

        $sectionResponse = $this->actingAs($admin)->postJson('/api/v1/classes/'.$class->id.'/sections', [
            'name' => 'A',
            'room' => 'Room 8A',
            'capacity' => 40,
            'class_teacher_id' => $teacher->id,
        ]);

        $sectionResponse->assertCreated()->assertJsonPath('data.name', 'A');
        $this->assertModelExists(AcademicSection::withoutGlobalScopes()->findOrFail($sectionResponse->json('data.id')));

        $allocationResponse = $this->actingAs($admin)->postJson('/api/v1/teacher-allocations', [
            'academic_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'periods_per_week' => 5,
        ]);

        $allocationResponse->assertCreated()->assertJsonPath('data.periods_per_week', 5);

        $holidayResponse = $this->actingAs($admin)->postJson('/api/v1/holidays', [
            'academic_year_id' => $year->id,
            'name' => 'Founders Day',
            'starts_on' => '2027-02-04',
            'ends_on' => '2027-02-04',
            'type' => 'holiday',
        ]);

        $holidayResponse->assertCreated()->assertJsonPath('data.name', 'Founders Day');
        $this->assertModelExists(AcademicHoliday::withoutGlobalScopes()->findOrFail($holidayResponse->json('data.id')));
    }

    public function test_academic_setup_rejects_cross_tenant_records(): void
    {
        ['user' => $admin] = $this->createSchoolAdmin('one');
        ['school' => $otherSchool] = $this->createSchoolAdmin('two');
        $otherYear = AcademicYear::withoutGlobalScopes()->create([
            'school_id' => $otherSchool->id,
            'name' => 'Other School Year',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'is_current' => true,
            'status' => 'open',
        ]);

        $this->actingAs($admin)->patchJson('/api/v1/academic-years/'.$otherYear->id, [
            'name' => 'Should Not Be Visible',
        ])->assertNotFound();

        $this->assertDatabaseHas('academic_years', [
            'id' => $otherYear->id,
            'name' => 'Other School Year',
        ]);
    }

    public function test_academic_setup_requires_authentication(): void
    {
        $this->getJson('/api/v1/academic-years')->assertUnauthorized();
    }

    public function test_teacher_cannot_create_an_academic_year(): void
    {
        ['school' => $school, 'tenant' => $tenant] = $this->createSchoolAdmin();
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $teacher->id,
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $this->actingAs($teacher)->postJson('/api/v1/academic-years', [
            'name' => '2027 Academic Year',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
        ])->assertForbidden();
    }

    public function test_school_admin_can_prepare_the_next_year_from_a_closed_year(): void
    {
        ['school' => $school, 'user' => $admin] = $this->createSchoolAdmin();
        $year = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2026 Academic Year',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'is_current' => true,
            'status' => 'closed',
            'closed_at' => now(),
        ]);
        $class = AcademicClass::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 8',
            'code' => 'G8',
            'capacity' => 40,
            'is_active' => true,
        ]);
        AcademicSection::query()->create([
            'school_id' => $school->id,
            'academic_class_id' => $class->id,
            'name' => 'A',
            'capacity' => 40,
        ]);
        AcademicTerm::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Term 1',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-06-30',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($admin)->postJson('/api/v1/academic-years/'.$year->id.'/prepare-next', [
            'name' => '2027 Academic Year',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
        ]);

        $response->assertCreated()->assertJsonPath('data.name', '2027 Academic Year');
        $nextYear = AcademicYear::withoutGlobalScopes()->where('school_id', $school->id)->where('name', '2027 Academic Year')->firstOrFail();
        $nextClass = AcademicClass::withoutGlobalScopes()->where('academic_year_id', $nextYear->id)->where('code', 'G8')->firstOrFail();
        $this->assertDatabaseHas('academic_sections', ['academic_class_id' => $nextClass->id, 'name' => 'A']);
        $this->assertDatabaseHas('academic_terms', ['academic_year_id' => $nextYear->id, 'name' => 'Term 1', 'starts_on' => '2027-01-01', 'ends_on' => '2027-06-30', 'status' => 'planned']);
        $this->assertTrue($nextYear->is_current);
        $this->assertFalse($year->refresh()->is_current);
    }

    /**
     * @return array{tenant: Tenant, school: School, user: User}
     */
    private function createSchoolAdmin(string $suffix = ''): array
    {
        $slug = 'school-admin-'.($suffix !== '' ? $suffix.'-' : '').Str::lower(Str::random(8));
        $tenant = Tenant::query()->create([
            'name' => 'School Admin Test '.Str::upper(Str::random(5)),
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

<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\AcademicManagementService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AcademicCalendarWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_can_create_academic_year(): void
    {
        [$tenant, $school, $user] = $this->schoolWorkspace();
        $this->resolveTenantHost($tenant);
        $this->actingAs($user)->withServerVariables(['HTTP_HOST' => $this->tenantHost()])
            ->postJson('/api/v1/academic-years', [
                'name' => '2027 / 28',
                'starts_on' => '2027-01-01',
                'ends_on' => '2027-12-31',
                'is_current' => true,
            ])->assertCreated()->assertJsonPath('data.is_current', true);

        $this->assertDatabaseHas('academic_years', ['school_id' => $school->id, 'name' => '2027 / 28', 'is_current' => true]);
    }

    public function test_school_admin_cannot_create_overlapping_academic_years(): void
    {
        [$tenant, $school, $user] = $this->schoolWorkspace();
        $this->resolveTenantHost($tenant);
        AcademicYear::query()->create(['school_id' => $school->id, 'name' => '2026 / 27', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open']);

        $this->actingAs($user)->withServerVariables(['HTTP_HOST' => $this->tenantHost()])
            ->postJson('/api/v1/academic-years', [
                'name' => '2026-2027 duplicate range',
                'starts_on' => '2026-11-01',
                'ends_on' => '2027-10-31',
            ])->assertUnprocessable();
    }

    public function test_term_must_be_inside_its_year_and_must_not_overlap(): void
    {
        [$tenant, $school, $user] = $this->schoolWorkspace();
        $this->resolveTenantHost($tenant);
        $year = AcademicYear::query()->create(['school_id' => $school->id, 'name' => '2027', 'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31', 'status' => 'open']);
        $this->actingAs($user)->withServerVariables(['HTTP_HOST' => $this->tenantHost()])
            ->postJson('/api/v1/academic-terms', ['academic_year_id' => $year->id, 'name' => 'Term 1', 'starts_on' => '2026-12-20', 'ends_on' => '2027-03-30'])
            ->assertUnprocessable();
    }

    public function test_teacher_allocation_requires_an_active_teacher_in_the_same_school(): void
    {
        [$tenant, $school, $user] = $this->schoolWorkspace();
        $this->resolveTenantHost($tenant);
        $year = AcademicYear::query()->create(['school_id' => $school->id, 'name' => '2027', 'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31', 'status' => 'open']);
        $class = AcademicClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Grade 5', 'code' => 'G5', 'capacity' => 30]);
        $subject = Subject::query()->create(['school_id' => $school->id, 'name' => 'Mathematics', 'code' => 'MATH', 'type' => 'core', 'maximum_marks' => 100]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'is_active' => true]);
        $differentSchoolTeacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);

        $this->actingAs($user)->withServerVariables(['HTTP_HOST' => $this->tenantHost()])
            ->postJson('/api/v1/teacher-allocations', [
                'academic_class_id' => $class->id,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'periods_per_week' => 4,
            ])->assertCreated()->assertJsonPath('data.teacher_id', $teacher->id);

        $this->assertDatabaseHas('subject_allocations', [
            'school_id' => $school->id,
            'academic_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($user)->withServerVariables(['HTTP_HOST' => $this->tenantHost()])
            ->postJson('/api/v1/teacher-allocations', [
                'academic_class_id' => $class->id,
                'subject_id' => $subject->id,
                'teacher_id' => $differentSchoolTeacher->id,
                'periods_per_week' => 4,
            ])->assertUnprocessable();
    }

    public function test_future_or_current_terms_prevent_closing_the_year(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Closing School', 'slug' => 'closing-school', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        app(TenantContext::class)->set($tenant);
        $year = AcademicYear::query()->create(['school_id' => $school->id, 'name' => 'Future', 'starts_on' => today()->toDateString(), 'ends_on' => today()->addMonths(6)->toDateString(), 'status' => 'open']);
        $year->terms()->create(['school_id' => $school->id, 'name' => 'Term 1', 'starts_on' => today()->toDateString(), 'ends_on' => today()->addMonth()->toDateString()]);

        $this->expectException(HttpException::class);
        app(AcademicManagementService::class)->closeYear($school, $year);
    }

    /** @return array{Tenant, School, User} */
    private function schoolWorkspace(): array
    {
        $tenant = Tenant::query()->create(['name' => 'Calendar School', 'slug' => 'calendar', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'school_admin', 'status' => 'active']);

        return [$tenant, $school, $user];
    }

    private function resolveTenantHost(Tenant $tenant): void
    {
        app(TenantContext::class)->set($tenant);
        $baseHost = (string) parse_url(config('app.url'), PHP_URL_HOST);
        $tenant->domains()->create([
            'domain' => 'calendar.'.$baseHost,
            'is_primary' => true,
            'verified_at' => now(),
        ]);
    }

    private function tenantHost(): string
    {
        return 'calendar.'.parse_url(config('app.url'), PHP_URL_HOST);
    }
}

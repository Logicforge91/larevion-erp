<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AdmissionStatusHistory;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\StudentGuardian;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\AdmissionManagementService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class ParentAdmissionApplicationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_parent_can_submit_a_class_application_and_see_its_status_timeline(): void
    {
        ['tenant' => $tenant, 'school' => $school, 'parent' => $parent] = $this->parentWorkspace();
        AcademicClass::query()->create([
            'school_id' => $school->id,
            'name' => 'Grade 4',
            'code' => 'G4',
            'capacity' => 30,
            'is_active' => true,
        ]);
        app(TenantContext::class)->set($tenant);

        $response = $this->actingAs($parent)->post(route('parent.applications.store'), [
            'first_name' => 'Aarav',
            'last_name' => 'Parent',
            'date_of_birth' => '2017-05-12',
            'gender' => 'Male',
            'admission_date' => now()->toDateString(),
            'class' => 'Grade 4',
            'section' => '',
            'guardian_name' => 'Parent User',
            'relationship' => 'Father',
            'guardian_phone' => '+94 77 123 4567',
            'guardian_email' => $parent->email,
            'address' => '12 School Road',
            'previous_school' => 'Previous School',
            'previous_grade' => 'Year 3',
            'curriculum' => 'National curriculum',
            'learning_support' => 'No',
            'academic_notes' => 'Application submitted by the parent.',
            'student_photo' => UploadedFile::fake()->image('student.jpg'),
            'birth_certificate' => UploadedFile::fake()->create('birth-certificate.pdf', 20, 'application/pdf'),
        ]);

        $response->assertRedirect(route('parent.screen', ['screen' => 'applications']));

        app(TenantContext::class)->set($tenant);
        $application = AdmissionApplication::query()->where('guardian_user_id', $parent->id)->firstOrFail();

        $this->assertDatabaseHas('admission_applications', [
            'id' => $application->id,
            'school_id' => $school->id,
            'guardian_user_id' => $parent->id,
            'class_name' => 'Grade 4',
            'status' => 'submitted',
        ]);
        $this->assertDatabaseHas('admission_status_histories', [
            'admission_application_id' => $application->id,
            'to_status' => 'submitted',
            'changed_by' => $parent->id,
        ]);

        $this->actingAs($parent)->get(route('parent.screen', ['screen' => 'applications']))
            ->assertOk()
            ->assertSee($application->application_number)
            ->assertSee('Application submitted');
    }

    public function test_parent_cannot_see_another_parents_application(): void
    {
        ['tenant' => $tenant, 'school' => $school, 'parent' => $parent] = $this->parentWorkspace();
        $otherParent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $otherParent->id, 'role' => 'parent', 'status' => 'active']);
        app(TenantContext::class)->set($tenant);
        $application = AdmissionApplication::query()->create([
            'school_id' => $school->id,
            'application_number' => 'ADM-'.Str::upper(Str::random(8)),
            'first_name' => 'Private',
            'last_name' => 'Applicant',
            'class_name' => 'Grade 4',
            'guardian_user_id' => $parent->id,
            'status' => 'submitted',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($otherParent)->get(route('parent.screen', ['screen' => 'applications']))
            ->assertOk()
            ->assertDontSee($application->application_number)
            ->assertDontSee('Private Applicant');
    }

    public function test_parent_account_is_connected_when_a_parent_application_is_enrolled(): void
    {
        ['tenant' => $tenant, 'school' => $school, 'parent' => $parent] = $this->parentWorkspace();
        $year = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2026-2027',
            'starts_on' => '2026-04-01',
            'ends_on' => '2027-03-31',
            'is_current' => true,
            'status' => 'open',
        ]);
        AcademicClass::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 4',
            'code' => 'G4',
            'capacity' => 30,
            'is_active' => true,
        ]);
        $application = AdmissionApplication::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'application_number' => 'ADM-2026-000001',
            'first_name' => 'Aarav',
            'last_name' => 'Parent',
            'date_of_birth' => '2017-05-12',
            'class_name' => 'Grade 4',
            'guardian_name' => $parent->name,
            'guardian_email' => $parent->email,
            'guardian_user_id' => $parent->id,
            'status' => 'approved',
            'payment_status' => 'paid',
            'admission_fee_amount' => 0,
            'admission_fee_paid' => 0,
            'admission_fee_refunded' => 0,
        ]);
        $application->guardians()->create([
            'school_id' => $school->id,
            'name' => $parent->name,
            'email' => $parent->email,
            'relationship' => 'Parent',
            'is_primary' => true,
        ]);
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        app(TenantContext::class)->set($tenant);

        $result = app(AdmissionManagementService::class)->enroll($school, $application->id, $admin);

        $student = $result['student'];
        $guardian = Guardian::query()->where('school_id', $school->id)->where('user_id', $parent->id)->firstOrFail();
        $this->assertDatabaseHas('student_guardians', [
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'authorized_for_portal' => true,
            'receives_financial_notices' => true,
        ]);
        $this->assertTrue(StudentGuardian::query()->where('student_id', $student->id)->where('guardian_id', $guardian->id)->exists());
    }

    public function test_school_admin_details_use_the_application_status_history_as_the_timeline(): void
    {
        ['tenant' => $tenant, 'school' => $school] = $this->parentWorkspace();
        $schoolAdmin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $schoolAdmin->id, 'role' => 'school_admin', 'status' => 'active']);
        app(TenantContext::class)->set($tenant);
        $application = AdmissionApplication::query()->create([
            'school_id' => $school->id,
            'application_number' => 'ADM-'.Str::upper(Str::random(8)),
            'first_name' => 'Timeline',
            'last_name' => 'Applicant',
            'class_name' => 'Grade 4',
            'status' => 'submitted',
            'payment_status' => 'paid',
        ]);
        AdmissionStatusHistory::query()->create([
            'school_id' => $school->id,
            'admission_application_id' => $application->id,
            'changed_by' => $schoolAdmin->id,
            'from_status' => 'draft',
            'to_status' => 'submitted',
            'note' => 'Application submitted for review.',
        ]);

        $this->actingAs($schoolAdmin)->get(route('school-admin.admissions.details', ['application' => $application->application_number]))
            ->assertOk()
            ->assertSee('Application submitted')
            ->assertSee('Application submitted for review.');
    }

    /** @return array{tenant: Tenant, school: School, parent: User} */
    private function parentWorkspace(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Admissions test workspace',
            'slug' => 'admissions-'.Str::lower(Str::random(10)),
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $basicPlan = SubscriptionPlan::query()->where('code', 'basic')->firstOrFail();
        Subscription::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'subscription_plan_id' => $basicPlan->id,
            'billing_interval' => 'monthly',
            'status' => 'active',
            'starts_at' => now(),
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $parent->id, 'role' => 'parent', 'status' => 'active']);

        return compact('tenant', 'school', 'parent');
    }
}

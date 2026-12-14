<?php

namespace Tests\Feature;

use App\Models\ClinicVisit;
use App\Models\EmergencyContact;
use App\Models\HealthIncident;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentMedicalRecord;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Health gap-fill: restricted student medical profiles (encrypted, on the
 * pre-existing StudentMedicalRecord), emergency contacts, clinic visits
 * with discharge/referral outcomes, and incident records replace generic
 * WorkspaceRecord JSON. health.view pre-exists; create/update/delete from
 * 2026_12_13_144057 (school_admin/principal).
 */
class HealthTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $admin;

    private User $teacher;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Health Test Tenant',
            'slug' => 'health-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'hl-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'hl-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->admin = $this->userFor('school_admin', 'admin@example.test', 'School Admin');
        $this->teacher = $this->userFor('teacher', 'teacher@example.test', 'Meena Teacher');
        $this->student = $this->studentFor(1, 'Asha Verma');
    }

    private function userFor(string $role, string $email, string $name, ?School $school = null): User
    {
        $user = User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'school_id' => ($school ?? $this->school)->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }

    private function studentFor(int $n, string $name, ?School $school = null): Student
    {
        [$first, $last] = explode(' ', $name, 2);

        return Student::forceCreate([
            'school_id' => ($school ?? $this->school)->id,
            'admission_number' => 'ADM-H'.$n,
            'first_name' => $first,
            'last_name' => $last,
            'class_name' => 'Class 6',
            'section' => 'A',
            'status' => 'active',
        ]);
    }

    public function test_medical_record_is_encrypted_at_rest_and_history_is_kept(): void
    {
        $created = $this->actingAs($this->admin)
            ->postJson("/api/v1/health/students/{$this->student->id}/medical-records", [
                'conditions' => 'Asthma',
                'allergies' => 'Peanuts',
                'medications' => 'Salbutamol inhaler',
                'emergency_notes' => 'Inhaler in school bag',
            ])
            ->assertCreated()
            ->assertJsonPath('data.conditions', 'Asthma')
            ->json('data');

        $raw = DB::table('student_medical_records')->where('id', $created['id'])->value('conditions');
        $this->assertNotSame('Asthma', $raw);
        $this->assertStringNotContainsString('Asthma', (string) $raw);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/students/{$this->student->id}/medical-records", [
                'conditions' => 'Asthma, eczema',
            ])
            ->assertCreated();

        $this->actingAs($this->admin)
            ->getJson("/api/v1/health/medical-records?student_id={$this->student->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.data');

        $otherStudent = $this->studentFor(9, 'Other Student', $this->otherSchool);
        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/students/{$otherStudent->id}/medical-records", [
                'conditions' => 'Nope',
            ])
            ->assertNotFound();
    }

    public function test_emergency_contact_primary_exclusivity_update_and_delete(): void
    {
        $first = $this->actingAs($this->admin)
            ->postJson('/api/v1/health/emergency-contacts', [
                'student_id' => $this->student->id,
                'name' => 'Ravi Verma',
                'relationship' => 'father',
                'phone' => '9000000001',
                'is_primary' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_primary', true)
            ->json('data');

        $second = $this->actingAs($this->admin)
            ->postJson('/api/v1/health/emergency-contacts', [
                'student_id' => $this->student->id,
                'name' => 'Sita Verma',
                'relationship' => 'mother',
                'phone' => '9000000002',
                'is_primary' => true,
            ])
            ->assertCreated()
            ->json('data');

        $this->assertFalse((bool) EmergencyContact::query()->whereKey($first['id'])->value('is_primary'));
        $this->assertTrue((bool) EmergencyContact::query()->whereKey($second['id'])->value('is_primary'));

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/health/emergency-contacts/{$second['id']}", ['phone' => '9000000099'])
            ->assertOk()
            ->assertJsonPath('data.phone', '9000000099');

        $otherStudent = $this->studentFor(8, 'Other Student', $this->otherSchool);
        $this->actingAs($this->admin)
            ->postJson('/api/v1/health/emergency-contacts', [
                'student_id' => $otherStudent->id,
                'name' => 'Cross',
                'phone' => '1',
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->deleteJson("/api/v1/health/emergency-contacts/{$second['id']}")
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->assertSame(1, EmergencyContact::query()->where('student_id', $this->student->id)->count());
    }

    public function test_clinic_visit_lifecycle_discharge_referral_and_closed_immutability(): void
    {
        $visit = $this->actingAs($this->admin)
            ->postJson('/api/v1/health/clinic-visits', [
                'student_id' => $this->student->id,
                'visited_at' => now()->toDateTimeString(),
                'reason' => 'Fever',
                'attending_user_id' => $this->teacher->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', ClinicVisit::STATUS_OPEN)
            ->json('data');

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/health/clinic-visits/{$visit['id']}", ['diagnosis' => 'Viral fever', 'treatment' => 'Paracetamol'])
            ->assertOk()
            ->assertJsonPath('data.diagnosis', 'Viral fever');

        // Referral without a destination is rejected.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/clinic-visits/{$visit['id']}/refer", [])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/clinic-visits/{$visit['id']}/discharge")
            ->assertOk()
            ->assertJsonPath('data.status', ClinicVisit::STATUS_DISCHARGED)
            ->assertJsonPath('data.closed_at', fn ($value) => $value !== null);

        // Closed visits are immutable and cannot transition again.
        $this->actingAs($this->admin)
            ->patchJson("/api/v1/health/clinic-visits/{$visit['id']}", ['diagnosis' => 'Changed'])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/clinic-visits/{$visit['id']}/refer", ['refer_to' => 'City Hospital'])
            ->assertUnprocessable();

        $referred = $this->actingAs($this->admin)
            ->postJson('/api/v1/health/clinic-visits', [
                'student_id' => $this->student->id,
                'visited_at' => now()->toDateTimeString(),
                'reason' => 'Sprained ankle',
                'refer_to' => 'City Hospital',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/clinic-visits/{$referred['id']}/refer", [])
            ->assertOk()
            ->assertJsonPath('data.status', ClinicVisit::STATUS_REFERRED)
            ->assertJsonPath('data.refer_to', 'City Hospital');
    }

    public function test_incident_lifecycle_requires_resolution_notes_and_closes(): void
    {
        $incident = $this->actingAs($this->admin)
            ->postJson('/api/v1/health/incidents', [
                'subject_type' => 'student',
                'student_id' => $this->student->id,
                'incident_at' => now()->subHour()->toDateTimeString(),
                'location' => 'Playground',
                'description' => 'Fell from climbing frame',
                'severity' => 'medium',
                'action_taken' => 'First aid administered',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', HealthIncident::STATUS_OPEN)
            ->json('data');

        // Resolving requires notes.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/incidents/{$incident['id']}/status", [
                'status' => HealthIncident::STATUS_RESOLVED,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/incidents/{$incident['id']}/status", [
                'status' => HealthIncident::STATUS_INVESTIGATING,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', HealthIncident::STATUS_INVESTIGATING);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/incidents/{$incident['id']}/status", [
                'status' => HealthIncident::STATUS_RESOLVED,
                'resolution_notes' => 'Reviewed with PE staff; equipment checked.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', HealthIncident::STATUS_RESOLVED)
            ->assertJsonPath('data.resolved_at', fn ($value) => $value !== null);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/incidents/{$incident['id']}/status", [
                'status' => HealthIncident::STATUS_CLOSED,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', HealthIncident::STATUS_CLOSED);

        // Closed incidents are immutable.
        $this->actingAs($this->admin)
            ->patchJson("/api/v1/health/incidents/{$incident['id']}", ['description' => 'Rewritten'])
            ->assertUnprocessable();

        // Staff-subject incidents are supported, subject-less ones are not.
        $this->actingAs($this->admin)
            ->postJson('/api/v1/health/incidents', [
                'subject_type' => 'user',
                'user_id' => $this->teacher->id,
                'incident_at' => now()->toDateTimeString(),
                'description' => 'Staff member felt dizzy in assembly',
                'severity' => 'high',
            ])
            ->assertCreated()
            ->assertJsonPath('data.subject_type', 'user');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/health/incidents', [
                'subject_type' => 'student',
                'incident_at' => now()->toDateTimeString(),
                'description' => 'Nobody involved',
            ])
            ->assertUnprocessable();
    }

    public function test_cross_school_records_are_not_found_or_rejected(): void
    {
        $otherStudent = $this->studentFor(7, 'Other Student', $this->otherSchool);
        $otherVisit = ClinicVisit::forceCreate([
            'school_id' => $this->otherSchool->id,
            'student_id' => $otherStudent->id,
            'visited_at' => now(),
            'reason' => 'Other school visit',
            'status' => ClinicVisit::STATUS_OPEN,
        ]);

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/health/clinic-visits/{$otherVisit->id}", ['diagnosis' => 'Hijacked'])
            ->assertNotFound();

        $otherUser = $this->userFor('teacher', 'other@example.test', 'Other Teacher', $this->otherSchool);
        $this->actingAs($this->admin)
            ->postJson('/api/v1/health/clinic-visits', [
                'student_id' => $this->student->id,
                'visited_at' => now()->toDateTimeString(),
                'reason' => 'Checkup',
                'attending_user_id' => $otherUser->id,
            ])
            ->assertUnprocessable();
    }

    public function test_teacher_cannot_create_health_records(): void
    {
        $this->actingAs($this->teacher)
            ->postJson('/api/v1/health/clinic-visits', [
                'student_id' => $this->student->id,
                'visited_at' => now()->toDateTimeString(),
                'reason' => 'Nope',
            ])
            ->assertForbidden();
    }

    public function test_health_screens_render_real_data_and_generic_records_are_closed(): void
    {
        StudentMedicalRecord::forceCreate([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'recorded_by' => $this->admin->id,
            'conditions' => 'Asthma',
            'allergies' => 'Peanuts',
        ]);
        EmergencyContact::forceCreate([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'name' => 'Ravi Verma',
            'relationship' => 'father',
            'phone' => '9000000001',
            'is_primary' => true,
        ]);
        HealthIncident::forceCreate([
            'school_id' => $this->school->id,
            'subject_type' => 'student',
            'student_id' => $this->student->id,
            'incident_at' => now(),
            'description' => 'Fell in the playground',
            'severity' => 'low',
            'status' => HealthIncident::STATUS_OPEN,
        ]);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'health', 'screen' => 'student-profile']))
            ->assertOk()
            ->assertSee('Asha Verma')
            ->assertSee('Asthma')
            ->assertSee(route('school-admin.health.medical-records.store', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'health', 'screen' => 'emergency-contacts']))
            ->assertOk()
            ->assertSee('Ravi Verma')
            ->assertSee('9000000001');

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'health', 'screen' => 'incidents']))
            ->assertOk()
            ->assertSee('Fell in the playground');

        $this->actingAs($this->admin)
            ->post(route('school-admin.workspace.records.store', ['module' => 'health', 'screen' => 'incidents']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }

    public function test_dashboard_counts_visits_incidents_contacts_and_medical_students(): void
    {
        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/students/{$this->student->id}/medical-records", ['conditions' => 'Asthma'])
            ->assertCreated();

        $visit = $this->actingAs($this->admin)
            ->postJson('/api/v1/health/clinic-visits', [
                'student_id' => $this->student->id,
                'visited_at' => now()->toDateTimeString(),
                'reason' => 'Fever',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/health/clinic-visits', [
                'student_id' => $this->student->id,
                'visited_at' => now()->toDateTimeString(),
                'reason' => 'Injury',
                'refer_to' => 'City Hospital',
            ])
            ->assertCreated();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/health/clinic-visits/{$visit['id']}/discharge")
            ->assertOk();

        $this->actingAs($this->admin)
            ->postJson('/api/v1/health/emergency-contacts', [
                'student_id' => $this->student->id,
                'name' => 'Ravi Verma',
                'phone' => '9000000001',
                'is_primary' => true,
            ])
            ->assertCreated();

        $this->actingAs($this->admin)
            ->postJson('/api/v1/health/incidents', [
                'subject_type' => 'student',
                'student_id' => $this->student->id,
                'incident_at' => now()->toDateTimeString(),
                'description' => 'Serious fall',
                'severity' => 'critical',
            ])
            ->assertCreated();

        $this->actingAs($this->admin)
            ->getJson('/api/v1/health/dashboard')
            ->assertOk()
            ->assertJsonPath('data.clinic_visits_today', 2)
            ->assertJsonPath('data.clinic_visits_open', 1)
            ->assertJsonPath('data.incidents_open', 1)
            ->assertJsonPath('data.incidents_critical', 1)
            ->assertJsonPath('data.emergency_contacts_total', 1)
            ->assertJsonPath('data.students_with_medical_records', 1);
    }
}

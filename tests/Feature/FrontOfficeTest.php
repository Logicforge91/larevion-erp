<?php

namespace Tests\Feature;

use App\Models\AdmissionEnquiry;
use App\Models\FrontOfficeAppointment;
use App\Models\FrontOfficeComplaint;
use App\Models\PickupChangeRequest;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\VisitorPass;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Front Office gap-fill: enquiry pipeline on AdmissionEnquiry, visitor
 * passes with gate check-in/out, appointments, complaints desk,
 * correspondence register and pickup authorization requests replace
 * generic WorkspaceRecord JSON. front-office.view pre-exists;
 * create/update/delete from 2026_12_13_125046 (school_admin/principal).
 */
class FrontOfficeTest extends TestCase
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
            'name' => 'Front Office Test Tenant',
            'slug' => 'front-office-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'fo-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'fo-riverdale',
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
            'admission_number' => 'ADM-F'.$n,
            'first_name' => $first,
            'last_name' => $last,
            'class_name' => 'Class 6',
            'section' => 'A',
            'status' => 'active',
        ]);
    }

    public function test_enquiry_pipeline_transitions_are_enforced(): void
    {
        $enquiry = $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/enquiries', [
                'name' => 'Kabir Singh',
                'guardian_name' => 'Rajesh Singh',
                'contact' => '9999999999',
                'class_name' => 'Class 1',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', AdmissionEnquiry::STATUS_NEW)
            ->json('data');

        // new cannot jump straight to converted.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/enquiries/{$enquiry['id']}/status", [
                'status' => AdmissionEnquiry::STATUS_CONVERTED,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/enquiries/{$enquiry['id']}/status", [
                'status' => AdmissionEnquiry::STATUS_CONTACTED,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', AdmissionEnquiry::STATUS_CONTACTED);

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/front-office/enquiries/{$enquiry['id']}", [
                'notes' => 'Campus tour booked.',
            ])
            ->assertOk()
            ->assertJsonPath('data.notes', 'Campus tour booked.');
    }

    public function test_visitor_pass_gate_flow(): void
    {
        $pass = $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/visitor-passes', [
                'visitor_name' => 'Suresh Patel',
                'purpose' => 'Fee enquiry',
                'host_user_id' => $this->admin->id,
                'student_id' => $this->student->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', VisitorPass::STATUS_EXPECTED)
            ->json('data');

        $this->assertStringStartsWith('VP-', $pass['pass_number']);

        // Cannot check out before check-in.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/visitor-passes/{$pass['id']}/check-out")
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/visitor-passes/{$pass['id']}/check-in")
            ->assertOk()
            ->assertJsonPath('data.status', VisitorPass::STATUS_CHECKED_IN)
            ->assertJsonPath('data.checked_in_at', fn ($value): bool => $value !== null);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/visitor-passes/{$pass['id']}/check-out")
            ->assertOk()
            ->assertJsonPath('data.status', VisitorPass::STATUS_CHECKED_OUT);

        $second = $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/visitor-passes', [
                'visitor_name' => 'Walk-in Visitor',
                'pass_number' => 'VP-CUSTOM-1',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/visitor-passes', [
                'visitor_name' => 'Duplicate Pass',
                'pass_number' => 'VP-CUSTOM-1',
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/visitor-passes/{$second['id']}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', VisitorPass::STATUS_CANCELLED);
    }

    public function test_appointment_request_confirm_complete_flow(): void
    {
        $appointment = $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/appointments', [
                'title' => 'Parent-teacher meeting',
                'requester_name' => 'Parent Name',
                'requester_type' => 'parent',
                'student_id' => $this->student->id,
                'host_user_id' => $this->teacher->id,
                'scheduled_at' => now()->addDay()->setTime(10, 0)->toDateTimeString(),
                'ends_at' => now()->addDay()->setTime(10, 30)->toDateTimeString(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', FrontOfficeAppointment::STATUS_REQUESTED)
            ->json('data');

        // requested cannot skip straight to completed.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/appointments/{$appointment['id']}/status", [
                'status' => FrontOfficeAppointment::STATUS_COMPLETED,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/appointments/{$appointment['id']}/status", [
                'status' => FrontOfficeAppointment::STATUS_CONFIRMED,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', FrontOfficeAppointment::STATUS_CONFIRMED);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/appointments/{$appointment['id']}/status", [
                'status' => FrontOfficeAppointment::STATUS_COMPLETED,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', FrontOfficeAppointment::STATUS_COMPLETED);

        // End before start is rejected.
        $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/appointments', [
                'title' => 'Bad timing',
                'requester_name' => 'Someone',
                'scheduled_at' => now()->addDay()->setTime(11, 0)->toDateTimeString(),
                'ends_at' => now()->addDay()->setTime(10, 0)->toDateTimeString(),
            ])
            ->assertUnprocessable();
    }

    public function test_complaint_assign_and_resolve_flow(): void
    {
        $complaint = $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/complaints', [
                'complainant_name' => 'Parent Name',
                'category' => 'transport',
                'subject' => 'Bus delay',
                'description' => 'The morning bus is regularly late.',
                'student_id' => $this->student->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', FrontOfficeComplaint::STATUS_OPEN)
            ->json('data');

        $this->assertStringStartsWith('CMP-', $complaint['complaint_number']);

        // Cannot resolve an unassigned (open) complaint.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/complaints/{$complaint['id']}/resolve", [
                'resolution' => 'Fixed',
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/complaints/{$complaint['id']}/assign", [
                'assigned_to' => $this->teacher->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', FrontOfficeComplaint::STATUS_IN_PROGRESS)
            ->assertJsonPath('data.assigned_to', $this->teacher->id);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/complaints/{$complaint['id']}/resolve", [
                'resolution' => 'Route rescheduled.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', FrontOfficeComplaint::STATUS_RESOLVED)
            ->assertJsonPath('data.resolution', 'Route rescheduled.');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/complaints/{$complaint['id']}/status", [
                'status' => FrontOfficeComplaint::STATUS_CLOSED,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', FrontOfficeComplaint::STATUS_CLOSED);
    }

    public function test_correspondence_register_and_pickup_review_flow(): void
    {
        $record = $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/correspondence', [
                'direction' => 'inbound',
                'subject' => 'Inspection notice',
                'correspondent_name' => 'Education Office',
                'channel' => 'letter',
                'correspondent_date' => '2026-04-01',
                'status' => 'action_required',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'action_required')
            ->json('data');

        $this->assertStringStartsWith('COR-', $record['reference_number']);

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/front-office/correspondence/{$record['id']}", [
                'status' => 'closed',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        $pickup = $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/pickup-requests', [
                'student_id' => $this->student->id,
                'requested_by_name' => 'Mother Name',
                'contact' => '8888888888',
                'authorized_person_name' => 'Uncle Name',
                'relationship' => 'Uncle',
                'reason' => 'Parent travelling',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', PickupChangeRequest::STATUS_PENDING)
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/pickup-requests/{$pickup['id']}/review", [
                'decision' => 'approved', 'review_notes' => 'Verified by phone',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', PickupChangeRequest::STATUS_APPROVED);

        // Already reviewed.
        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/pickup-requests/{$pickup['id']}/review", [
                'decision' => 'rejected',
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/front-office/pickup-requests/{$pickup['id']}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', PickupChangeRequest::STATUS_COMPLETED);
    }

    public function test_cross_school_references_are_rejected(): void
    {
        $otherStudent = $this->studentFor(9, 'Other Student', $this->otherSchool);
        $otherUser = $this->userFor('teacher', 'other@example.test', 'Other Teacher', $this->otherSchool);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/pickup-requests', [
                'student_id' => $otherStudent->id,
                'requested_by_name' => 'Someone',
                'authorized_person_name' => 'Uncle',
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/visitor-passes', [
                'visitor_name' => 'Cross Visitor',
                'host_user_id' => $otherUser->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson('/api/v1/front-office/appointments', [
                'title' => 'Cross appointment',
                'requester_name' => 'Someone',
                'student_id' => $otherStudent->id,
                'scheduled_at' => now()->addDay()->toDateTimeString(),
            ])
            ->assertUnprocessable();
    }

    public function test_teacher_cannot_create_front_office_records(): void
    {
        $this->actingAs($this->teacher)
            ->postJson('/api/v1/front-office/visitor-passes', ['visitor_name' => 'Nope Visitor'])
            ->assertForbidden();

        $this->actingAs($this->teacher)
            ->postJson('/api/v1/front-office/complaints', [
                'complainant_name' => 'Nope', 'subject' => 'Nope', 'description' => 'Nope',
            ])
            ->assertForbidden();
    }

    public function test_front_office_screens_render_real_data_and_generic_records_are_closed(): void
    {
        VisitorPass::forceCreate([
            'school_id' => $this->school->id,
            'pass_number' => 'VP-2026-0001',
            'visitor_name' => 'Gate Visitor',
            'status' => VisitorPass::STATUS_EXPECTED,
            'created_by' => $this->admin->id,
        ]);
        AdmissionEnquiry::forceCreate([
            'school_id' => $this->school->id,
            'name' => 'Enquiry Child',
            'status' => AdmissionEnquiry::STATUS_NEW,
        ]);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'front-office', 'screen' => 'visitors']))
            ->assertOk()
            ->assertSee('Gate Visitor')
            ->assertSee(route('school-admin.front-office.visitor-passes.store', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'front-office', 'screen' => 'enquiries']))
            ->assertOk()
            ->assertSee('Enquiry Child');

        $this->actingAs($this->admin)
            ->post(route('school-admin.workspace.records.store', ['module' => 'front-office', 'screen' => 'visitors']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }

    public function test_dashboard_counts_open_front_office_work(): void
    {
        AdmissionEnquiry::forceCreate([
            'school_id' => $this->school->id,
            'name' => 'New Enquiry',
            'status' => AdmissionEnquiry::STATUS_NEW,
        ]);
        VisitorPass::forceCreate([
            'school_id' => $this->school->id,
            'pass_number' => 'VP-2026-0009',
            'visitor_name' => 'Waiting Visitor',
            'status' => VisitorPass::STATUS_EXPECTED,
        ]);
        PickupChangeRequest::forceCreate([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'requested_by_name' => 'Parent',
            'authorized_person_name' => 'Uncle',
            'status' => PickupChangeRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/front-office/dashboard')
            ->assertOk()
            ->assertJsonPath('data.enquiries_new', 1)
            ->assertJsonPath('data.enquiries_open', 1)
            ->assertJsonPath('data.visitors_expected', 1)
            ->assertJsonPath('data.pickup_pending', 1);
    }
}

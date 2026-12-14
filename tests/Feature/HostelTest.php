<?php

namespace Tests\Feature;

use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelComplaint;
use App\Models\HostelLeaveRequest;
use App\Models\HostelRoom;
use App\Models\MessMenu;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Hostel module gap-fill: hostels/rooms with bed capacity, student
 * allocation (check-in/transfer/check-out), hostel attendance, mess
 * menus, complaints and leave/visit requests replace generic
 * WorkspaceRecord JSON. hostel.view comes from 2026_12_10_135230;
 * create/update/delete from 2026_12_13_112538 (school_admin/principal).
 */
class HostelTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $admin;

    private User $teacher;

    private Hostel $hostel;

    private HostelRoom $roomA;

    private HostelRoom $roomB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Hostel Test Tenant',
            'slug' => 'hostel-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'hostel-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'hostel-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->admin = $this->userFor('school_admin', 'admin@example.test', 'School Admin');
        $this->teacher = $this->userFor('teacher', 'teacher@example.test', 'Meena Teacher');

        $this->hostel = Hostel::create([
            'school_id' => $this->school->id, 'warden_user_id' => $this->admin->id,
            'name' => 'Boys Hostel', 'type' => 'boys', 'status' => Hostel::STATUS_ACTIVE,
        ]);
        $this->roomA = HostelRoom::create([
            'school_id' => $this->school->id, 'hostel_id' => $this->hostel->id,
            'room_number' => 'A1', 'capacity' => 2, 'status' => HostelRoom::STATUS_ACTIVE,
        ]);
        $this->roomB = HostelRoom::create([
            'school_id' => $this->school->id, 'hostel_id' => $this->hostel->id,
            'room_number' => 'A2', 'capacity' => 2, 'status' => HostelRoom::STATUS_ACTIVE,
        ]);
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

    private function student(int $n, string $name, ?School $school = null): Student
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

    private function allocate(Student $student, HostelRoom $room): array
    {
        return $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/allocations', [
                'student_id' => $student->id,
                'hostel_room_id' => $room->id,
                'bed_label' => 'B1',
            ])
            ->assertCreated()
            ->json('data');
    }

    public function test_admin_creates_hostel_and_room_and_duplicate_room_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/hostels', [
                'name' => 'Girls Hostel', 'type' => 'girls', 'warden_user_id' => $this->admin->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Girls Hostel');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/rooms', [
                'hostel_id' => $this->hostel->id, 'room_number' => 'A3', 'capacity' => 4,
            ])
            ->assertCreated()
            ->assertJsonPath('data.room_number', 'A3')
            ->assertJsonPath('data.capacity', 4);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/rooms', [
                'hostel_id' => $this->hostel->id, 'room_number' => 'A1', 'capacity' => 3,
            ])
            ->assertUnprocessable();
    }

    public function test_allocation_capacity_transfer_and_checkout_flow(): void
    {
        $s1 = $this->student(1, 'Asha Verma');
        $s2 = $this->student(2, 'Bala Krishnan');
        $s3 = $this->student(3, 'Chitra Nair');

        $allocation = $this->allocate($s1, $this->roomA);
        $this->assertSame(HostelAllocation::STATUS_ACTIVE, $allocation['status']);
        $this->assertSame($this->hostel->id, $allocation['hostel_id']);

        // One active allocation per student.
        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/allocations', [
                'student_id' => $s1->id, 'hostel_room_id' => $this->roomB->id,
            ])
            ->assertUnprocessable();

        $this->allocate($s2, $this->roomA);

        // Room A now full (capacity 2).
        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/allocations', [
                'student_id' => $s3->id, 'hostel_room_id' => $this->roomA->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hostel/allocations/{$allocation['id']}/transfer", [
                'hostel_room_id' => $this->roomB->id, 'bed_label' => 'B3',
            ])
            ->assertOk()
            ->assertJsonPath('data.hostel_room_id', $this->roomB->id)
            ->assertJsonPath('data.bed_label', 'B3');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hostel/allocations/{$allocation['id']}/checkout", ['checked_out_on' => '2026-04-15'])
            ->assertOk()
            ->assertJsonPath('data.status', HostelAllocation::STATUS_CHECKED_OUT);

        $this->assertSame('2026-04-15', HostelAllocation::query()->whereKey($allocation['id'])->firstOrFail()->checked_out_on?->format('Y-m-d'));

        // After checkout the student can be allocated again.
        $this->allocate($s1, $this->roomB);
        $this->assertSame(2, HostelAllocation::query()->where('student_id', $s1->id)->count());
    }

    public function test_allocation_rejects_other_school_student_and_room(): void
    {
        $otherStudent = $this->student(9, 'Other Student', $this->otherSchool);
        $otherHostel = Hostel::create([
            'school_id' => $this->otherSchool->id, 'name' => 'Other Hostel', 'status' => Hostel::STATUS_ACTIVE,
        ]);
        $otherRoom = HostelRoom::create([
            'school_id' => $this->otherSchool->id, 'hostel_id' => $otherHostel->id,
            'room_number' => 'X1', 'capacity' => 2, 'status' => HostelRoom::STATUS_ACTIVE,
        ]);
        $ownStudent = $this->student(4, 'Diya Patel');

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/allocations', [
                'student_id' => $otherStudent->id, 'hostel_room_id' => $this->roomA->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/allocations', [
                'student_id' => $ownStudent->id, 'hostel_room_id' => $otherRoom->id,
            ])
            ->assertUnprocessable();
    }

    public function test_attendance_marking_updates_same_day_record(): void
    {
        $student = $this->student(1, 'Asha Verma');
        $allocation = $this->allocate($student, $this->roomA);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/attendance', [
                'hostel_allocation_id' => $allocation['id'],
                'attendance_date' => '2026-04-10',
                'status' => HostelAttendance::STATUS_PRESENT,
                'in_time' => '18:00',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', HostelAttendance::STATUS_PRESENT);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/attendance', [
                'hostel_allocation_id' => $allocation['id'],
                'attendance_date' => '2026-04-10',
                'status' => HostelAttendance::STATUS_ABSENT,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', HostelAttendance::STATUS_ABSENT);

        $this->assertSame(1, HostelAttendance::query()->where('student_id', $student->id)->count());

        // A non-resident student cannot be marked.
        $outsider = $this->student(5, 'Esha Rao');
        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/attendance', [
                'student_id' => $outsider->id,
                'attendance_date' => '2026-04-10',
                'status' => HostelAttendance::STATUS_PRESENT,
            ])
            ->assertUnprocessable();
    }

    public function test_mess_menu_complaint_and_leave_request_workflows(): void
    {
        $student = $this->student(1, 'Asha Verma');
        $this->allocate($student, $this->roomA);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/mess-menus', [
                'hostel_id' => $this->hostel->id,
                'menu_date' => '2026-04-10',
                'meal_type' => 'dinner',
                'items' => 'Rice, dal, vegetables',
            ])
            ->assertCreated()
            ->assertJsonPath('data.meal_type', 'dinner');

        $complaint = $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/complaints', [
                'hostel_id' => $this->hostel->id,
                'student_id' => $student->id,
                'category' => 'maintenance',
                'title' => 'Leaking tap',
                'description' => 'The bathroom tap leaks all night.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', HostelComplaint::STATUS_OPEN)
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hostel/complaints/{$complaint['id']}/resolve", ['resolution' => 'Tap replaced.'])
            ->assertOk()
            ->assertJsonPath('data.status', HostelComplaint::STATUS_RESOLVED)
            ->assertJsonPath('data.resolution', 'Tap replaced.');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hostel/complaints/{$complaint['id']}/resolve", ['resolution' => 'Again'])
            ->assertUnprocessable();

        $leave = $this->actingAs($this->admin)
            ->postJson('/api/v1/hostel/leave-requests', [
                'student_id' => $student->id,
                'request_type' => 'leave',
                'starts_on' => '2026-04-20',
                'ends_on' => '2026-04-22',
                'reason' => 'Family function',
                'guardian_name' => 'Parent',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', HostelLeaveRequest::STATUS_PENDING)
            ->json('data');

        $this->actingAs($this->admin)
            ->postJson("/api/v1/hostel/leave-requests/{$leave['id']}/approve", ['review_notes' => 'Approved'])
            ->assertOk()
            ->assertJsonPath('data.status', HostelLeaveRequest::STATUS_APPROVED);

        $this->assertSame(1, MessMenu::query()->count());
    }

    public function test_teacher_cannot_create_hostel_or_allocation(): void
    {
        $student = $this->student(1, 'Asha Verma');

        $this->actingAs($this->teacher)
            ->postJson('/api/v1/hostel/hostels', ['name' => 'Nope Hostel'])
            ->assertForbidden();

        $this->actingAs($this->teacher)
            ->postJson('/api/v1/hostel/allocations', [
                'student_id' => $student->id, 'hostel_room_id' => $this->roomA->id,
            ])
            ->assertForbidden();
    }

    public function test_hostel_screens_render_real_data_and_generic_records_are_closed(): void
    {
        $student = $this->student(1, 'Asha Verma');
        $this->allocate($student, $this->roomA);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'hostel', 'screen' => 'allocation']))
            ->assertOk()
            ->assertSee('Asha Verma')
            ->assertSee(route('school-admin.hostel.allocations.store', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'hostel', 'screen' => 'bed-availability']))
            ->assertOk()
            ->assertSee('Boys Hostel');

        $this->actingAs($this->admin)
            ->post(route('school-admin.workspace.records.store', ['module' => 'hostel', 'screen' => 'allocation']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }

    public function test_dashboard_counts_beds_and_residents(): void
    {
        $student = $this->student(1, 'Asha Verma');
        $this->allocate($student, $this->roomA);

        $this->actingAs($this->admin)
            ->getJson('/api/v1/hostel/dashboard')
            ->assertOk()
            ->assertJsonPath('data.hostels_active', 1)
            ->assertJsonPath('data.beds_capacity', 4)
            ->assertJsonPath('data.beds_occupied', 1)
            ->assertJsonPath('data.beds_available', 3)
            ->assertJsonPath('data.students_housed', 1);
    }
}

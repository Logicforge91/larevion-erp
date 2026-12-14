<?php

namespace App\Http\Controllers;

use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelComplaint;
use App\Models\HostelLeaveRequest;
use App\Models\HostelRoom;
use App\Models\MessMenu;
use App\Models\School;
use App\Models\Student;
use App\Services\HostelService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HostelController extends Controller
{
    public function __construct(
        private readonly HostelService $hostel,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeHostel(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->hostelRules($school));
        $this->hostel->createHostel($school, $data);

        return back()->with('status', 'Hostel created.');
    }

    public function updateHostel(Request $request, int $hostel): RedirectResponse
    {
        $school = $this->school();
        $model = Hostel::query()->where('school_id', $school->getKey())->whereKey($hostel)->firstOrFail();
        $data = $request->validate($this->hostelRules($school, ignoreId: $hostel));
        $this->hostel->updateHostel($school, $model, $data);

        return back()->with('status', 'Hostel updated.');
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->roomRules($school));
        $hostel = Hostel::query()->where('school_id', $school->getKey())->whereKey($data['hostel_id'])->firstOrFail();
        $this->hostel->createRoom($school, $hostel, $data);

        return back()->with('status', 'Room created.');
    }

    public function updateRoom(Request $request, int $room): RedirectResponse
    {
        $school = $this->school();
        $model = HostelRoom::query()->where('school_id', $school->getKey())->whereKey($room)->firstOrFail();
        $data = $request->validate($this->roomRules($school, ignoreId: $room));
        unset($data['hostel_id']);
        $this->hostel->updateRoom($school, $model, $data);

        return back()->with('status', 'Room updated.');
    }

    public function storeAllocation(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'hostel_room_id' => ['required', 'integer', Rule::exists('hostel_rooms', 'id')->where('school_id', $school->getKey())],
            'bed_label' => ['nullable', 'string', 'max:40'],
            'allocated_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
        $room = HostelRoom::query()->where('school_id', $school->getKey())->whereKey($data['hostel_room_id'])->firstOrFail();
        $this->hostel->allocateStudent($school, $student, $room, $data);

        return back()->with('status', 'Student allocated to hostel room.');
    }

    public function transferAllocation(Request $request, int $allocation): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'hostel_room_id' => ['required', 'integer', Rule::exists('hostel_rooms', 'id')->where('school_id', $school->getKey())],
            'bed_label' => ['nullable', 'string', 'max:40'],
        ]);
        $model = HostelAllocation::query()->where('school_id', $school->getKey())->whereKey($allocation)->firstOrFail();
        $room = HostelRoom::query()->where('school_id', $school->getKey())->whereKey($data['hostel_room_id'])->firstOrFail();
        $this->hostel->transferAllocation($school, $model, $room, $data);

        return back()->with('status', 'Allocation transferred.');
    }

    public function checkoutAllocation(Request $request, int $allocation): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['checked_out_on' => ['nullable', 'date']]);
        $model = HostelAllocation::query()->where('school_id', $school->getKey())->whereKey($allocation)->firstOrFail();
        $this->hostel->checkoutAllocation($school, $model, $data['checked_out_on'] ?? null);

        return back()->with('status', 'Student checked out.');
    }

    public function markAttendance(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'hostel_allocation_id' => ['required', 'integer', Rule::exists('hostel_allocations', 'id')->where('school_id', $school->getKey())],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', Rule::in(HostelAttendance::STATUSES)],
            'in_time' => ['nullable', 'string', 'max:10'],
            'out_time' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $allocation = HostelAllocation::query()->where('school_id', $school->getKey())->whereKey($data['hostel_allocation_id'])->firstOrFail();
        $this->hostel->markAttendance($school, $allocation, $data, $request->user());

        return back()->with('status', 'Attendance recorded.');
    }

    public function storeMessMenu(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->messMenuRules($school));
        $this->hostel->createMessMenu($school, $data);

        return back()->with('status', 'Mess menu saved.');
    }

    public function updateMessMenu(Request $request, int $menu): RedirectResponse
    {
        $school = $this->school();
        $model = MessMenu::query()->where('school_id', $school->getKey())->whereKey($menu)->firstOrFail();
        $data = $request->validate($this->messMenuRules($school, ignoreId: $menu));
        unset($data['menu_date'], $data['meal_type']);
        $this->hostel->updateMessMenu($school, $model, $data);

        return back()->with('status', 'Mess menu updated.');
    }

    public function storeComplaint(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'hostel_id' => ['nullable', 'integer', Rule::exists('hostels', 'id')->where('school_id', $school->getKey())],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'category' => ['sometimes', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
        ]);
        $this->hostel->createComplaint($school, $data, $request->user());

        return back()->with('status', 'Complaint recorded.');
    }

    public function resolveComplaint(Request $request, int $complaint): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['resolution' => ['required', 'string', 'max:5000']]);
        $model = HostelComplaint::query()->where('school_id', $school->getKey())->whereKey($complaint)->firstOrFail();
        $this->hostel->resolveComplaint($school, $model, $data['resolution'], $request->user());

        return back()->with('status', 'Complaint resolved.');
    }

    public function updateComplaintStatus(Request $request, int $complaint): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'status' => ['required', Rule::in(HostelComplaint::STATUSES)],
            'resolution' => ['nullable', 'string', 'max:5000'],
        ]);
        $model = HostelComplaint::query()->where('school_id', $school->getKey())->whereKey($complaint)->firstOrFail();
        $this->hostel->updateComplaintStatus($school, $model, $data['status'], $data['resolution'] ?? null, $request->user());

        return back()->with('status', 'Complaint status updated.');
    }

    public function storeLeaveRequest(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'request_type' => ['sometimes', Rule::in(HostelLeaveRequest::TYPES)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_contact' => ['nullable', 'string', 'max:120'],
        ]);
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
        $data['hostel_allocation_id'] = $this->hostel->activeAllocationFor($school, $student)?->getKey();
        $this->hostel->createLeaveRequest($school, $student, $data);

        return back()->with('status', 'Leave request recorded.');
    }

    public function approveLeaveRequest(Request $request, int $leaveRequest): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:255']]);
        $model = HostelLeaveRequest::query()->where('school_id', $school->getKey())->whereKey($leaveRequest)->firstOrFail();
        $this->hostel->reviewLeaveRequest($school, $model, true, $data['review_notes'] ?? null, $request->user());

        return back()->with('status', 'Leave request approved.');
    }

    public function rejectLeaveRequest(Request $request, int $leaveRequest): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:255']]);
        $model = HostelLeaveRequest::query()->where('school_id', $school->getKey())->whereKey($leaveRequest)->firstOrFail();
        $this->hostel->reviewLeaveRequest($school, $model, false, $data['review_notes'] ?? null, $request->user());

        return back()->with('status', 'Leave request rejected.');
    }

    /**
     * @return array<string, mixed>
     */
    private function hostelRules(School $school, ?int $ignoreId = null): array
    {
        $required = $ignoreId === null ? 'required' : 'sometimes';
        $unique = Rule::unique('hostels', 'name')->where('school_id', $school->getKey());
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        return [
            'warden_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'name' => [$required, 'string', 'max:120', $unique],
            'type' => ['sometimes', Rule::in(Hostel::TYPES)],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(Hostel::STATUSES)],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function roomRules(School $school, ?int $ignoreId = null): array
    {
        $required = $ignoreId === null ? 'required' : 'sometimes';

        return [
            'hostel_id' => [$required, 'integer', Rule::exists('hostels', 'id')->where('school_id', $school->getKey())],
            'room_number' => [$required, 'string', 'max:40'],
            'capacity' => [$required, 'integer', 'min:1'],
            'floor' => ['nullable', 'string', 'max:40'],
            'room_type' => ['nullable', 'string', 'max:40'],
            'status' => ['sometimes', Rule::in(HostelRoom::STATUSES)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function messMenuRules(School $school, ?int $ignoreId = null): array
    {
        $required = $ignoreId === null ? 'required' : 'sometimes';

        return [
            'hostel_id' => ['nullable', 'integer', Rule::exists('hostels', 'id')->where('school_id', $school->getKey())],
            'menu_date' => [$required, 'date'],
            'meal_type' => [$required, Rule::in(MessMenu::MEAL_TYPES)],
            'title' => ['nullable', 'string', 'max:120'],
            'items' => [$required, 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using hostel management.');

        return $school;
    }
}

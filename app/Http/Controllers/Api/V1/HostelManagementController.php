<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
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
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HostelManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(
        private readonly HostelService $hostel,
        private readonly PermissionService $permissions,
    ) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        return response()->json(['data' => $this->hostel->dashboardStats($school)]);
    }

    public function hostels(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = Hostel::query()->where('school_id', $school->getKey())->with('warden')->withCount(['rooms', 'activeAllocations'])->orderBy('name');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeHostel(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->hostelRules($school));

        return response()->json(['data' => $this->hostel->createHostel($school, $data)->load('warden')], 201);
    }

    public function updateHostel(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $hostel = Hostel::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->hostelRules($school, updating: true, hostelId: $id));

        return response()->json(['data' => $this->hostel->updateHostel($school, $hostel, $data)->load('warden')]);
    }

    public function rooms(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = HostelRoom::query()->where('school_id', $school->getKey())->with('hostel')->withCount('activeAllocations')->orderBy('room_number');
        if ($request->filled('hostel_id')) {
            $query->where('hostel_id', $request->integer('hostel_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $rooms = $query->paginate($this->perPage($request));
        $rooms->getCollection()->transform(function (HostelRoom $room): HostelRoom {
            $room->setAttribute('occupied_beds', $room->active_allocations_count);
            $room->setAttribute('available_beds', max(0, (int) $room->capacity - (int) $room->active_allocations_count));

            return $room;
        });

        return response()->json(['data' => $rooms]);
    }

    public function storeRoom(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->roomRules($school));
        $hostel = Hostel::query()->where('school_id', $school->getKey())->whereKey($data['hostel_id'])->firstOrFail();

        return response()->json(['data' => $this->hostel->createRoom($school, $hostel, $data)->load('hostel')], 201);
    }

    public function updateRoom(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $room = HostelRoom::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->roomRules($school, updating: true, roomId: $id));

        return response()->json(['data' => $this->hostel->updateRoom($school, $room, $data)->load('hostel')]);
    }

    public function allocations(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = HostelAllocation::query()->where('school_id', $school->getKey())->with(['hostel', 'room', 'student'])->latest('allocated_on')->latest('id');
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }
        if ($request->filled('hostel_id')) {
            $query->where('hostel_id', $request->integer('hostel_id'));
        }
        if ($request->filled('hostel_room_id')) {
            $query->where('hostel_room_id', $request->integer('hostel_room_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function showAllocation(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);
        $allocation = HostelAllocation::query()->where('school_id', $school->getKey())->whereKey($id)
            ->with(['hostel', 'room', 'student', 'leaveRequests'])->firstOrFail();

        return response()->json(['data' => $allocation]);
    }

    public function storeAllocation(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'hostel_room_id' => ['required', 'integer', Rule::exists('hostel_rooms', 'id')->where('school_id', $school->getKey())],
            'bed_label' => ['nullable', 'string', 'max:40'],
            'allocated_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
        $room = HostelRoom::query()->where('school_id', $school->getKey())->whereKey($data['hostel_room_id'])->firstOrFail();

        $allocation = $this->hostel->allocateStudent($school, $student, $room, $data)->load(['hostel', 'room', 'student']);

        return response()->json(['data' => $allocation], 201);
    }

    public function transferAllocation(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'hostel_room_id' => ['required', 'integer', Rule::exists('hostel_rooms', 'id')->where('school_id', $school->getKey())],
            'bed_label' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $newRoom = HostelRoom::query()->where('school_id', $school->getKey())->whereKey($data['hostel_room_id'])->firstOrFail();

        return response()->json(['data' => $this->hostel->transferAllocation($school, $this->allocationForSchool($school, $id), $newRoom, $data)->load(['hostel', 'room', 'student'])]);
    }

    public function checkoutAllocation(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['checked_out_on' => ['nullable', 'date']]);

        return response()->json(['data' => $this->hostel->checkoutAllocation($school, $this->allocationForSchool($school, $id), $data['checked_out_on'] ?? null)->load(['hostel', 'room', 'student'])]);
    }

    public function attendance(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = HostelAttendance::query()->where('school_id', $school->getKey())->with(['hostel', 'student', 'marker'])->latest('attendance_date')->latest('id');
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }
        if ($request->filled('hostel_id')) {
            $query->where('hostel_id', $request->integer('hostel_id'));
        }
        if ($request->filled('date')) {
            $query->where('attendance_date', $request->string('date')->toString());
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function markAttendance(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'hostel_allocation_id' => ['required_without:student_id', 'nullable', 'integer', Rule::exists('hostel_allocations', 'id')->where('school_id', $school->getKey())],
            'student_id' => ['required_without:hostel_allocation_id', 'nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', Rule::in(HostelAttendance::STATUSES)],
            'in_time' => ['nullable', 'string', 'max:10'],
            'out_time' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($data['hostel_allocation_id'])) {
            $allocation = HostelAllocation::query()->where('school_id', $school->getKey())->whereKey($data['hostel_allocation_id'])->firstOrFail();
        } else {
            $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
            $allocation = $this->hostel->activeAllocationFor($school, $student);
            abort_unless($allocation, 422, 'The student has no active hostel allocation.');
        }

        $attendance = $this->hostel->markAttendance($school, $allocation, $data, $request->user())->load(['hostel', 'student', 'marker']);

        return response()->json(['data' => $attendance], 201);
    }

    public function messMenus(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = MessMenu::query()->where('school_id', $school->getKey())->with('hostel')->latest('menu_date');
        if ($request->filled('hostel_id')) {
            $query->where('hostel_id', $request->integer('hostel_id'));
        }
        if ($request->filled('date')) {
            $query->where('menu_date', $request->string('date')->toString());
        }
        if ($request->filled('meal_type')) {
            $query->where('meal_type', $request->string('meal_type')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeMessMenu(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->messMenuRules($school));

        return response()->json(['data' => $this->hostel->createMessMenu($school, $data)->load('hostel')], 201);
    }

    public function updateMessMenu(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $menu = MessMenu::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->messMenuRules($school, updating: true));

        return response()->json(['data' => $this->hostel->updateMessMenu($school, $menu, $data)->load('hostel')]);
    }

    public function complaints(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = HostelComplaint::query()->where('school_id', $school->getKey())->with(['hostel', 'student', 'submitter', 'resolver'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeComplaint(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'hostel_id' => ['nullable', 'integer', Rule::exists('hostels', 'id')->where('school_id', $school->getKey())],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'category' => ['sometimes', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
        ]);

        return response()->json(['data' => $this->hostel->createComplaint($school, $data, $request->user())->load(['hostel', 'student', 'submitter'])], 201);
    }

    public function resolveComplaint(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['resolution' => ['required', 'string', 'max:5000']]);
        $complaint = HostelComplaint::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hostel->resolveComplaint($school, $complaint, $data['resolution'], $request->user())->load(['hostel', 'student', 'resolver'])]);
    }

    public function updateComplaintStatus(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'status' => ['required', Rule::in(HostelComplaint::STATUSES)],
            'resolution' => ['nullable', 'string', 'max:5000'],
        ]);
        $complaint = HostelComplaint::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hostel->updateComplaintStatus($school, $complaint, $data['status'], $data['resolution'] ?? null, $request->user())->load(['hostel', 'student', 'resolver'])]);
    }

    public function leaveRequests(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = HostelLeaveRequest::query()->where('school_id', $school->getKey())->with(['student', 'allocation.room', 'reviewer'])->latest('starts_on');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeLeaveRequest(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'hostel_allocation_id' => ['nullable', 'integer', Rule::exists('hostel_allocations', 'id')->where('school_id', $school->getKey())],
            'request_type' => ['sometimes', Rule::in(HostelLeaveRequest::TYPES)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_contact' => ['nullable', 'string', 'max:120'],
        ]);
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
        if (empty($data['hostel_allocation_id'])) {
            $data['hostel_allocation_id'] = $this->hostel->activeAllocationFor($school, $student)?->getKey();
        }

        return response()->json(['data' => $this->hostel->createLeaveRequest($school, $student, $data)->load(['student', 'allocation'])], 201);
    }

    public function approveLeaveRequest(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:255']]);
        $leaveRequest = HostelLeaveRequest::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hostel->reviewLeaveRequest($school, $leaveRequest, true, $data['review_notes'] ?? null, $request->user())->load(['student', 'reviewer'])]);
    }

    public function rejectLeaveRequest(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:255']]);
        $leaveRequest = HostelLeaveRequest::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hostel->reviewLeaveRequest($school, $leaveRequest, false, $data['review_notes'] ?? null, $request->user())->load(['student', 'reviewer'])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function hostelRules(School $school, bool $updating = false, ?int $hostelId = null): array
    {
        $required = $updating ? 'sometimes' : 'required';
        $nameUnique = Rule::unique('hostels', 'name')->where('school_id', $school->getKey());
        if ($hostelId !== null) {
            $nameUnique->ignore($hostelId);
        }

        return [
            'warden_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'name' => [$required, 'string', 'max:120', $nameUnique],
            'type' => ['sometimes', Rule::in(Hostel::TYPES)],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(Hostel::STATUSES)],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function roomRules(School $school, bool $updating = false, ?int $roomId = null): array
    {
        $required = $updating ? 'sometimes' : 'required';
        $numberUnique = Rule::unique('hostel_rooms', 'room_number')->where(fn ($q) => $q->where('school_id', $school->getKey())->where('hostel_id', request()->integer('hostel_id')));
        if ($roomId !== null) {
            $numberUnique->ignore($roomId);
        }

        return [
            'hostel_id' => [$updating ? 'sometimes' : 'required', 'integer', Rule::exists('hostels', 'id')->where('school_id', $school->getKey())],
            'room_number' => [$required, 'string', 'max:40', $numberUnique],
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
    private function messMenuRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'hostel_id' => ['nullable', 'integer', Rule::exists('hostels', 'id')->where('school_id', $school->getKey())],
            'menu_date' => [$required, 'date'],
            'meal_type' => [$required, Rule::in(MessMenu::MEAL_TYPES)],
            'title' => ['nullable', 'string', 'max:120'],
            'items' => [$required, 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function assertViewPermission(Request $request, School $school): void
    {
        abort_unless($this->permissions->allows($request->user(), 'hostel.view', 'school', (int) $school->getKey()), 403, 'Permission denied.');
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage hostels.');

        return $tenant->schools()->firstOrFail();
    }

    private function allocationForSchool(School $school, int $id): HostelAllocation
    {
        return HostelAllocation::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request);
    }
}

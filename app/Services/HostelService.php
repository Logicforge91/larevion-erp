<?php

namespace App\Services;

use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelComplaint;
use App\Models\HostelLeaveRequest;
use App\Models\HostelRoom;
use App\Models\MessMenu;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Support\Facades\DB;

class HostelService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createHostel(School $school, array $data): Hostel
    {
        $this->assertWardenBelongs($school, $data['warden_user_id'] ?? null);

        $hostel = Hostel::create([
            'school_id' => $school->getKey(),
            'warden_user_id' => $data['warden_user_id'] ?? null,
            'name' => trim((string) $data['name']),
            'type' => $data['type'] ?? 'mixed',
            'location' => $data['location'] ?? null,
            'status' => $data['status'] ?? Hostel::STATUS_ACTIVE,
            'description' => $data['description'] ?? null,
        ]);
        $this->audit->record($school, 'hostel.created', Hostel::class, $hostel->getKey());

        return $hostel;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateHostel(School $school, Hostel $hostel, array $data): Hostel
    {
        $this->assertSchool($school, $hostel);
        if (array_key_exists('warden_user_id', $data)) {
            $this->assertWardenBelongs($school, $data['warden_user_id']);
        }
        $hostel->update($data);
        $this->audit->record($school, 'hostel.updated', Hostel::class, $hostel->getKey());

        return $hostel->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRoom(School $school, Hostel $hostel, array $data): HostelRoom
    {
        $this->assertSchool($school, $hostel);
        abort_if((int) ($data['capacity'] ?? 0) < 1, 422, 'Room capacity must be at least 1.');
        abort_if(
            HostelRoom::query()->where('school_id', $school->getKey())->where('hostel_id', $hostel->getKey())
                ->where('room_number', trim((string) $data['room_number']))->exists(),
            422,
            'This room number already exists in the hostel.'
        );

        $room = HostelRoom::create([
            'school_id' => $school->getKey(),
            'hostel_id' => $hostel->getKey(),
            'room_number' => trim((string) $data['room_number']),
            'capacity' => (int) $data['capacity'],
            'floor' => $data['floor'] ?? null,
            'room_type' => $data['room_type'] ?? null,
            'status' => $data['status'] ?? HostelRoom::STATUS_ACTIVE,
            'notes' => $data['notes'] ?? null,
        ]);
        $this->audit->record($school, 'hostel.room.created', HostelRoom::class, $room->getKey(), ['hostel_id' => $hostel->getKey()]);

        return $room;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateRoom(School $school, HostelRoom $room, array $data): HostelRoom
    {
        $this->assertSchool($school, $room);
        if (isset($data['capacity'])) {
            abort_if((int) $data['capacity'] < 1, 422, 'Room capacity must be at least 1.');
            abort_if((int) $data['capacity'] < $room->occupiedBeds(), 422, 'Room capacity cannot be below the current occupancy.');
            $data['capacity'] = (int) $data['capacity'];
        }
        if (isset($data['status']) && $data['status'] !== HostelRoom::STATUS_ACTIVE && $room->occupiedBeds() > 0) {
            abort_if($data['status'] !== HostelRoom::STATUS_MAINTENANCE, 422, 'An occupied room cannot be deactivated.');
        }
        $room->update($data);
        $this->audit->record($school, 'hostel.room.updated', HostelRoom::class, $room->getKey());

        return $room->refresh();
    }

    /**
     * Check a student into a room (check-in). One active allocation per
     * student; room must be active with a free bed.
     *
     * @param  array{bed_label?: ?string, allocated_on?: ?string, notes?: ?string}  $data
     */
    public function allocateStudent(School $school, Student $student, HostelRoom $room, array $data): HostelAllocation
    {
        abort_unless((int) $student->school_id === (int) $school->getKey(), 422, 'The student does not belong to this school.');
        $this->assertSchool($school, $room);

        return DB::transaction(function () use ($school, $student, $room, $data): HostelAllocation {
            $lockedRoom = HostelRoom::query()->whereKey($room->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedRoom->status === HostelRoom::STATUS_ACTIVE, 422, 'Students can only be allocated to an active room.');
            abort_if($lockedRoom->isFull(), 422, 'The room is at full capacity.');

            $existing = HostelAllocation::query()->where('school_id', $school->getKey())
                ->where('student_id', $student->getKey())->where('status', HostelAllocation::STATUS_ACTIVE)->first();
            abort_if($existing, 422, 'The student already has an active hostel allocation.');

            $allocation = HostelAllocation::create([
                'school_id' => $school->getKey(),
                'hostel_id' => $lockedRoom->hostel_id,
                'hostel_room_id' => $lockedRoom->getKey(),
                'student_id' => $student->getKey(),
                'bed_label' => $data['bed_label'] ?? null,
                'status' => HostelAllocation::STATUS_ACTIVE,
                'allocated_on' => $data['allocated_on'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);
            $this->audit->record($school, 'hostel.allocation.created', HostelAllocation::class, $allocation->getKey(), [
                'student_id' => $student->getKey(), 'hostel_room_id' => $lockedRoom->getKey(),
            ]);

            return $allocation;
        });
    }

    /**
     * @param  array{bed_label?: ?string, notes?: ?string}  $data
     */
    public function transferAllocation(School $school, HostelAllocation $allocation, HostelRoom $newRoom, array $data = []): HostelAllocation
    {
        $this->assertSchool($school, $allocation);
        abort_unless($allocation->status === HostelAllocation::STATUS_ACTIVE, 422, 'Only an active allocation can be transferred.');
        $this->assertSchool($school, $newRoom);

        return DB::transaction(function () use ($school, $allocation, $newRoom, $data): HostelAllocation {
            $lockedAllocation = HostelAllocation::query()->whereKey($allocation->getKey())->lockForUpdate()->firstOrFail();
            $lockedRoom = HostelRoom::query()->whereKey($newRoom->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedRoom->status === HostelRoom::STATUS_ACTIVE, 422, 'Students can only be transferred to an active room.');
            abort_if((int) $lockedRoom->getKey() !== (int) $lockedAllocation->hostel_room_id && $lockedRoom->isFull(), 422, 'The destination room is at full capacity.');

            $lockedAllocation->update([
                'hostel_id' => $lockedRoom->hostel_id,
                'hostel_room_id' => $lockedRoom->getKey(),
                'bed_label' => $data['bed_label'] ?? $lockedAllocation->bed_label,
                'notes' => $data['notes'] ?? $lockedAllocation->notes,
            ]);
            $this->audit->record($school, 'hostel.allocation.transferred', HostelAllocation::class, $lockedAllocation->getKey(), [
                'hostel_room_id' => $lockedRoom->getKey(),
            ]);

            return $lockedAllocation->refresh();
        });
    }

    public function checkoutAllocation(School $school, HostelAllocation $allocation, ?string $checkedOutOn = null): HostelAllocation
    {
        $this->assertSchool($school, $allocation);
        abort_unless($allocation->status === HostelAllocation::STATUS_ACTIVE, 422, 'Only an active allocation can be checked out.');

        $allocation->update([
            'status' => HostelAllocation::STATUS_CHECKED_OUT,
            'checked_out_on' => $checkedOutOn ?? now()->toDateString(),
        ]);
        $this->audit->record($school, 'hostel.allocation.checked_out', HostelAllocation::class, $allocation->getKey());

        return $allocation->refresh();
    }

    /**
     * Mark (or correct) a resident student's attendance for a date.
     *
     * @param  array{attendance_date: string, status: string, in_time?: ?string, out_time?: ?string, notes?: ?string}  $data
     */
    public function markAttendance(School $school, HostelAllocation $allocation, array $data, ?User $markedBy = null): HostelAttendance
    {
        $this->assertSchool($school, $allocation);
        abort_unless($allocation->status === HostelAllocation::STATUS_ACTIVE, 422, 'Attendance can only be marked for an active allocation.');
        abort_unless(in_array($data['status'], HostelAttendance::STATUSES, true), 422, 'Unknown attendance status.');

        $attendance = HostelAttendance::query()
            ->where('school_id', $school->getKey())
            ->where('student_id', $allocation->student_id)
            ->whereDate('attendance_date', $data['attendance_date'])
            ->first();

        $values = [
            'hostel_id' => $allocation->hostel_id,
            'hostel_allocation_id' => $allocation->getKey(),
            'status' => $data['status'],
            'in_time' => $data['in_time'] ?? null,
            'out_time' => $data['out_time'] ?? null,
            'marked_by' => $markedBy?->getKey(),
            'notes' => $data['notes'] ?? null,
        ];

        if ($attendance) {
            $attendance->update($values);
            $this->audit->record($school, 'hostel.attendance.updated', HostelAttendance::class, $attendance->getKey(), ['student_id' => $allocation->student_id]);

            return $attendance->refresh();
        }

        $attendance = HostelAttendance::create($values + [
            'school_id' => $school->getKey(),
            'student_id' => $allocation->student_id,
            'attendance_date' => $data['attendance_date'],
        ]);
        $this->audit->record($school, 'hostel.attendance.marked', HostelAttendance::class, $attendance->getKey(), ['student_id' => $allocation->student_id]);

        return $attendance;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createMessMenu(School $school, array $data): MessMenu
    {
        if (! empty($data['hostel_id'])) {
            $hostel = Hostel::query()->where('school_id', $school->getKey())->whereKey($data['hostel_id'])->first();
            abort_unless($hostel, 422, 'The hostel does not belong to this school.');
        }
        abort_unless(in_array($data['meal_type'], MessMenu::MEAL_TYPES, true), 422, 'Unknown meal type.');

        $menu = MessMenu::create([
            'school_id' => $school->getKey(),
            'hostel_id' => $data['hostel_id'] ?? null,
            'menu_date' => $data['menu_date'],
            'meal_type' => $data['meal_type'],
            'title' => $data['title'] ?? null,
            'items' => (string) $data['items'],
            'notes' => $data['notes'] ?? null,
        ]);
        $this->audit->record($school, 'hostel.mess_menu.created', MessMenu::class, $menu->getKey(), ['meal_type' => $menu->meal_type]);

        return $menu;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMessMenu(School $school, MessMenu $menu, array $data): MessMenu
    {
        $this->assertSchool($school, $menu);
        if (isset($data['meal_type'])) {
            abort_unless(in_array($data['meal_type'], MessMenu::MEAL_TYPES, true), 422, 'Unknown meal type.');
        }
        $menu->update($data);
        $this->audit->record($school, 'hostel.mess_menu.updated', MessMenu::class, $menu->getKey());

        return $menu->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createComplaint(School $school, array $data, ?User $submittedBy = null): HostelComplaint
    {
        if (! empty($data['hostel_id'])) {
            abort_unless(Hostel::query()->where('school_id', $school->getKey())->whereKey($data['hostel_id'])->exists(), 422, 'The hostel does not belong to this school.');
            $data['hostel_id'] = (int) $data['hostel_id'];
        } else {
            $data['hostel_id'] = null;
        }
        if (! empty($data['student_id'])) {
            abort_unless(Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->exists(), 422, 'The student does not belong to this school.');
            $data['student_id'] = (int) $data['student_id'];
        } else {
            $data['student_id'] = null;
        }

        $complaint = HostelComplaint::create([
            'school_id' => $school->getKey(),
            'hostel_id' => $data['hostel_id'],
            'student_id' => $data['student_id'],
            'submitted_by' => $submittedBy?->getKey(),
            'category' => $data['category'] ?? 'general',
            'title' => trim((string) $data['title']),
            'description' => (string) $data['description'],
            'status' => HostelComplaint::STATUS_OPEN,
        ]);
        $this->audit->record($school, 'hostel.complaint.created', HostelComplaint::class, $complaint->getKey());

        return $complaint;
    }

    public function resolveComplaint(School $school, HostelComplaint $complaint, string $resolution, ?User $resolver = null): HostelComplaint
    {
        $this->assertSchool($school, $complaint);
        abort_if(in_array($complaint->status, [HostelComplaint::STATUS_RESOLVED, HostelComplaint::STATUS_CLOSED], true), 422, 'This complaint is already resolved.');

        $complaint->update([
            'status' => HostelComplaint::STATUS_RESOLVED,
            'resolution' => $resolution,
            'resolved_by' => $resolver?->getKey(),
            'resolved_at' => now(),
        ]);
        $this->audit->record($school, 'hostel.complaint.resolved', HostelComplaint::class, $complaint->getKey());

        return $complaint->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateComplaintStatus(School $school, HostelComplaint $complaint, string $status, ?string $resolution = null, ?User $resolver = null): HostelComplaint
    {
        $this->assertSchool($school, $complaint);
        abort_unless(in_array($status, HostelComplaint::STATUSES, true), 422, 'Unknown complaint status.');

        if ($status === HostelComplaint::STATUS_RESOLVED) {
            return $this->resolveComplaint($school, $complaint, $resolution ?: 'Resolved by hostel management.', $resolver);
        }

        $complaint->update(['status' => $status]);
        $this->audit->record($school, 'hostel.complaint.status_updated', HostelComplaint::class, $complaint->getKey(), ['status' => $status]);

        return $complaint->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createLeaveRequest(School $school, Student $student, array $data): HostelLeaveRequest
    {
        abort_unless((int) $student->school_id === (int) $school->getKey(), 422, 'The student does not belong to this school.');

        $request = HostelLeaveRequest::create([
            'school_id' => $school->getKey(),
            'hostel_allocation_id' => $data['hostel_allocation_id'] ?? null,
            'student_id' => $student->getKey(),
            'request_type' => $data['request_type'] ?? HostelLeaveRequest::TYPE_LEAVE,
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'reason' => (string) $data['reason'],
            'guardian_name' => $data['guardian_name'] ?? null,
            'guardian_contact' => $data['guardian_contact'] ?? null,
            'status' => HostelLeaveRequest::STATUS_PENDING,
        ]);
        $this->audit->record($school, 'hostel.leave_request.created', HostelLeaveRequest::class, $request->getKey(), ['student_id' => $student->getKey()]);

        return $request;
    }

    public function reviewLeaveRequest(School $school, HostelLeaveRequest $request, bool $approved, ?string $reviewNotes = null, ?User $reviewer = null): HostelLeaveRequest
    {
        $this->assertSchool($school, $request);
        abort_unless($request->status === HostelLeaveRequest::STATUS_PENDING, 422, 'Only a pending leave request can be reviewed.');

        $request->update([
            'status' => $approved ? HostelLeaveRequest::STATUS_APPROVED : HostelLeaveRequest::STATUS_REJECTED,
            'reviewed_by' => $reviewer?->getKey(),
            'reviewed_at' => now(),
            'review_notes' => $reviewNotes,
        ]);
        $this->audit->record($school, $approved ? 'hostel.leave_request.approved' : 'hostel.leave_request.rejected', HostelLeaveRequest::class, $request->getKey());

        return $request->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(School $school): array
    {
        $rooms = HostelRoom::query()->where('school_id', $school->getKey())->where('status', HostelRoom::STATUS_ACTIVE)->get();
        $occupied = HostelAllocation::query()->where('school_id', $school->getKey())->where('status', HostelAllocation::STATUS_ACTIVE)->count();
        $capacity = (int) $rooms->sum('capacity');

        return [
            'hostels_active' => Hostel::query()->where('school_id', $school->getKey())->where('status', Hostel::STATUS_ACTIVE)->count(),
            'rooms_active' => $rooms->count(),
            'beds_capacity' => $capacity,
            'beds_occupied' => $occupied,
            'beds_available' => max(0, $capacity - $occupied),
            'students_housed' => HostelAllocation::query()->where('school_id', $school->getKey())->where('status', HostelAllocation::STATUS_ACTIVE)->distinct('student_id')->count('student_id'),
            'attendance_present_today' => HostelAttendance::query()->where('school_id', $school->getKey())->where('attendance_date', now()->toDateString())->where('status', HostelAttendance::STATUS_PRESENT)->count(),
            'pending_leave_requests' => HostelLeaveRequest::query()->where('school_id', $school->getKey())->where('status', HostelLeaveRequest::STATUS_PENDING)->count(),
            'open_complaints' => HostelComplaint::query()->where('school_id', $school->getKey())->whereIn('status', HostelComplaint::OPEN_STATUSES)->count(),
        ];
    }

    public function activeAllocationFor(School $school, Student $student): ?HostelAllocation
    {
        return HostelAllocation::query()->where('school_id', $school->getKey())
            ->where('student_id', $student->getKey())->where('status', HostelAllocation::STATUS_ACTIVE)->first();
    }

    private function assertWardenBelongs(School $school, mixed $wardenId): void
    {
        if ($wardenId === null || $wardenId === '') {
            return;
        }
        abort_unless(User::query()->where('school_id', $school->getKey())->whereKey($wardenId)->exists(), 422, 'The warden does not belong to this school.');
    }

    private function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }
}

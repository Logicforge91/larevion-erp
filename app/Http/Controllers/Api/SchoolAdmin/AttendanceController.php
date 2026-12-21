<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\AttendanceFilterRequest;
use App\Http\Requests\Api\SchoolAdmin\AttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Models\AttendanceRecord;
use App\Models\School;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AttendanceController extends ApiController
{
    public function index(AttendanceFilterRequest $request, School $school)
    {
        $query = $school->attendanceRecords()->with('student:id,admission_number,first_name,last_name,class_name,section');
        $validated = $request->validated();
        foreach (['branch_id', 'academic_year_id', 'status', 'workflow_status', 'period'] as $filter) {
            if (data_get($validated, $filter) !== null) {
                $query->where($filter, data_get($validated, $filter));
            }
        }
        if (data_get($validated, 'attendance_date') !== null) {
            $query->whereDate('attendance_date', data_get($validated, 'attendance_date'));
        }
        if (data_get($validated, 'date_from') !== null) {
            $query->whereDate('attendance_date', '>=', data_get($validated, 'date_from'));
        }
        if (data_get($validated, 'date_to') !== null) {
            $query->whereDate('attendance_date', '<=', data_get($validated, 'date_to'));
        }
        if (data_get($validated, 'class_name') !== null || data_get($validated, 'section') !== null) {
            $query->whereHas('student', function ($studentQuery) use ($validated): void {
                if (data_get($validated, 'class_name') !== null) {
                    $studentQuery->where('class_name', data_get($validated, 'class_name'));
                }
                if (data_get($validated, 'section') !== null) {
                    $studentQuery->where('section', data_get($validated, 'section'));
                }
            });
        }

        return AttendanceResource::collection($query->latest('attendance_date')->paginate(min(max($validated['per_page'] ?? 50, 10), 100)));
    }

    public function store(AttendanceRequest $request, School $school, AuditService $audit, PermissionService $permissions): AttendanceResource
    {
        $data = $request->validated();
        $student = $school->students()->findOrFail($data['student_id']);
        abort_if(isset($data['branch_id']) && $student->branch_id && (int) $data['branch_id'] !== (int) $student->branch_id, 422, 'Attendance branch must match the student branch.');
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::store / attendance create', $student, 'branch'), 403, 'Permission denied for this student scope.');
        $record = DB::transaction(function () use ($school, $student, $data): AttendanceRecord {
            return AttendanceRecord::updateOrCreate(
                ['student_id' => $student->getKey(), 'attendance_date' => $data['attendance_date'], 'period' => $data['period'] ?? 'full-day'],
                $data + ['school_id' => $school->getKey(), 'branch_id' => $data['branch_id'] ?? $student->branch_id, 'academic_year_id' => $data['academic_year_id'] ?? $student->academic_year_id],
            );
        });
        $audit->record($school, 'attendance.saved', AttendanceRecord::class, $record->getKey(), ['student_id' => $student->getKey(), 'status' => $record->status]);

        return new AttendanceResource($record->load('student:id,admission_number,first_name,last_name,class_name,section'));
    }

    public function submit(School $school, int $attendance, AuditService $audit): AttendanceResource
    {
        $record = $this->record($school, $attendance);
        abort_if($record->workflow_status === 'approved', 422, 'Approved attendance cannot be submitted again.');
        $record->update(['workflow_status' => 'submitted', 'submitted_at' => now(), 'submitted_by' => request()->user()?->getAuthIdentifier()]);
        $audit->record($school, 'attendance.submitted', AttendanceRecord::class, $record->getKey());

        return new AttendanceResource($record->load('student:id,admission_number,first_name,last_name,class_name,section'));
    }

    public function approve(School $school, int $attendance, AuditService $audit): AttendanceResource
    {
        $record = $this->record($school, $attendance);
        abort_if($record->workflow_status !== 'submitted', 422, 'Only submitted attendance can be approved.');
        $record->update(['workflow_status' => 'approved', 'approved_at' => now(), 'approved_by' => request()->user()?->getAuthIdentifier()]);
        $audit->record($school, 'attendance.approved', AttendanceRecord::class, $record->getKey());

        return new AttendanceResource($record->load('student:id,admission_number,first_name,last_name,class_name,section'));
    }

    public function destroy(School $school, int $attendance, AuditService $audit): JsonResponse
    {
        $record = $this->record($school, $attendance);
        abort_if($record->workflow_status === 'approved', 422, 'Approved attendance cannot be deleted.');
        $record->delete();
        $audit->record($school, 'attendance.deleted', AttendanceRecord::class, $attendance);

        return $this->message('Attendance record deleted.');
    }

    private function record(School $school, int $attendance): AttendanceRecord
    {
        return $school->attendanceRecords()->findOrFail($attendance);
    }
}

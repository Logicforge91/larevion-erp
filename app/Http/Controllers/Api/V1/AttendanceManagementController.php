<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceNotificationLog;
use App\Models\AttendancePolicy;
use App\Models\AttendanceSession;
use App\Models\EmployeeAttendance;
use App\Models\Guardian;
use App\Models\LeaveApplication;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Notifications\StudentAbsenceNotification;
use App\Services\GuardianService;
use App\Services\NotificationCenterService;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use App\Services\TeacherScopeService;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class AttendanceManagementController extends Controller
{
    use RespondsWithApi;

    private const STATUSES = ['PRESENT', 'ABSENT', 'LATE', 'ON_LEAVE', 'HALF_DAY', 'NOT_MARKED'];

    /** @var array<string, string> */
    private const STATUS_ALIASES = ['P' => 'PRESENT', 'A' => 'ABSENT', 'L' => 'ON_LEAVE', 'LEAVE' => 'ON_LEAVE'];

    public function students(Request $request, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = StudentAttendance::query()
            ->where('school_id', $school->id)
            ->whereIn('student_id', $this->allowedStudentIds($school, $request->user(), $permissions))
            ->with(['student:id,admission_number,first_name,last_name,class_name,section', 'session']);
        foreach (['status', 'student_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $filter === 'status' ? $this->normalizedStatus($request->string($filter)->toString()) : $request->input($filter));
            }
        }
        if ($request->filled('date')) {
            $query->whereHas('session', fn ($sessionQuery) => $sessionQuery->whereDate('session_date', $request->input('date')));
        }
        if ($request->filled('class_name') || $request->filled('section') || $request->filled('period') || $request->filled('subject_id') || $request->filled('branch_id')) {
            $query->whereHas('session', function ($sessionQuery) use ($request): void {
                foreach (['class_name', 'section', 'period'] as $filter) {
                    if ($request->filled($filter)) {
                        $sessionQuery->where($filter, $request->input($filter));
                    }
                }
                if ($request->filled('subject_id')) {
                    $sessionQuery->where('subject_id', $request->integer('subject_id'));
                }
                if ($request->filled('branch_id')) {
                    $sessionQuery->where('branch_id', $request->integer('branch_id'));
                }
            });
        }

        return response()->json($query->latest('id')->paginate($this->perPage($request)));
    }

    public function bulkStudents(Request $request, TenantContext $context, PermissionService $permissions, AuditService $audit, TeacherScopeService $teacherScopes): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'date' => ['required', 'date'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
            'class_name' => ['required', 'string', 'max:80'],
            'section' => ['nullable', 'string', 'max:30'],
            'period' => ['nullable', 'string', 'max:50'],
            'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->id)],
            'records' => ['required', 'array', 'min:1', 'max:500'],
            'records.*.student_id' => ['required', 'integer', 'distinct', Rule::exists('students', 'id')->where('school_id', $school->id)],
            'records.*.status' => ['required', Rule::in($this->acceptedStatuses())],
            'records.*.arrival_time' => ['nullable', 'date_format:H:i'],
            'records.*.departure_time' => ['nullable', 'date_format:H:i'],
            'records.*.remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['records'] = array_map(function (array $record): array {
            $record['status'] = $this->normalizedStatus($record['status']);

            return $record;
        }, $data['records']);
        $tenantId = (int) $context->id();
        $section = $data['section'] ?? '';
        $period = $data['period'] ?? 'full-day';
        if ($request->user()->role === 'teacher') {
            $academicClass = $school->academicClasses()->where('name', $data['class_name'])->firstOrFail();
            $sectionId = $section === '' ? null : $academicClass->sections()->where('name', $section)->value('id');
            abort_unless($section === '' || $sectionId !== null, 422, 'The selected section does not belong to the selected class.');
            $teacherScopes->assertCanTeachContext($school, $request->user(), $academicClass->getKey(), $data['subject_id'] ?? null, $sectionId ? (int) $sectionId : null);
        }
        $session = DB::transaction(function () use ($data, $school, $tenantId, $section, $period, $request, $permissions): AttendanceSession {
            $policy = $this->attendancePolicy($school, $tenantId);
            $sessionDate = CarbonImmutable::parse($data['date']);
            abort_if($this->workingDays($sessionDate, $sessionDate, $policy) === 0, 422, 'Attendance cannot be marked on a configured non-working day or holiday.');
            $students = $school->students()->whereIn('id', collect($data['records'])->pluck('student_id'))->get()->keyBy('id');
            abort_unless($students->count() === count($data['records']), 422, 'One or more students are not available in this school.');
            $studentsOnLeave = LeaveApplication::query()->where('school_id', $school->id)->whereIn('student_id', $students->keys())->where('status', 'approved')->whereDate('starts_on', '<=', $data['date'])->whereDate('ends_on', '>=', $data['date'])->pluck('student_id')->map(fn (mixed $studentId): int => (int) $studentId)->all();
            foreach ($students as $student) {
                abort_unless($student->class_name === $data['class_name'] && ($student->section ?? '') === $section, 422, 'Every student must belong to the selected class and section.');
                abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::bulkStudents / attendance create', $student, 'branch'), 403, 'Permission denied for one or more students.');
            }
            $branchIds = $students->pluck('branch_id')->filter()->unique()->values();
            abort_if($branchIds->count() > 1, 422, 'A single attendance session cannot include students from multiple branches.');
            if (isset($data['branch_id']) && $branchIds->isNotEmpty()) {
                abort_unless((int) $data['branch_id'] === (int) $branchIds->first(), 422, 'Attendance branch must match the selected students.');
            }
            $sessionAttributes = [
                'tenant_id' => $tenantId,
                'school_id' => $school->id,
                'session_date' => $data['date'],
                'class_name' => $data['class_name'],
                'section' => $section,
                'period' => $period,
                'subject_key' => $data['subject_id'] ?? 0,
                'subject_id' => $data['subject_id'] ?? null,
                'session_type' => 'student',
            ];
            $session = AttendanceSession::query()->where($sessionAttributes)->lockForUpdate()->first();
            if (! $session) {
                $session = AttendanceSession::create($sessionAttributes + [
                    'branch_id' => $data['branch_id'] ?? $branchIds->first(),
                    'workflow_status' => 'draft',
                    'created_by' => $request->user()->id,
                ]);
            }
            abort_unless((int) ($session->branch_id ?? 0) === (int) ($data['branch_id'] ?? $branchIds->first() ?? 0), 422, 'Attendance already exists for another branch in this session.');
            abort_if($session->is_locked, 422, 'This attendance session is locked.');
            abort_if($session->workflow_status !== 'draft', 422, 'Only draft attendance sessions can be changed.');

            foreach ($data['records'] as $attendanceData) {
                $student = $students->get((int) $attendanceData['student_id']);
                if (in_array($student->id, $studentsOnLeave, true)) {
                    $attendanceData['status'] = 'ON_LEAVE';
                } elseif (($attendanceData['status'] ?? null) === 'PRESENT' && $policy->late_after && ($attendanceData['arrival_time'] ?? null) && $attendanceData['arrival_time'] > substr($policy->late_after, 0, 5)) {
                    $attendanceData['status'] = 'LATE';
                }
                $attendanceData['is_early_departure'] = (bool) ($policy->early_before && ($attendanceData['departure_time'] ?? null) && $attendanceData['departure_time'] < substr($policy->early_before, 0, 5));
                $attendance = StudentAttendance::firstOrNew([
                    'tenant_id' => $tenantId,
                    'student_id' => $student->id,
                    'attendance_session_id' => $session->id,
                ]);
                $attendance->fill($attendanceData + [
                    'school_id' => $school->id,
                    'branch_id' => $student->branch_id,
                    'marked_by' => $request->user()->id,
                ]);
                $attendance->save();
            }

            return $session;
        });
        $audit->record($school, 'attendance.students.bulk_saved', AttendanceSession::class, $session->id, ['count' => count($data['records'])]);

        return response()->json(['data' => ['session' => $session->loadCount('studentAttendance'), 'attendance' => StudentAttendance::query()->where('attendance_session_id', $session->id)->with('student:id,admission_number,first_name,last_name')->get()]], 201);
    }

    public function studentSummary(Request $request, string $id, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::studentSummary / attendance view', $student, 'branch'), 403, 'Permission denied for this student.');
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);
        $policy = $this->attendancePolicy($school, (int) $context->id());
        $from = CarbonImmutable::parse($data['from']);
        $to = CarbonImmutable::parse($data['to']);
        $workingDays = $this->workingDays($from, $to, $policy);
        $workingDateKeys = array_flip($this->workingDateKeys($from, $to, $policy));
        $approvedLeaveDateKeys = array_flip($this->approvedLeaveDateKeys($school, $student->id, $from, $to, $policy));
        $approvedLeaveDays = count($approvedLeaveDateKeys);
        $availableDays = max(0, $workingDays - $approvedLeaveDays);
        $dailyRecords = StudentAttendance::query()->where('school_id', $school->id)->where('student_id', $student->id)->whereHas('session', fn ($query) => $query->whereBetween('session_date', [$from->toDateString(), $to->toDateString()])->where('session_type', 'student'))->with('session:id,session_date')->get()->groupBy(fn (StudentAttendance $record): string => $record->session->session_date->toDateString());
        $credit = $dailyRecords->filter(fn ($records, string $date): bool => isset($workingDateKeys[$date]) && ! isset($approvedLeaveDateKeys[$date]))->sum(fn ($records): float => $this->dailyCredit($records, $policy));

        return response()->json(['data' => [
            'student_id' => $student->id,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'working_days' => $workingDays,
            'approved_leave_days' => $approvedLeaveDays,
            'attendance_days' => round($credit, 2),
            'eligible_days' => $availableDays,
            'percentage' => $availableDays > 0 ? round(($credit / $availableDays) * 100, 1) : null,
        ]]);
    }

    public function studentHistory(Request $request, string $id, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::studentHistory / attendance view', $student, 'branch'), 403, 'Permission denied for this student.');
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);

        $records = StudentAttendance::query()
            ->where('school_id', $school->id)
            ->where('student_id', $student->id)
            ->whereHas('session', fn ($query) => $query
                ->whereBetween('session_date', [$data['from'], $data['to']])
                ->where('session_type', 'student'))
            ->with('session:id,session_date,class_name,section,period,subject_id,subject_key,workflow_status')
            ->latest('id')
            ->get()
            ->map(fn (StudentAttendance $record): array => [
                'id' => $record->id,
                'date' => $record->session?->session_date?->toDateString(),
                'class_name' => $record->session?->class_name,
                'section' => $record->session?->section,
                'period' => $record->session?->period,
                'subject' => $record->session?->subject_key,
                'status' => $record->status,
                'remarks' => $record->remarks,
                'arrival_time' => $record->arrival_time,
                'departure_time' => $record->departure_time,
                'approval_status' => $record->approval_status,
                'workflow_status' => $record->session?->workflow_status,
            ])->values();

        return response()->json(['data' => [
            'student' => ['id' => $student->id, 'name' => $student->full_name, 'admission_number' => $student->admission_number],
            'from' => $data['from'],
            'to' => $data['to'],
            'records' => $records,
        ]]);
    }

    public function employees(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureEmployeeAttendanceManager($request->user());
        $query = EmployeeAttendance::query()->where('school_id', $school->id)->with('employee:id,name,email', 'session');
        if ($request->filled('date')) {
            $query->whereHas('session', fn ($sessionQuery) => $sessionQuery->whereDate('session_date', $request->input('date')));
        }

        return response()->json($query->latest('id')->paginate($this->perPage($request)));
    }

    public function bulkEmployees(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureEmployeeAttendanceManager($request->user());
        $tenantId = (int) $context->id();
        $data = $request->validate([
            'date' => ['required', 'date'],
            'records' => ['required', 'array', 'min:1', 'max:500'],
            'records.*.employee_id' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where('school_id', $school->id)],
            'records.*.status' => ['required', Rule::in($this->acceptedStatuses())],
            'records.*.arrival_time' => ['nullable', 'date_format:H:i'],
            'records.*.departure_time' => ['nullable', 'date_format:H:i'],
            'records.*.remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['records'] = array_map(function (array $record): array {
            $record['status'] = $this->normalizedStatus($record['status']);

            return $record;
        }, $data['records']);
        $staffCount = User::query()
            ->whereIn('id', collect($data['records'])->pluck('employee_id'))
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->whereNotIn('role', ['student', 'parent', 'vendor', 'super_admin'])
            ->count();
        abort_unless($staffCount === count($data['records']), 422, 'Attendance can only be marked for staff members.');
        $session = DB::transaction(function () use ($data, $school, $tenantId, $request): AttendanceSession {
            $policy = $this->attendancePolicy($school, $tenantId);
            $sessionDate = CarbonImmutable::parse($data['date']);
            abort_if($this->workingDays($sessionDate, $sessionDate, $policy) === 0, 422, 'Attendance cannot be marked on a configured non-working day or holiday.');
            $session = AttendanceSession::firstOrCreate([
                'tenant_id' => $tenantId,
                'school_id' => $school->id,
                'session_date' => $data['date'],
                'class_name' => '__employees__',
                'section' => '',
                'period' => 'full-day',
                'subject_key' => 0,
                'subject_id' => null,
                'session_type' => 'employee',
            ], ['created_by' => $request->user()->id, 'workflow_status' => 'draft', 'is_locked' => false]);
            abort_if($session->is_locked, 422, 'This attendance session is locked.');
            abort_if($session->workflow_status !== 'draft', 422, 'Only draft attendance sessions can be changed.');
            $employeesOnLeave = LeaveApplication::query()->where('school_id', $school->id)->whereIn('employee_id', collect($data['records'])->pluck('employee_id'))->where('status', 'approved')->whereDate('starts_on', '<=', $data['date'])->whereDate('ends_on', '>=', $data['date'])->pluck('employee_id')->map(fn (mixed $employeeId): int => (int) $employeeId)->all();
            foreach ($data['records'] as $attendanceData) {
                if (in_array((int) $attendanceData['employee_id'], $employeesOnLeave, true)) {
                    $attendanceData['status'] = 'ON_LEAVE';
                } elseif (($attendanceData['status'] ?? null) === 'PRESENT' && $policy->late_after && ($attendanceData['arrival_time'] ?? null) && $attendanceData['arrival_time'] > substr($policy->late_after, 0, 5)) {
                    $attendanceData['status'] = 'LATE';
                }
                $attendanceData['is_early_departure'] = (bool) ($policy->early_before && ($attendanceData['departure_time'] ?? null) && $attendanceData['departure_time'] < substr($policy->early_before, 0, 5));
                EmployeeAttendance::updateOrCreate([
                    'tenant_id' => $tenantId,
                    'employee_id' => $attendanceData['employee_id'],
                    'attendance_session_id' => $session->id,
                ], $attendanceData + ['school_id' => $school->id, 'marked_by' => $request->user()->id]);
            }

            return $session;
        });
        $audit->record($school, 'attendance.employees.bulk_saved', AttendanceSession::class, $session->id, ['count' => count($data['records'])]);

        return response()->json(['data' => EmployeeAttendance::query()->where('attendance_session_id', $session->id)->with('employee:id,name,email')->get()], 201);
    }

    public function corrections(Request $request, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = AttendanceCorrection::query()
            ->where('school_id', $school->id)
            ->whereHas('attendance', fn ($attendanceQuery) => $attendanceQuery->whereIn('student_id', $this->allowedStudentIds($school, $request->user(), $permissions)))
            ->with(['attendance.student', 'attendance.session'])
            ->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return response()->json($query->paginate($this->perPage($request)));
    }

    public function requestCorrection(Request $request, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'student_attendance_id' => ['required', 'integer', Rule::exists('student_attendance', 'id')->where('school_id', $school->id)],
            'requested_status' => ['required', Rule::in($this->acceptedStatuses())],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $data['requested_status'] = $this->normalizedStatus($data['requested_status']);
        $attendance = StudentAttendance::query()->where('school_id', $school->id)->with('session')->findOrFail($data['student_attendance_id']);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::requestCorrection / attendance correct', $attendance, 'branch'), 403, 'Permission denied for this attendance record.');
        abort_if($attendance->session->is_locked, 422, 'Locked attendance cannot be corrected.');
        $correction = AttendanceCorrection::query()->create($data + [
            'tenant_id' => $context->id(), 'school_id' => $school->id, 'requested_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $correction], 201);
    }

    public function approveCorrection(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['decision' => ['nullable', Rule::in(['approved', 'rejected'])], 'review_note' => ['nullable', 'string', 'max:2000']]);
        $data['decision'] ??= 'approved';
        $correction = AttendanceCorrection::query()->where('school_id', $school->id)->with('attendance.session')->findOrFail($id);
        abort_if($correction->status !== 'pending', 422, 'This correction request has already been reviewed.');
        abort_if($correction->attendance->session->is_locked, 422, 'Locked attendance cannot be corrected.');
        DB::transaction(function () use ($correction, $data, $request): void {
            $correction->update(['status' => $data['decision'], 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null]);
            if ($data['decision'] === 'approved') {
                $correction->attendance->update(['status' => $correction->requested_status, 'approval_status' => 'approved']);
            }
        });
        $audit->record($school, 'attendance.correction_'.$data['decision'], AttendanceCorrection::class, $correction->id);

        return response()->json(['data' => $correction->fresh('attendance')]);
    }

    public function lockSession(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $session = AttendanceSession::query()->where('school_id', $school->id)->findOrFail($id);
        abort_if($session->is_locked, 422, 'This attendance session is already locked.');
        abort_unless($session->workflow_status === 'approved', 422, 'Only approved attendance sessions can be locked.');
        $session->update(['is_locked' => true, 'locked_by' => $request->user()->id, 'locked_at' => now()]);
        $audit->record($school, 'attendance.session_locked', AttendanceSession::class, $session->id);

        return response()->json(['data' => $session->fresh()]);
    }

    public function submitSession(Request $request, string $id, TenantContext $context, AuditService $audit, TeacherScopeService $teacherScopes): JsonResponse
    {
        $school = $this->school($request, $context);
        $session = DB::transaction(function () use ($id, $school, $request, $teacherScopes): AttendanceSession {
            $session = AttendanceSession::query()->where('school_id', $school->id)->lockForUpdate()->findOrFail($id);
            abort_if($session->is_locked, 422, 'This attendance session is locked.');
            abort_if($session->workflow_status !== 'draft', 422, 'Only draft attendance sessions can be submitted.');
            if ($request->user()->role === 'teacher' && $session->session_type === 'student') {
                $academicClass = $school->academicClasses()->where('name', $session->class_name)->firstOrFail();
                $sectionId = $session->section === '' ? null : $academicClass->sections()->where('name', $session->section)->value('id');
                abort_unless($session->section === '' || $sectionId !== null, 422, 'The attendance section is not configured for the selected class.');
                $teacherScopes->assertCanTeachContext($school, $request->user(), $academicClass->getKey(), $session->subject_id, $sectionId ? (int) $sectionId : null);
            }
            $hasAttendance = $session->session_type === 'student' ? $session->studentAttendance()->exists() : $session->employeeAttendance()->exists();
            abort_unless($hasAttendance, 422, 'An empty attendance session cannot be submitted.');
            $unmarked = $session->session_type === 'student'
                ? $session->studentAttendance()->where('status', 'NOT_MARKED')->exists()
                : $session->employeeAttendance()->where('status', 'NOT_MARKED')->exists();
            abort_unless(! $unmarked, 422, 'Mark every attendance subject before submitting attendance.');
            $session->update(['workflow_status' => 'submitted', 'submitted_by' => $request->user()->id, 'submitted_at' => now()]);

            if ($session->session_type === 'student') {
                $session->load(['studentAttendance.student', 'studentAttendance.session']);
                foreach ($session->studentAttendance as $attendance) {
                    if ($attendance->status === 'ABSENT') {
                        $this->notifyParent($school, $attendance->student, $attendance);
                    }
                }
            }

            return $session;
        });
        $audit->record($school, 'attendance.session_submitted', AttendanceSession::class, $session->id);

        return response()->json(['data' => $session->fresh()]);
    }

    public function approveSession(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $session = AttendanceSession::query()->where('school_id', $school->id)->findOrFail($id);
        abort_if($session->workflow_status !== 'submitted', 422, 'Only submitted attendance sessions can be approved.');
        DB::transaction(function () use ($session, $request): void {
            if ($session->session_type === 'student') {
                $session->studentAttendance()->update(['approval_status' => 'approved']);
            }
            $session->update(['workflow_status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        });
        $audit->record($school, 'attendance.session_approved', AttendanceSession::class, $session->id);

        return response()->json(['data' => $session->fresh()]);
    }

    public function monthlyReport(Request $request, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        $start = CarbonImmutable::createFromFormat('Y-m', $data['month'])->startOfMonth();
        $end = $start->endOfMonth();
        $allowedStudentIds = $this->allowedStudentIds($school, $request->user(), $permissions);
        $attendanceByStudent = StudentAttendance::query()->where('school_id', $school->id)->whereIn('student_id', $allowedStudentIds)->whereHas('session', fn ($query) => $query->whereBetween('session_date', [$start->toDateString(), $end->toDateString()])->where('session_type', 'student'))->select(['id', 'student_id', 'attendance_session_id', 'status'])->with('session:id,session_date')->get()->groupBy('student_id');
        $students = $school->students()->whereIn('id', $allowedStudentIds)->orderBy('last_name')->orderBy('first_name')->get(['id', 'school_id', 'admission_number', 'first_name', 'last_name', 'class_name', 'section']);
        $leaveByStudent = LeaveApplication::query()->where('school_id', $school->id)->whereIn('student_id', $students->pluck('id'))->where('status', 'approved')->whereDate('starts_on', '<=', $end)->whereDate('ends_on', '>=', $start)->select(['id', 'student_id', 'starts_on', 'ends_on', 'status'])->get()->groupBy('student_id');
        $policy = $this->attendancePolicy($school, (int) $context->id());
        $workingDays = $this->workingDays($start, $end, $policy);
        $workingDateKeys = array_flip($this->workingDateKeys($start, $end, $policy));
        $report = $students->map(function (Student $student) use ($attendanceByStudent, $leaveByStudent, $policy, $workingDays, $start, $end, $workingDateKeys): array {
            $records = $attendanceByStudent->get($student->id, collect());
            $dailyRecords = $records->groupBy(fn (StudentAttendance $record): string => $record->session->session_date->toDateString());
            $leaveDateKeys = array_flip($this->leaveDateKeys($leaveByStudent->get($student->id, collect()), $start, $end, $policy));
            $credit = $dailyRecords->filter(fn ($dayRecords, string $date): bool => isset($workingDateKeys[$date]) && ! isset($leaveDateKeys[$date]))->sum(fn ($dayRecords): float => $this->dailyCredit($dayRecords, $policy));
            $leaveDays = count($leaveDateKeys);
            $eligible = max(0, $workingDays - $leaveDays);

            return ['student_id' => $student->id, 'name' => $student->full_name, 'admission_number' => $student->admission_number, 'class_name' => $student->class_name, 'section' => $student->section, 'working_days' => $workingDays, 'approved_leave_days' => $leaveDays, 'attendance_days' => round($credit, 2), 'percentage' => $eligible > 0 ? round(($credit / $eligible) * 100, 1) : null];
        })->values();

        return response()->json(['data' => ['month' => $data['month'], 'students' => $report]]);
    }

    public function dailyReport(Request $request, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['date' => ['required', 'date']]);
        $records = StudentAttendance::query()
            ->with(['student', 'session'])
            ->where('school_id', $school->id)
            ->whereIn('student_id', $this->allowedStudentIds($school, $request->user(), $permissions))
            ->whereHas('session', fn ($query) => $query->whereDate('session_date', $data['date'])->where('session_type', 'student')->whereIn('workflow_status', ['submitted', 'approved']))
            ->select(['id', 'student_id', 'attendance_session_id', 'status'])
            ->with(['student:id,first_name,last_name,class_name,section', 'session:id,class_name,section,period,subject_id,workflow_status'])
            ->get();
        $present = $records->filter(fn (StudentAttendance $record): bool => in_array($this->normalizedStatus($record->status), ['PRESENT', 'LATE'], true))->count();
        $classes = $records->groupBy(fn (StudentAttendance $record): string => trim(($record->student?->class_name ?? 'Unassigned').' · '.($record->student?->section ?? '—')))->map(function (Collection $classRecords, string $class): array {
            $classPresent = $classRecords->filter(fn (StudentAttendance $record): bool => in_array($this->normalizedStatus($record->status), ['PRESENT', 'LATE'], true))->count();

            return ['class' => $class, 'records' => $classRecords->count(), 'present' => $classPresent, 'absent' => $classRecords->filter(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'ABSENT')->count(), 'leave' => $classRecords->filter(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'ON_LEAVE')->count(), 'rate' => $classRecords->count() > 0 ? round(($classPresent / $classRecords->count()) * 100, 1) : 0];
        })->values();

        return response()->json(['data' => ['date' => $data['date'], 'records' => $records->count(), 'present' => $present, 'absent' => $records->filter(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'ABSENT')->count(), 'leave' => $records->filter(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'ON_LEAVE')->count(), 'attendance_rate' => $records->count() > 0 ? round(($present / $records->count()) * 100, 1) : 0, 'classes' => $classes]]);
    }

    public function sendReminders(Request $request, TenantContext $context, PermissionService $permissions, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'date' => ['required', 'date'],
            'class_name' => ['nullable', 'string', 'max:120'],
            'section' => ['nullable', 'string', 'max:120'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
        ]);
        $sessionIds = AttendanceSession::query()
            ->whereDate('session_date', $data['date'])
            ->where('session_type', 'student')
            ->whereIn('workflow_status', ['submitted', 'approved'])
            ->when($data['class_name'] ?? null, fn ($query, string $class) => $query->where('class_name', $class))
            ->when($data['section'] ?? null, fn ($query, string $section) => $query->where('section', $section))
            ->when($data['branch_id'] ?? null, fn ($query, int $branchId) => $query->where('branch_id', $branchId))
            ->pluck('id');
        $records = StudentAttendance::query()
            ->where('school_id', $school->getKey())
            ->whereIn('student_id', $this->allowedStudentIds($school, $request->user(), $permissions))
            ->where('status', 'ABSENT')
            ->whereIn('attendance_session_id', $sessionIds)
            ->get();
        $queued = $records->sum(fn (mixed $attendance): int => $this->queueParentReminder($school, $attendance));
        $audit->record($school, 'attendance.absence_reminders_sent', StudentAttendance::class, null, ['date' => $data['date'], 'absences' => $records->count(), 'queued' => $queued]);

        return response()->json(['data' => ['date' => $data['date'], 'absences' => $records->count(), 'queued' => $queued]]);
    }

    public function sendNotification(Request $request, TenantContext $context, PermissionService $permissions, NotificationCenterService $notifications, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:2000'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer'],
        ]);
        $studentIds = $this->allowedStudentIds($school, $request->user(), $permissions);
        $guardianIds = StudentGuardian::query()
            ->where('school_id', $school->getKey())
            ->whereIn('student_id', $studentIds)
            ->where('authorized_for_portal', true)
            ->where('receives_academic_notices', true)
            ->when($data['student_ids'] ?? null, fn ($query, array $ids) => $query->whereIn('student_id', $ids))
            ->pluck('guardian_id');
        $userIds = Guardian::query()->whereIn('id', $guardianIds)->whereNotNull('user_id')->pluck('user_id');
        $recipientCount = 0;
        $deliveries = 0;
        foreach ($userIds->unique() as $userId) {
            $recipient = User::query()->whereKey($userId)->first();
            if (! $recipient instanceof User) {
                continue;
            }

            $recipientCount++;
            $deliveries += $notifications->send($recipient, 'attendance', [
                'title' => $data['title'],
                'message' => $data['message'],
                'action_url' => '/attendance/notification-history',
                'action_label' => 'View attendance notices',
            ], ['in_app', 'email'], $school)->count();
        }
        $audit->record($school, 'attendance.notification_sent', StudentGuardian::class, null, ['recipients' => $recipientCount, 'deliveries' => $deliveries]);

        return response()->json(['data' => ['recipients' => $recipientCount, 'deliveries' => $deliveries]]);
    }

    public function yearlyReport(Request $request, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['year' => ['required', 'integer', 'between:2000,2200']]);
        $from = CarbonImmutable::create((int) $data['year'], 1, 1)->startOfYear();
        $to = $from->endOfYear();
        $records = StudentAttendance::query()
            ->where('school_id', $school->getKey())
            ->whereIn('student_id', $this->allowedStudentIds($school, $request->user(), $permissions))
            ->whereIn('attendance_session_id', AttendanceSession::query()->whereBetween('session_date', [$from->toDateString(), $to->toDateString()])->where('session_type', 'student')->pluck('id'))
            ->select(['id', 'attendance_session_id', 'status'])
            ->get();
        $months = $records->groupBy(function (mixed $record): string {
            $date = data_get($record, 'session.session_date');

            return $date instanceof \DateTimeInterface ? $date->format('Y-m') : 'unknown';
        })->map(function (Collection $monthRecords, string $month): array {
            $present = $monthRecords->filter(fn (mixed $record): bool => in_array($this->normalizedStatus((string) data_get($record, 'status')), ['PRESENT', 'LATE'], true))->count();

            return ['month' => $month, 'records' => $monthRecords->count(), 'present' => $present, 'absent' => $monthRecords->filter(fn (mixed $record): bool => $this->normalizedStatus((string) data_get($record, 'status')) === 'ABSENT')->count(), 'leave' => $monthRecords->filter(fn (mixed $record): bool => $this->normalizedStatus((string) data_get($record, 'status')) === 'ON_LEAVE')->count(), 'attendance_rate' => $monthRecords->count() > 0 ? round(($present / $monthRecords->count()) * 100, 2) : 0];
        })->sortKeys()->values();

        return response()->json(['data' => ['year' => (int) $data['year'], 'months' => $months, 'records' => $records->count()]]);
    }

    public function policy(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $policy = $this->attendancePolicy($school, (int) $context->id());

        return response()->json(['data' => $policy]);
    }

    public function updatePolicy(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'working_days' => ['required', 'array', 'min:1'], 'working_days.*' => ['integer', 'between:1,7'],
            'holidays' => ['nullable', 'array'], 'holidays.*' => ['date'],
            'late_after' => ['nullable', 'date_format:H:i'], 'early_before' => ['nullable', 'date_format:H:i'],
            'late_counts_as_present' => ['required', 'boolean'], 'half_day_credit' => ['required', 'numeric', 'between:0,1'],
        ]);
        $policy = AttendancePolicy::query()->updateOrCreate(['school_id' => $school->id], $data + ['tenant_id' => $context->id()]);

        return response()->json(['data' => $policy]);
    }

    public function leaves(Request $request, TenantContext $context, GuardianService $guardians): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = LeaveApplication::query()->where('school_id', $school->id)->with(['student:id,first_name,last_name', 'employee:id,name'])->latest();
        if ($request->user()->role === 'parent') {
            $query->whereIn('student_id', $guardians->accessibleStudents($school, $request->user())->select('students.id'));
        } else {
            $this->ensureEmployeeAttendanceManager($request->user());
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return response()->json($query->paginate($this->perPage($request)));
    }

    public function applyLeave(Request $request, TenantContext $context, AuditService $audit, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'student_id' => ['nullable', 'required_without:employee_id', 'integer', Rule::exists('students', 'id')->where('school_id', $school->id)],
            'employee_id' => ['nullable', 'required_without:student_id', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)],
            'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'leave_type' => ['required', 'string', 'max:50'], 'reason' => ['required', 'string', 'max:2000'],
        ]);
        abort_if(isset($data['student_id']) && isset($data['employee_id']), 422, 'A leave application can target either a student or an employee, not both.');
        if (isset($data['employee_id']) && ! in_array($request->user()->role, ['super_admin', 'school_admin', 'principal', 'hr'], true)) {
            abort_unless((int) $data['employee_id'] === (int) $request->user()->id, 403, 'You can only submit leave for your own employee record.');
        }
        if (isset($data['student_id'])) {
            $student = $school->students()->findOrFail($data['student_id']);
            abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::applyLeave / attendance create', $student, 'branch'), 403, 'Permission denied for this student leave request.');
        }
        $leave = LeaveApplication::query()->create($data + ['tenant_id' => $context->id(), 'school_id' => $school->id]);
        $audit->record($school, 'attendance.leave_applied', LeaveApplication::class, $leave->id);

        return response()->json(['data' => $leave], 201);
    }

    public function reviewLeave(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])], 'review_note' => ['nullable', 'string', 'max:2000']]);
        $leave = LeaveApplication::query()->where('school_id', $school->id)->findOrFail($id);
        abort_if($leave->status !== 'pending', 422, 'This leave application has already been reviewed.');
        $leave->update(['status' => $data['decision'], 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null]);
        $audit->record($school, 'attendance.leave_'.$data['decision'], LeaveApplication::class, $leave->id);

        return response()->json(['data' => $leave->fresh()]);
    }

    public function notificationLogs(Request $request, TenantContext $context): JsonResponse
    {
        $this->ensureEmployeeAttendanceManager($request->user());
        $school = $this->school($request, $context);

        return response()->json(AttendanceNotificationLog::query()->where('school_id', $school->id)->latest()->paginate($this->perPage($request)));
    }

    public function notificationLog(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $this->ensureEmployeeAttendanceManager($request->user());
        $school = $this->school($request, $context);
        $notification = AttendanceNotificationLog::query()
            ->where('school_id', $school->id)
            ->with(['attendance.student:id,first_name,last_name', 'attendance.session:id,session_date,class_name,section,period'])
            ->findOrFail($id);

        return response()->json(['data' => $notification]);
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        $user = $request->user();
        if ($user->school_id) {
            return $tenant->schools()->whereKey($user->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'A school must be assigned to this user.');

        return $tenant->schools()->firstOrFail();
    }

    private function attendancePolicy(School $school, int $tenantId): AttendancePolicy
    {
        return AttendancePolicy::query()->firstOrCreate(['school_id' => $school->id], [
            'tenant_id' => $tenantId, 'working_days' => [1, 2, 3, 4, 5], 'holidays' => [], 'late_counts_as_present' => true, 'half_day_credit' => 0.5,
        ]);
    }

    private function workingDays(CarbonImmutable $from, CarbonImmutable $to, AttendancePolicy $policy): int
    {
        return count($this->workingDateKeys($from, $to, $policy));
    }

    /** @return array<int, string> */
    private function workingDateKeys(CarbonImmutable $from, CarbonImmutable $to, AttendancePolicy $policy): array
    {
        $workingWeekdays = $policy->working_days ?? [1, 2, 3, 4, 5];
        $holidays = $policy->holidays ?? [];
        $dates = [];
        for ($date = $from; $date->lte($to); $date = $date->addDay()) {
            $dateKey = $date->toDateString();
            if (in_array($date->dayOfWeekIso, $workingWeekdays, true) && ! in_array($dateKey, $holidays, true)) {
                $dates[] = $dateKey;
            }
        }

        return $dates;
    }

    /** @param Collection<int, LeaveApplication> $leaves
     * @return array<int, string>
     */
    private function leaveDateKeys(Collection $leaves, CarbonImmutable $from, CarbonImmutable $to, AttendancePolicy $policy): array
    {
        $workingDates = array_flip($this->workingDateKeys($from, $to, $policy));
        $coveredDays = [];
        foreach ($leaves as $leave) {
            $leaveFrom = CarbonImmutable::parse($leave->starts_on)->max($from);
            $leaveTo = CarbonImmutable::parse($leave->ends_on)->min($to);
            for ($date = $leaveFrom; $date->lte($leaveTo); $date = $date->addDay()) {
                $dateKey = $date->toDateString();
                if (isset($workingDates[$dateKey])) {
                    $coveredDays[$dateKey] = $dateKey;
                }
            }
        }

        return array_values($coveredDays);
    }

    /** @return array<int, string> */
    private function approvedLeaveDateKeys(School $school, int $studentId, CarbonImmutable $from, CarbonImmutable $to, AttendancePolicy $policy): array
    {
        $leaves = LeaveApplication::query()->where('school_id', $school->id)->where('student_id', $studentId)->where('status', 'approved')->whereDate('starts_on', '<=', $to)->whereDate('ends_on', '>=', $from)->get();

        return $this->leaveDateKeys($leaves, $from, $to, $policy);
    }

    private function dailyCredit(Collection $records, AttendancePolicy $policy): float
    {
        if ($records->contains(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'PRESENT' || ($this->normalizedStatus($record->status) === 'LATE' && $policy->late_counts_as_present))) {
            return 1.0;
        }
        if ($records->contains(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'HALF_DAY')) {
            return (float) $policy->half_day_credit;
        }

        return 0.0;
    }

    private function notifyParent(School $school, Student $student, StudentAttendance $attendance): int
    {
        $attendance->loadMissing(['session']);
        $guardians = StudentGuardian::query()
            ->where('student_id', $student->getKey())
            ->where('school_id', $school->getKey())
            ->where('authorized_for_portal', true)
            ->where('receives_academic_notices', true)
            ->with(['guardian:id,email,user_id', 'guardian.user:id,email'])
            ->get();
        $recipients = collect();
        foreach ($guardians as $guardian) {
            $guardianRecord = $guardian->getRelationValue('guardian');
            if ($guardianRecord instanceof Guardian && $guardianRecord->getAttribute('email')) {
                $recipients->push(['address' => $guardianRecord->getAttribute('email'), 'user_id' => $guardianRecord->getAttribute('user_id')]);
            }
            $guardianUser = $guardianRecord instanceof Guardian ? $guardianRecord->getRelationValue('user') : null;
            if ($guardianUser instanceof User && $guardianUser->getAttribute('email')) {
                $recipients->push(['address' => $guardianUser->getAttribute('email'), 'user_id' => $guardianRecord->getAttribute('user_id')]);
            }
        }
        $queued = 0;
        foreach ($recipients->unique('address') as $recipient) {
            $address = $recipient['address'];
            if (AttendanceNotificationLog::query()
                ->where('student_attendance_id', $attendance->id)
                ->where('recipient', $address)
                ->where('channel', 'mail')
                ->where('status', '!=', 'failed')
                ->exists()) {
                continue;
            }
            $notificationLog = AttendanceNotificationLog::query()->create([
                'tenant_id' => $attendance->tenant_id, 'school_id' => $school->getKey(), 'student_attendance_id' => $attendance->id,
                'recipient_user_id' => $recipient['user_id'], 'recipient' => $address, 'channel' => 'mail', 'status' => 'queued',
            ]);
            Notification::route('mail', $address)->notify(new StudentAbsenceNotification($student->full_name, $attendance->session->session_date->toDateString(), $notificationLog->id));
            $queued++;
        }

        return $queued;
    }

    private function queueParentReminder(School $school, mixed $attendance): int
    {
        if (! $attendance instanceof StudentAttendance) {
            return 0;
        }

        $student = $attendance->getAttribute('student');
        if (! $student instanceof Student) {
            return 0;
        }

        return $this->notifyParent($school, $student, $attendance);
    }

    private function allowedStudentIds(School $school, User $user, PermissionService $permissions): Builder
    {
        $students = $school->students()->select('students.id');
        $permissions->restrictStudentQuery($students, $user, $school->getKey());

        return $students;
    }

    private function ensureEmployeeAttendanceManager(User $user): void
    {
        abort_unless(in_array($user->role, ['super_admin', 'school_admin', 'principal', 'hr'], true), 403, 'Only authorised school managers can manage employee attendance.');
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request, 25, 100, 10);
    }

    private function normalizedStatus(?string $status): string
    {
        $normalized = strtoupper(trim($status ?: 'NOT_MARKED'));

        return self::STATUS_ALIASES[$normalized] ?? $normalized;
    }

    /**
     * @return array<int, string>
     */
    private function acceptedStatuses(): array
    {
        return array_values(array_unique([
            ...self::STATUSES,
            ...array_map('strtolower', self::STATUSES),
            ...array_keys(self::STATUS_ALIASES),
            ...array_map('strtolower', array_keys(self::STATUS_ALIASES)),
        ]));
    }
}

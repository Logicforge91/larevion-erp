<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrection;
use App\Models\AttendanceNotificationLog;
use App\Models\AttendanceSession;
use App\Models\EmployeeAttendance;
use App\Models\LeaveApplication;
use App\Models\Period;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function index(): View
    {
        return $this->render('student');
    }

    public function student(): View
    {
        return $this->render('student');
    }

    public function show(string $screen): View
    {
        return $this->render($screen);
    }

    private function render(string $screen): View
    {
        $school = $this->workspace->current();
        $date = $this->requestedDate();
        $period = request()->string('period')->trim()->value() ?: 'full-day';
        $subjectId = request()->integer('subject_id') ?: null;
        $branchId = $this->workspace->selectedBranchId($school);

        $allStudents = $school->exists
            ? $school->students()
                ->where('status', 'active')
                ->select(['id', 'school_id', 'branch_id', 'first_name', 'last_name', 'roll_number', 'class_name', 'section'])
                ->orderBy('class_name')
                ->orderBy('section')
                ->orderBy('roll_number')
                ->get()
            : collect();
        $classOptions = $allStudents->pluck('class_name')->filter()->unique()->values()->all();
        $className = request()->string('class_name')->trim()->value() ?: ($classOptions[0] ?? 'No class selected');
        $classStudents = $allStudents->where('class_name', $className);
        $sectionOptions = $classStudents->pluck('section')->filter()->unique()->values()->all();
        $section = request()->string('section')->trim()->value() ?: ($sectionOptions[0] ?? '');
        $selectedStudents = $classStudents
            ->when($section !== '', fn (Collection $students): Collection => $students->where('section', $section))
            ->when($branchId, fn (Collection $students): Collection => $students->where('branch_id', $branchId));

        $records = $school->exists
            ? StudentAttendance::query()
                ->where('school_id', $school->id)
                ->whereHas('session', function ($query) use ($date, $period, $subjectId): void {
                    $query->whereDate('session_date', $date->toDateString())
                        ->where('session_type', 'student')
                        ->where('period', $period)
                        ->when($subjectId, fn ($subjectQuery) => $subjectQuery->where('subject_id', $subjectId));
                })
                ->with([
                    'student:id,branch_id,first_name,last_name,roll_number,class_name,section',
                    'session:id,session_date,class_name,section,period,subject_id,workflow_status,updated_at',
                ])
                ->get()
                ->filter(fn (StudentAttendance $record): bool => $record->student !== null
                    && $record->student->class_name === $className
                    && ($section === '' || ($record->student->section ?? '') === $section)
                    && (! $branchId || (int) $record->student->branch_id === $branchId))
                ->values()
            : collect();
        $session = $this->sessionFor($school, $date, $className, $section, $period, $subjectId, $branchId);
        $academicYears = $school->exists ? $school->academicYears()->orderByDesc('starts_on')->pluck('name')->all() : [];
        $branches = $school->exists ? $school->branches()->orderBy('name')->get(['id', 'name']) : collect();
        $periodOptions = $this->periodOptions($school, $branchId, $period);
        $subjectOptions = $school->exists ? $school->subjects()->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect();
        $monthlyDays = $this->monthlyDays($school, $date);
        $monthlyRates = collect($monthlyDays)->map(fn (array $day): float => (float) rtrim($day['rate'], '%'));
        $staffAttendance = $this->staffAttendance($school, $date);
        $staffPresent = collect($staffAttendance)->whereIn('status', ['Present', 'Late'])->count();
        $staffAbsent = collect($staffAttendance)->where('status', 'Absent')->count();
        $staffLeave = collect($staffAttendance)->where('status', 'On leave')->count();
        $staffTotal = count($staffAttendance);
        $leaveStudents = $screen === 'leave-approvals' && $school->exists
            ? $school->students()->where('status', 'active')->orderBy('last_name')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'class_name', 'section'])
            : collect();
        $leaveEmployees = $screen === 'leave-approvals' && $school->exists
            ? $school->users()
                ->where('is_active', true)
                ->whereNotIn('role', ['student', 'parent', 'vendor', 'super_admin'])
                ->orderBy('name')
                ->get(['id', 'name', 'role'])
            : collect();

        return view('attendance.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'attendance',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'attendanceDate' => $date->format('d F Y'),
            'attendanceDateInput' => $date->toDateString(),
            'academicYear' => $academicYears[0] ?? 'No academic year configured',
            'academicYearOptions' => $academicYears,
            'branchOptions' => $branches->pluck('name')->all(),
            'branchRecords' => $branches,
            'selectedBranchId' => $branchId,
            'className' => $className,
            'section' => $section,
            'classOptions' => $classOptions,
            'sectionOptions' => $sectionOptions,
            'period' => $period,
            'periodOptions' => $periodOptions,
            'subjectOptions' => $subjectOptions,
            'selectedSubjectId' => $subjectId,
            'workflow' => $this->workflow($session),
            'students' => $this->students($selectedStudents, $records),
            'attendanceSummary' => $this->attendanceSummary($selectedStudents, $records),
            'dailyClasses' => $this->dailyClasses($school, $date),
            'monthlyDays' => $monthlyDays,
            'monthlySummary' => [
                'average' => $monthlyRates->isNotEmpty() ? round($monthlyRates->avg(), 1) : 0,
                'below' => $monthlyRates->filter(fn (float $rate): bool => $rate < 90)->count(),
                'days' => count($monthlyDays),
                'best' => 'Based on stored class attendance',
            ],
            'staffAttendance' => $staffAttendance,
            'staffAttendanceSummary' => ['present' => $staffPresent, 'absent' => $staffAbsent, 'leave' => $staffLeave, 'total' => $staffTotal, 'rate' => $staffTotal > 0 ? round(($staffPresent / $staffTotal) * 100, 1) : 0],
            'leaveStudents' => $leaveStudents,
            'leaveEmployees' => $leaveEmployees,
            'correctionRequests' => $this->correctionRequests($school),
            'leaveApprovals' => $this->leaveApprovals($school),
            'reportRows' => $this->reportRows($school),
            'notificationHistory' => $this->notificationHistory($school),
            'reportTrend' => $monthlyDays,
            'actionCounts' => $this->actionCounts($school),
        ]);
    }

    /**
     * @param  Collection<int, Student>  $selectedStudents
     * @param  Collection<int, StudentAttendance>  $records
     * @return array<int, array<string, mixed>>
     */
    private function students(Collection $selectedStudents, Collection $records): array
    {
        $recordByStudent = $records->keyBy('student_id');

        return $selectedStudents->map(function (Student $student) use ($recordByStudent): array {
            $record = $recordByStudent->get($student->id);
            $status = $this->normalizedStatus($record?->status);
            $displayStatus = match ($status) {
                'PRESENT', 'HALF_DAY' => 'Present',
                'LATE' => 'Late',
                'ABSENT' => 'Absent',
                'ON_LEAVE' => 'Leave',
                default => 'Not marked',
            };

            return [
                'id' => $student->id,
                'name' => $student->full_name,
                'initials' => $this->initials($student->full_name),
                'roll' => (string) ($student->roll_number ?? '—'),
                'class_name' => $student->class_name ?? '',
                'section' => $student->section ?? '',
                'branch_id' => $student->branch_id,
                'status' => $displayStatus,
                'tone' => $this->tone($status),
                'remarks' => $record?->remarks ?: '',
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, Student>  $selectedStudents
     * @param  Collection<int, StudentAttendance>  $records
     * @return array{present:int, absent:int, leave:int, total:int, rate:float}
     */
    private function attendanceSummary(Collection $selectedStudents, Collection $records): array
    {
        $present = $records->filter(fn (StudentAttendance $record): bool => in_array($this->normalizedStatus($record->status), ['PRESENT', 'LATE'], true))->count();
        $absent = $records->filter(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'ABSENT')->count();
        $leave = $records->filter(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'ON_LEAVE')->count();
        $total = $selectedStudents->count();
        $marked = $present + $absent + $leave;

        return [
            'present' => $present,
            'absent' => $absent,
            'leave' => $leave,
            'total' => $total,
            'rate' => $marked > 0 ? round(($present / $marked) * 100, 1) : 0,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dailyClasses(School $school, CarbonImmutable $date): array
    {
        if (! $school->exists) {
            return [];
        }

        $records = StudentAttendance::query()
            ->where('school_id', $school->id)
            ->whereHas('session', fn ($query) => $query->whereDate('session_date', $date->toDateString())->where('session_type', 'student')->whereIn('workflow_status', ['submitted', 'approved']))
            ->with(['student:id,first_name,last_name,class_name,section', 'session:id,workflow_status'])
            ->get();

        return $records->groupBy(fn (StudentAttendance $record): string => trim(($record->student?->class_name ?? 'Unassigned').' · '.($record->student?->section ?? '—')))->map(function (Collection $classRecords, string $class): array {
            $present = $classRecords->filter(fn (StudentAttendance $record): bool => in_array($this->normalizedStatus($record->status), ['PRESENT', 'LATE'], true))->count();
            $absent = $classRecords->filter(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'ABSENT')->count();
            $leave = $classRecords->filter(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'ON_LEAVE')->count();
            $total = $classRecords->count();
            $rate = $total > 0 ? round(($present / $total) * 100) : 0;

            return [
                'class' => $class,
                'teacher' => 'Not assigned',
                'students' => (string) $total,
                'present' => (string) $present,
                'absent' => (string) $absent,
                'leave' => (string) $leave,
                'rate' => $rate.'%',
                'tone' => $rate >= 90 ? 'active' : 'warning',
            ];
        })->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function monthlyDays(School $school, CarbonImmutable $date): array
    {
        if (! $school->exists) {
            return [];
        }

        return StudentAttendance::query()
            ->where('school_id', $school->id)
            ->whereHas('session', fn ($query) => $query->whereBetween('session_date', [$date->startOfMonth()->toDateString(), $date->endOfMonth()->toDateString()])->where('session_type', 'student')->whereIn('workflow_status', ['submitted', 'approved']))
            ->with('session:id,session_date')
            ->get()
            ->groupBy(fn (StudentAttendance $record): string => $record->session->session_date->toDateString())
            ->map(function (Collection $dayRecords): array {
                $date = $dayRecords->first()->session->session_date;
                $total = $dayRecords->count();
                $present = $dayRecords->filter(fn (StudentAttendance $record): bool => in_array($this->normalizedStatus($record->status), ['PRESENT', 'LATE'], true))->count();
                $rate = $total > 0 ? round(($present / $total) * 100) : 0;

                return ['day' => $date->format('d'), 'weekday' => $date->format('D'), 'rate' => $rate.'%', 'present' => (string) $present, 'status' => $rate >= 90 ? 'Good' : 'Needs attention', 'tone' => $rate >= 90 ? 'good' : 'watch'];
            })->sortBy('day')->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function reportRows(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        $records = StudentAttendance::query()->where('school_id', $school->id)->whereHas('session', fn ($query) => $query->where('session_type', 'student')->whereIn('workflow_status', ['submitted', 'approved']))->get(['status']);
        $total = $records->count();
        $present = $records->filter(fn (StudentAttendance $record): bool => in_array($this->normalizedStatus($record->status), ['PRESENT', 'LATE'], true))->count();

        return [
            ['label' => 'Overall attendance', 'value' => ($total > 0 ? round(($present / $total) * 100, 1) : 0).'%', 'change' => '—', 'copy' => 'Based on recorded student attendance', 'tone' => 'green'],
            ['label' => 'Recorded attendance', 'value' => (string) $total, 'change' => '—', 'copy' => 'Student session records', 'tone' => 'blue'],
            ['label' => 'Absent records', 'value' => (string) $records->filter(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'ABSENT')->count(), 'change' => '—', 'copy' => 'Requires follow-up', 'tone' => 'orange'],
            ['label' => 'Leave records', 'value' => (string) $records->filter(fn (StudentAttendance $record): bool => $this->normalizedStatus($record->status) === 'ON_LEAVE')->count(), 'change' => '—', 'copy' => 'Approved leave data', 'tone' => 'purple'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function staffAttendance(School $school, CarbonImmutable $date): array
    {
        if (! $school->exists) {
            return [];
        }

        $staff = $school->users()
            ->where('is_active', true)
            ->whereNotIn('role', ['student', 'parent', 'vendor', 'super_admin'])
            ->with('department:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'department_id']);
        $records = EmployeeAttendance::query()
            ->where('school_id', $school->id)
            ->whereHas('session', fn ($query) => $query->whereDate('session_date', $date->toDateString())->where('session_type', 'employee'))
            ->with(['session:id,session_date'])
            ->latest('id')
            ->get()
            ->keyBy('employee_id');

        return $staff->map(function ($employee) use ($records): array {
            $attendance = $records->get($employee->id);
            $status = $this->normalizedStatus($attendance?->status);

            return [
                'id' => $employee->id,
                'name' => $employee->name,
                'initials' => $this->initials($employee->name),
                'role' => str($employee->role)->replace('_', ' ')->title()->toString(),
                'department' => $employee->department?->name ?? 'School operations',
                'checkIn' => $attendance?->arrival_time ? substr((string) $attendance->arrival_time, 0, 5) : '',
                'checkOut' => $attendance?->departure_time ? substr((string) $attendance->departure_time, 0, 5) : '',
                'status' => $this->displayStatus($status),
                'tone' => $this->tone($status),
                'remarks' => $attendance?->remarks ?? '',
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function correctionRequests(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return AttendanceCorrection::query()
            ->where('school_id', $school->id)
            ->with(['attendance.student:id,first_name,last_name', 'attendance.session:id,session_date', 'requester:id,name'])
            ->latest()
            ->get()
            ->map(function (AttendanceCorrection $correction): array {
                $status = strtolower((string) $correction->status);

                return [
                    'number' => 'COR-'.$correction->id,
                    'requester' => $correction->requester?->name ?? 'School staff',
                    'subject' => $correction->attendance?->student?->full_name ?? 'Student record',
                    'date' => $correction->attendance?->session?->session_date?->format('d M Y') ?? '—',
                    'change' => $this->displayStatus($this->normalizedStatus($correction->requested_status)),
                    'reason' => $correction->reason,
                    'status' => $status === 'pending' ? 'Pending review' : str($status)->title()->toString(),
                    'tone' => $status === 'pending' ? 'pending' : ($status === 'approved' ? 'approved' : 'inactive'),
                    'id' => $correction->id,
                ];
            })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function leaveApprovals(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return LeaveApplication::query()
            ->where('school_id', $school->id)
            ->with(['student:id,first_name,last_name', 'employee:id,name,role'])
            ->latest()
            ->get()
            ->map(function (LeaveApplication $leave): array {
                $name = $leave->student?->full_name ?? $leave->employee?->name ?? 'Unknown applicant';
                $status = strtolower((string) $leave->status);

                return [
                    'name' => $name,
                    'initials' => $this->initials($name),
                    'role' => $leave->student ? 'Student' : str($leave->employee?->role ?? 'Staff')->replace('_', ' ')->title()->toString(),
                    'type' => str($leave->leave_type)->replace('_', ' ')->title()->toString(),
                    'dates' => $leave->starts_on->format('d M').' – '.$leave->ends_on->format('d M Y'),
                    'days' => $leave->starts_on->diffInDays($leave->ends_on) + 1,
                    'requestedBy' => 'School staff',
                    'status' => str($status)->title()->toString(),
                    'tone' => $status === 'pending' ? 'pending' : ($status === 'approved' ? 'approved' : 'inactive'),
                    'id' => $leave->id,
                ];
            })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function notificationHistory(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return AttendanceNotificationLog::query()
            ->where('school_id', $school->id)
            ->with(['attendance.student:id,first_name,last_name'])
            ->latest()
            ->get()
            ->map(function (AttendanceNotificationLog $notification): array {
                $status = strtolower((string) $notification->status);
                $displayStatus = match ($status) {
                    'sent' => 'Delivered',
                    'failed' => 'Failed',
                    default => 'Pending',
                };

                return [
                    'title' => 'Absence alert · '.($notification->attendance?->student?->full_name ?? 'Student'),
                    'recipient' => $notification->recipient ?? '—',
                    'channel' => str($notification->channel)->title()->toString(),
                    'sent' => $notification->sent_at?->format('d M Y H:i') ?? 'Queued',
                    'delivered' => $notification->sent_at?->diffForHumans() ?? 'Awaiting delivery',
                    'status' => $displayStatus,
                    'tone' => $status === 'sent' ? 'approved' : ($status === 'failed' ? 'inactive' : 'pending'),
                ];
            })->all();
    }

    /**
     * @return array{corrections:int, notifications:int, leave:int}
     */
    private function actionCounts(School $school): array
    {
        if (! $school->exists) {
            return ['corrections' => 0, 'notifications' => 0, 'leave' => 0];
        }

        return [
            'corrections' => AttendanceCorrection::query()->where('school_id', $school->id)->where('status', 'pending')->count(),
            'notifications' => AttendanceNotificationLog::query()->where('school_id', $school->id)->whereIn('status', ['queued', 'failed'])->count(),
            'leave' => LeaveApplication::query()->where('school_id', $school->id)->where('status', 'pending')->count(),
        ];
    }

    private function sessionFor(School $school, CarbonImmutable $date, string $className, string $section, string $period, ?int $subjectId, ?int $branchId): ?AttendanceSession
    {
        if (! $school->exists || $className === 'No class selected') {
            return null;
        }

        return AttendanceSession::query()
            ->where('school_id', $school->id)
            ->whereDate('session_date', $date->toDateString())
            ->where('session_type', 'student')
            ->where('class_name', $className)
            ->where('section', $section)
            ->where('period', $period)
            ->where('subject_id', $subjectId)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->latest('id')
            ->first();
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    private function periodOptions(School $school, ?int $branchId, string $selectedPeriod): array
    {
        $options = [['value' => 'full-day', 'label' => 'Full day']];
        if (! $school->exists) {
            return $options;
        }

        $periods = Period::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->where('is_break', false)
            ->where(function ($query) use ($branchId): void {
                $query->whereNull('branch_id');
                if ($branchId) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->orderBy('period_number')
            ->get(['id', 'name', 'starts_at', 'ends_at']);
        foreach ($periods as $period) {
            $options[] = ['value' => 'period-'.$period->id, 'label' => $period->name.' · '.substr($period->starts_at, 0, 5).'–'.substr($period->ends_at, 0, 5)];
        }

        if (! collect($options)->contains('value', $selectedPeriod)) {
            $options[] = ['value' => $selectedPeriod, 'label' => str($selectedPeriod)->replace('-', ' ')->title()->toString()];
        }

        return $options;
    }

    private function workflow(?AttendanceSession $session): array
    {
        $status = $session?->workflow_status ?: 'draft';

        return ['status' => str($status)->title()->toString(), 'tone' => $status === 'approved' ? 'active' : 'pending', 'lastSaved' => $session?->updated_at?->format('d M Y H:i') ?: 'Not saved', 'reviewer' => 'Assigned approver'];
    }

    private function requestedDate(): CarbonImmutable
    {
        $value = request()->string('date')->trim()->value();

        return $value !== '' ? CarbonImmutable::parse($value) : CarbonImmutable::today();
    }

    private function normalizedStatus(?string $status): string
    {
        return strtoupper($status ?: 'NOT_MARKED');
    }

    private function displayStatus(string $status): string
    {
        return match ($status) {
            'PRESENT' => 'Present',
            'ABSENT' => 'Absent',
            'LATE' => 'Late',
            'ON_LEAVE' => 'On leave',
            'HALF_DAY' => 'Half day',
            default => 'Not marked',
        };
    }

    private function tone(string $status): string
    {
        return match ($status) {
            'PRESENT', 'LATE' => 'active',
            'ABSENT' => 'warning',
            'ON_LEAVE' => 'information',
            default => 'pending',
        };
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))->filter()->map(fn (string $part): string => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\EmployeeAttendance;
use App\Models\LeaveApplication;
use App\Models\StudentAttendance;
use App\Models\TimetableEntry;
use App\Models\WorkspaceRecord;
use App\Services\RoleDashboardService;
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class SchoolAdminController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
        private readonly SchoolWorkspace $workspace,
        private readonly RoleDashboardService $roleDashboards,
    ) {}

    public function index(?string $workspaceRole = null): View
    {
        $role = auth()->user()?->role ?: 'school_admin';
        abort_unless($workspaceRole === null || $workspaceRole === $role, 403);

        $school = $this->workspace->current();
        $branchId = $this->workspace->selectedBranchId($school);
        $selectedAcademicYear = $this->workspace->academicYear($school);
        $now = now();
        $today = $now->copy()->startOfDay();
        $currentDay = $today->dayOfWeekIso;
        $greeting = match (true) {
            $now->hour >= 17 => 'evening',
            $now->hour >= 12 => 'afternoon',
            default => 'morning',
        };
        $studentTotal = $school->exists ? $school->students()->when($branchId, fn ($query) => $query->where('branch_id', $branchId))->count() : 0;
        $todayAttendance = $school->exists
            ? StudentAttendance::query()
                ->where('school_id', $school->getKey())
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->whereHas('session', fn ($query) => $query->whereDate('session_date', today())->where('session_type', 'student')->whereIn('workflow_status', ['submitted', 'approved']))
            : null;
        $attendanceAggregate = $todayAttendance
            ? (clone $todayAttendance)
                ->selectRaw("COUNT(*) AS aggregate_total, COALESCE(SUM(CASE WHEN status IN ('PRESENT', 'LATE') THEN 1 ELSE 0 END), 0) AS aggregate_present")
                ->first()
            : null;
        $attendanceTotal = (int) ($attendanceAggregate->aggregate_total ?? 0);
        $present = (int) ($attendanceAggregate->aggregate_present ?? 0);
        if ($school->exists && $attendanceTotal === 0) {
            $legacyAggregate = $school->attendanceRecords()
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->when($selectedAcademicYear, fn ($query) => $query->where('academic_year_id', $selectedAcademicYear->getKey()))
                ->whereDate('attendance_date', today())
                ->whereIn('workflow_status', ['submitted', 'approved'])
                ->selectRaw("COUNT(*) AS aggregate_total, COALESCE(SUM(CASE WHEN status IN ('present', 'late') THEN 1 ELSE 0 END), 0) AS aggregate_present")
                ->first();
            $attendanceTotal = (int) ($legacyAggregate->aggregate_total ?? 0);
            $present = (int) ($legacyAggregate->aggregate_present ?? 0);
        }
        $applications = $school->exists
            ? $school->admissionApplications()
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->when($selectedAcademicYear, fn ($query) => $query->where('academic_year_id', $selectedAcademicYear->getKey()))
            : null;
        $applicationAggregate = $applications
            ? (clone $applications)
                ->selectRaw("COUNT(*) AS aggregate_total, COALESCE(SUM(CASE WHEN status IN ('submitted', 'under_review') THEN 1 ELSE 0 END), 0) AS aggregate_review, COALESCE(SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END), 0) AS aggregate_approved")
                ->first()
            : null;
        $applicationTotal = (int) ($applicationAggregate->aggregate_total ?? 0);
        $underReview = (int) ($applicationAggregate->aggregate_review ?? 0);
        $approved = (int) ($applicationAggregate->aggregate_approved ?? 0);
        $academicYear = $selectedAcademicYear?->name;
        $branches = $school->exists ? $school->branches()->where('is_active', true)->count() : 0;
        $attendanceRate = $attendanceTotal > 0 ? round(($present / $attendanceTotal) * 100, 1) : 0;
        $staffTotal = $school->exists ? $school->users()->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin'])->count() : 0;
        $staffPresent = $school->exists
            ? EmployeeAttendance::query()->where('school_id', $school->getKey())->whereHas('session', fn ($query) => $query->whereDate('session_date', today()))->whereIn('status', ['present', 'late'])->distinct('employee_id')->count('employee_id')
            : 0;
        $leaveRequests = $school->exists ? LeaveApplication::query()->where('school_id', $school->getKey())->where('status', 'pending')->count() : 0;
        $upcomingSchedule = $school->exists
            ? TimetableEntry::query()
                ->where('school_id', $school->getKey())
                ->when($branchId, fn ($query) => $query->where(function ($branchQuery) use ($branchId): void {
                    $branchQuery->whereNull('branch_id')->orWhere('branch_id', $branchId);
                }))
                ->when($selectedAcademicYear, fn ($query) => $query->whereHas('timetable', fn ($timetableQuery) => $timetableQuery->where('academic_year_id', $selectedAcademicYear->getKey())))
                ->whereIn('day_of_week', collect(range(0, 6))->map(fn (int $offset): int => (($currentDay - 1 + $offset) % 7) + 1)->all())
                ->with(['period', 'subject', 'academicClass', 'section', 'teacher'])
                ->limit(250)
                ->get()
                ->filter(function (TimetableEntry $entry) use ($currentDay, $now): bool {
                    $daysAhead = ((int) $entry->day_of_week - $currentDay + 7) % 7;

                    return $daysAhead !== 0 || ! $entry->period?->starts_at || $entry->period->starts_at >= $now->format('H:i:s');
                })
                ->sortBy(function (TimetableEntry $entry) use ($currentDay): int {
                    $daysAhead = ((int) $entry->day_of_week - $currentDay + 7) % 7;

                    return ($daysAhead * 1000) + (int) ($entry->period?->period_number ?? 0);
                })
                ->take(6)
                ->map(function (TimetableEntry $entry) use ($today, $currentDay): array {
                    $daysAhead = ((int) $entry->day_of_week - $currentDay + 7) % 7;

                    return [
                        'day' => $daysAhead === 0 ? 'Today' : $today->copy()->addDays($daysAhead)->format('D, d M'),
                        'time' => trim(($entry->period?->starts_at ?: '—').' – '.($entry->period?->ends_at ?: '—')),
                        'title' => ($entry->subject?->name ?: 'Lesson').' · '.($entry->academicClass?->name ?: 'Class'),
                        'description' => ($entry->section?->name ? 'Section '.$entry->section->name.' · ' : '').($entry->teacher?->name ?: 'Teacher not assigned'),
                        'tone' => 'blue',
                    ];
                })
                ->values()
                ->all()
            : [];
        $attentionItems = [];
        if ($underReview > 0) {
            $attentionItems[] = ['count' => $underReview, 'title' => 'Applications need review', 'description' => 'Admission applications are waiting for a decision.', 'tone' => 'orange', 'url' => route('school-admin.admissions.screen', ['screen' => 'approvals'])];
        }
        if ($leaveRequests > 0) {
            $attentionItems[] = ['count' => $leaveRequests, 'title' => 'Leave requests pending', 'description' => 'Review staff and student leave applications.', 'tone' => 'purple', 'url' => route('school-admin.attendance.screen', ['screen' => 'leave-approvals'])];
        }
        if (! $academicYear) {
            $attentionItems[] = ['count' => 1, 'title' => 'Academic year is not configured', 'description' => 'Set the current year before publishing schedules and reports.', 'tone' => 'red', 'url' => route('school-admin.academics.screen', ['screen' => 'academic-year'])];
        }

        $roleDashboard = $this->roleDashboard($role, $school->getKey(), [
            'students' => $studentTotal,
            'staff' => $staffTotal,
            'branches' => $branches,
            'applications' => $applicationTotal,
        ]);

        return view('school-admin.index', [
            'school' => $school,
            'greeting' => $greeting,
            'activeSidebarKey' => 'dashboard',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'academicYear' => $academicYear ?: 'No academic year configured',
            'branchName' => $branchId ? $school->branches()->whereKey($branchId)->value('name') : null,
            'selectedBranchId' => $branchId,
            'selectedAcademicYearId' => $selectedAcademicYear?->getKey(),
            'metrics' => $roleDashboard['metrics'] ?: [
                ['icon' => 'student', 'tone' => 'blue', 'value' => number_format($studentTotal), 'label' => 'Total students'],
                ['icon' => 'check', 'tone' => 'green', 'value' => $attendanceRate.'%', 'label' => 'Today’s attendance'],
                ['icon' => 'users', 'tone' => 'purple', 'value' => number_format($staffTotal), 'label' => 'Staff members'],
                ['icon' => 'report', 'tone' => 'orange', 'value' => number_format($applicationTotal), 'label' => 'Applications'],
            ],
            'attendanceSummary' => [
                'present' => $present, 'total' => $attendanceTotal, 'rate' => $attendanceRate,
                'staffPresent' => $staffPresent, 'staffTotal' => $staffTotal, 'staffRate' => $staffTotal > 0 ? round(($staffPresent / $staffTotal) * 100, 1) : 0, 'leaveRequests' => $leaveRequests,
            ],
            'admissionSummary' => [
                'total' => $applicationTotal, 'underReview' => $underReview, 'approved' => $approved,
                'awaitingDocuments' => $school->exists ? $school->admissionApplications()->where('status', 'under_review')->whereJsonLength('documents', '<', 1)->count() : 0,
            ],
            'dashboardContext' => ['academicYear' => $academicYear ?: 'No academic year configured', 'branches' => $branches],
            'upcomingSchedule' => $upcomingSchedule,
            'attentionItems' => $attentionItems,
            'dashboardProfile' => $roleDashboard['profile'],
            'quickActions' => $roleDashboard['quickActions'],
            'roleActivity' => $roleDashboard['activity'],
            'currentUserName' => auth()->user()?->name ?? '',
            'dashboardView' => match ($role) {
                'school_owner' => 'school-admin.partials.dashboard-owner',
                'transport_manager' => 'school-admin.partials.dashboard-transport',
                'librarian' => 'school-admin.partials.dashboard-librarian',
                default => 'school-admin.partials.dashboard-school-admin',
            },
            'roleDashboardData' => $this->roleDashboards->workspaceDashboard($role, $school, [
                'students' => $studentTotal,
                'staff' => $staffTotal,
                'branches' => $branches,
                'applications' => $applicationTotal,
            ]),
        ]);
    }

    /**
     * @param  array{students: int, staff: int, branches: int, applications: int}  $schoolMetrics
     * @return array{profile: array{eyebrow: string, title: string, copy: string}, metrics: array<int, array<string, string>>, quickActions: array<int, array<string, string>>, activity: array<int, array<string, string>>}
     */
    private function roleDashboard(string $role, int $schoolId, array $schoolMetrics): array
    {
        $records = WorkspaceRecord::query()
            ->where('school_id', $schoolId)
            ->when(in_array($role, ['librarian', 'transport_manager'], true), fn ($query) => $query->where('module', $role === 'librarian' ? 'library' : 'transport'))
            ->latest('updated_at')
            ->limit(8)
            ->get();

        $activity = $records->take(5)->map(fn (WorkspaceRecord $record): array => [
            'title' => $record->name,
            'description' => $record->detail ?: $record->notes ?: str($record->screen)->headline()->toString(),
            'status' => str($record->status)->headline()->toString(),
            'time' => $record->updated_at?->diffForHumans() ?: 'Recently',
        ])->all();

        if ($role === 'librarian') {
            return [
                'profile' => ['eyebrow' => 'Library operations', 'title' => 'Library command centre', 'copy' => 'Manage the live catalogue, circulation, returns and overdue items.'],
                'metrics' => [
                    $this->metric('book', 'purple', (string) $records->count(), 'Catalogue records'),
                    $this->metric('arrow', 'blue', (string) $records->whereIn('status', ['issued', 'active'])->count(), 'Currently issued'),
                    $this->metric('warning', 'orange', (string) $records->where('status', 'overdue')->count(), 'Overdue items'),
                    $this->metric('check', 'green', (string) $records->whereIn('status', ['returned', 'completed'])->count(), 'Returned items'),
                ],
                'quickActions' => $this->specialistActions('library'),
                'activity' => $activity,
            ];
        }

        if ($role === 'transport_manager') {
            return [
                'profile' => ['eyebrow' => 'Transport operations', 'title' => 'Transport control room', 'copy' => 'Coordinate routes, vehicles, drivers and student transport safely.'],
                'metrics' => [
                    $this->metric('branch', 'blue', (string) $records->where('screen', 'routes')->count(), 'Configured routes'),
                    $this->metric('check', 'green', (string) $records->where('status', 'active')->count(), 'Active records'),
                    $this->metric('users', 'purple', (string) $records->where('screen', 'drivers')->count(), 'Driver records'),
                    $this->metric('warning', 'orange', (string) $records->whereIn('status', ['pending', 'reported'])->count(), 'Needs attention'),
                ],
                'quickActions' => $this->specialistActions('transport'),
                'activity' => $activity,
            ];
        }

        $profile = $role === 'school_owner'
            ? ['eyebrow' => 'Institution governance', 'title' => 'School owner overview', 'copy' => 'Monitor branches, people and institutional operations from verified school records.']
            : ['eyebrow' => 'School operations', 'title' => 'School administration overview', 'copy' => 'Keep daily school operations coordinated from one live workspace.'];

        return [
            'profile' => $profile,
            'metrics' => $role === 'school_owner' ? [
                $this->metric('branch', 'purple', (string) $schoolMetrics['branches'], 'Active branches'),
                $this->metric('student', 'blue', (string) $schoolMetrics['students'], 'Students'),
                $this->metric('users', 'green', (string) $schoolMetrics['staff'], 'Staff members'),
                $this->metric('report', 'orange', (string) $schoolMetrics['applications'], 'Applications'),
            ] : [],
            'quickActions' => $role === 'school_owner' ? $this->specialistActions('settings') : $this->specialistActions('school_admin'),
            'activity' => $activity,
        ];
    }

    /** @return array{icon: string, tone: string, value: string, label: string} */
    private function metric(string $icon, string $tone, string $value, string $label): array
    {
        return compact('icon', 'tone', 'value', 'label');
    }

    /** @return array<int, array{label: string, hint: string, icon: string, tone: string, url: string}> */
    private function specialistActions(string $workspace): array
    {
        return match ($workspace) {
            'library' => [
                ['label' => 'Catalogue', 'hint' => 'Books and resources', 'icon' => 'book', 'tone' => 'purple', 'url' => route('school-admin.operations.index', ['module' => 'library'])],
                ['label' => 'Issue records', 'hint' => 'Loans and returns', 'icon' => 'arrow', 'tone' => 'blue', 'url' => route('school-admin.operations.screen', ['module' => 'library', 'screen' => 'issue-return'])],
                ['label' => 'Overdue items', 'hint' => 'Follow-up queue', 'icon' => 'warning', 'tone' => 'orange', 'url' => route('school-admin.operations.screen', ['module' => 'library', 'screen' => 'fines'])],
                ['label' => 'Library reports', 'hint' => 'Circulation insight', 'icon' => 'chart', 'tone' => 'green', 'url' => route('school-admin.operations.screen', ['module' => 'reports', 'screen' => 'library-reports'])],
            ],
            'transport' => [
                ['label' => 'Routes', 'hint' => 'Stops and schedules', 'icon' => 'branch', 'tone' => 'blue', 'url' => route('school-admin.operations.index', ['module' => 'transport'])],
                ['label' => 'Vehicles', 'hint' => 'Fleet records', 'icon' => 'school', 'tone' => 'green', 'url' => route('school-admin.operations.screen', ['module' => 'transport', 'screen' => 'vehicles'])],
                ['label' => 'Drivers', 'hint' => 'Driver assignments', 'icon' => 'users', 'tone' => 'purple', 'url' => route('school-admin.operations.screen', ['module' => 'transport', 'screen' => 'drivers'])],
                ['label' => 'Transport reports', 'hint' => 'Operational insight', 'icon' => 'chart', 'tone' => 'orange', 'url' => route('school-admin.operations.screen', ['module' => 'reports', 'screen' => 'transport-reports'])],
            ],
            'settings' => [
                ['label' => 'Institution', 'hint' => 'School profile', 'icon' => 'school', 'tone' => 'purple', 'url' => route('school-admin.operations.index', ['module' => 'settings'])],
                ['label' => 'Branches', 'hint' => 'Campus directory', 'icon' => 'branch', 'tone' => 'blue', 'url' => route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'branches'])],
                ['label' => 'Users', 'hint' => 'Workspace access', 'icon' => 'users', 'tone' => 'green', 'url' => route('school-admin.users.index')],
                ['label' => 'Reports', 'hint' => 'Institution insight', 'icon' => 'chart', 'tone' => 'orange', 'url' => route('school-admin.operations.index', ['module' => 'reports'])],
            ],
            default => [
                ['label' => 'Attendance', 'hint' => 'Student attendance', 'icon' => 'check', 'tone' => 'blue', 'url' => route('school-admin.attendance.student')],
                ['label' => 'New admission', 'hint' => 'Create application', 'icon' => 'plus', 'tone' => 'purple', 'url' => route('school-admin.admissions.create')],
                ['label' => 'New enquiry', 'hint' => 'Capture a lead', 'icon' => 'users', 'tone' => 'orange', 'url' => route('school-admin.admissions.enquiries.create')],
                ['label' => 'Reports', 'hint' => 'School insight', 'icon' => 'chart', 'tone' => 'green', 'url' => route('school-admin.operations.index', ['module' => 'reports'])],
            ],
        };
    }
}

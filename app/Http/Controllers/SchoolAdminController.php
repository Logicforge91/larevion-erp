<?php

namespace App\Http\Controllers;

use App\Models\EmployeeAttendance;
use App\Models\LeaveApplication;
use App\Models\StudentAttendance;
use App\Models\TimetableEntry;
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class SchoolAdminController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function index(): View
    {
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
        $attendanceTotal = $todayAttendance?->count() ?? 0;
        $present = $todayAttendance?->whereIn('status', ['PRESENT', 'LATE'])->count() ?? 0;
        if ($school->exists && $attendanceTotal === 0) {
            $legacyAttendance = $school->attendanceRecords()
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->when($selectedAcademicYear, fn ($query) => $query->where('academic_year_id', $selectedAcademicYear->getKey()))
                ->whereDate('attendance_date', today())
                ->whereIn('workflow_status', ['submitted', 'approved']);
            $attendanceTotal = $legacyAttendance->count();
            $present = $legacyAttendance->whereIn('status', ['present', 'late'])->count();
        }
        $applications = $school->exists
            ? $school->admissionApplications()
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->when($selectedAcademicYear, fn ($query) => $query->where('academic_year_id', $selectedAcademicYear->getKey()))
            : null;
        $applicationTotal = $applications?->count() ?? 0;
        $underReview = $applications?->whereIn('status', ['submitted', 'under_review'])->count() ?? 0;
        $approved = $applications?->where('status', 'approved')->count() ?? 0;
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

        return view('school-admin.index', [
            'school' => $school,
            'greeting' => $greeting,
            'activeSidebarKey' => 'dashboard',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'academicYear' => $academicYear ?: 'No academic year configured',
            'branchName' => $branchId ? $school->branches()->whereKey($branchId)->value('name') : null,
            'selectedBranchId' => $branchId,
            'selectedAcademicYearId' => $selectedAcademicYear?->getKey(),
            'metrics' => [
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
        ]);
    }
}

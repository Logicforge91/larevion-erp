<?php

namespace App\Http\Controllers;

use App\Models\EmployeeAttendance;
use App\Models\LeaveApplication;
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
        $studentTotal = $school->exists ? $school->students()->count() : 0;
        $todayAttendance = $school->exists ? $school->attendanceRecords()->whereDate('attendance_date', today()) : null;
        $attendanceTotal = $todayAttendance?->count() ?? 0;
        $present = $todayAttendance?->whereIn('status', ['present', 'late'])->count() ?? 0;
        $applicationTotal = $school->exists ? $school->admissionApplications()->count() : 0;
        $underReview = $school->exists ? $school->admissionApplications()->whereIn('status', ['submitted', 'under_review'])->count() : 0;
        $approved = $school->exists ? $school->admissionApplications()->where('status', 'approved')->count() : 0;
        $academicYear = $school->exists ? $school->academicYears()->where('is_current', true)->value('name') : null;
        $branches = (int) ($school->branches_count ?? 0);
        $attendanceRate = $attendanceTotal > 0 ? round(($present / $attendanceTotal) * 100, 1) : 0;
        $staffTotal = $school->exists ? $school->users()->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'school_admin'])->count() : 0;
        $staffPresent = $school->exists
            ? EmployeeAttendance::query()->where('school_id', $school->getKey())->whereHas('session', fn ($query) => $query->whereDate('session_date', today()))->whereIn('status', ['present', 'late'])->distinct('employee_id')->count('employee_id')
            : 0;
        $leaveRequests = $school->exists ? LeaveApplication::query()->where('school_id', $school->getKey())->where('status', 'pending')->count() : 0;
        $upcomingSchedule = $school->exists
            ? TimetableEntry::query()->where('school_id', $school->getKey())->where('day_of_week', today()->dayOfWeekIso)->with(['period', 'subject', 'academicClass', 'section', 'teacher'])->get()->sortBy(fn (TimetableEntry $entry): int => (int) ($entry->period?->period_number ?? 0))->take(6)->map(fn (TimetableEntry $entry): array => [
                'time' => trim(($entry->period?->starts_at ?: '—').' – '.($entry->period?->ends_at ?: '—')),
                'title' => ($entry->subject?->name ?: 'Lesson').' · '.($entry->academicClass?->name ?: 'Class'),
                'description' => ($entry->section?->name ? 'Section '.$entry->section->name.' · ' : '').($entry->teacher?->name ?: 'Teacher not assigned'),
                'tone' => 'blue',
            ])->values()->all()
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
            'activeSidebarKey' => 'dashboard',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'academicYear' => $academicYear ?: 'No academic year configured',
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

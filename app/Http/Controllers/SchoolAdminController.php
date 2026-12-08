<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class SchoolAdminController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
        private readonly SchoolWorkspace $workspace,
    ) {
    }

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

        return view('school-admin.index', [
            'school' => $school,
            'activeSidebarKey' => 'dashboard',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'academicYear' => $academicYear ?: 'No academic year configured',
            'metrics' => [
                ['icon' => 'student', 'tone' => 'blue', 'value' => number_format($studentTotal), 'label' => 'Total students'],
                ['icon' => 'check', 'tone' => 'green', 'value' => $attendanceRate.'%', 'label' => 'Today’s attendance'],
                ['icon' => 'users', 'tone' => 'purple', 'value' => '—', 'label' => 'Staff members'],
                ['icon' => 'report', 'tone' => 'orange', 'value' => number_format($applicationTotal), 'label' => 'Applications'],
            ],
            'attendanceSummary' => [
                'present' => $present, 'total' => $attendanceTotal, 'rate' => $attendanceRate,
                'staffPresent' => '—', 'staffTotal' => '—', 'staffRate' => 0, 'leaveRequests' => 0,
            ],
            'admissionSummary' => [
                'total' => $applicationTotal, 'underReview' => $underReview, 'approved' => $approved,
                'awaitingDocuments' => $school->exists ? $school->admissionApplications()->where('status', 'under_review')->whereJsonLength('documents', '<', 1)->count() : 0,
            ],
            'dashboardContext' => ['academicYear' => $academicYear ?: 'No academic year configured', 'branches' => $branches],
            'upcomingSchedule' => [],
            'attentionItems' => [],
        ]);
    }
}

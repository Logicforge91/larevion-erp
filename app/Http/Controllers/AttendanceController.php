<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\School;
use App\Models\Student;
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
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
        $date = today();
        $records = $school->exists ? $school->attendanceRecords()->with('student:id,first_name,last_name,class_name,section,roll_number')->whereDate('attendance_date', $date)->get() : collect();
        $academicYears = $school->exists ? $school->academicYears()->orderByDesc('starts_on')->pluck('name')->all() : [];
        $academicYear = $academicYears[0] ?? 'No academic year configured';
        $branches = $school->exists ? $school->branches()->orderBy('name')->pluck('name')->all() : [];

        $monthlyDays = $this->monthlyDays($school);
        $monthlyRates = collect($monthlyDays)->map(fn (array $day): float => (float) rtrim($day['rate'], '%'));

        return view('attendance.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'attendance',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'attendanceDate' => $date->format('d F Y'),
            'attendanceDateInput' => $date->toDateString(),
            'academicYear' => $academicYear,
            'academicYearOptions' => $academicYears,
            'branchOptions' => $branches,
            'className' => $records->first()?->student?->class_name ?: 'No class selected',
            'section' => $records->first()?->student?->section ?: '—',
            'classOptions' => $school->exists ? $school->students()->whereNotNull('class_name')->distinct()->orderBy('class_name')->pluck('class_name')->all() : [],
            'sectionOptions' => $school->exists ? $school->students()->whereNotNull('section')->distinct()->orderBy('section')->pluck('section')->all() : [],
            'period' => $records->first()?->period ?: 'Full day',
            'workflow' => $this->workflow($records),
            'students' => $this->students($school, $records),
            'attendanceSummary' => [
                'present' => $records->whereIn('status', ['present', 'late'])->count(),
                'absent' => $records->where('status', 'absent')->count(),
                'leave' => $records->where('status', 'leave')->count(),
                'total' => $school->exists ? $school->students()->count() : 0,
                'rate' => $records->count() > 0 ? round(($records->whereIn('status', ['present', 'late'])->count() / $records->count()) * 100, 1) : 0,
            ],
            'dailyClasses' => $this->dailyClasses($records),
            'monthlyDays' => $monthlyDays,
            'monthlySummary' => ['average' => $monthlyRates->isNotEmpty() ? round($monthlyRates->avg(), 1) : 0, 'below' => $monthlyRates->filter(fn (float $rate): bool => $rate < 90)->count(), 'days' => count($monthlyDays), 'best' => 'No class comparison available'],
            'staffAttendance' => [],
            'correctionRequests' => [],
            'leaveApprovals' => [],
            'reportRows' => $this->reportRows($school),
            'notificationHistory' => [],
            'reportTrend' => $monthlyDays,
            'actionCounts' => ['corrections' => 0, 'notifications' => 0, 'leave' => 0],
        ]);
    }

    private function students(School $school, $records): array
    {
        if (! $school->exists) {
            return [];
        }

        $recordByStudent = $records->keyBy('student_id');

        return $school->students()->select(['id', 'first_name', 'last_name', 'roll_number', 'class_name', 'section'])->orderBy('roll_number')->get()->map(function (Student $student) use ($recordByStudent): array {
            $record = $recordByStudent->get($student->id);

            return [
                'id' => $student->id,
                'name' => $student->full_name,
                'initials' => $this->initials($student->full_name),
                'roll' => (string) ($student->roll_number ?? '—'),
                'class_name' => $student->class_name ?? '',
                'section' => $student->section ?? '',
                'status' => $record ? ucfirst($record->status) : 'Not marked',
                'tone' => $record ? $this->tone($record->status) : 'information',
                'remarks' => $record?->remarks ?: '',
            ];
        })->all();
    }

    private function dailyClasses($records): array
    {
        return $records->groupBy(fn (AttendanceRecord $record): string => trim(($record->student?->class_name ?? 'Unassigned').' · '.($record->student?->section ?? '—')))->map(function ($classRecords, string $class): array {
            $total = $classRecords->count();
            $present = $classRecords->whereIn('status', ['present', 'late'])->count();
            $absent = $classRecords->where('status', 'absent')->count();
            $leave = $classRecords->where('status', 'leave')->count();
            $rate = $total > 0 ? round(($present / $total) * 100) : 0;

            return ['class' => $class, 'teacher' => 'Not assigned', 'students' => (string) $total, 'present' => (string) $present, 'absent' => (string) $absent, 'leave' => (string) $leave, 'rate' => $rate.'%', 'tone' => $rate >= 90 ? 'active' : 'warning'];
        })->values()->all();
    }

    private function monthlyDays(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return $school->attendanceRecords()->whereBetween('attendance_date', [now()->startOfMonth(), now()->endOfMonth()])->get()->groupBy(fn (AttendanceRecord $record): string => $record->attendance_date->format('Y-m-d'))->map(function ($dayRecords): array {
            $date = $dayRecords->first()->attendance_date;
            $total = $dayRecords->count();
            $present = $dayRecords->whereIn('status', ['present', 'late'])->count();
            $rate = $total > 0 ? round(($present / $total) * 100) : 0;

            return ['day' => $date->format('d'), 'weekday' => $date->format('D'), 'rate' => $rate.'%', 'present' => (string) $present, 'status' => $rate >= 90 ? 'Good' : 'Needs attention', 'tone' => $rate >= 90 ? 'good' : 'watch'];
        })->values()->all();
    }

    private function reportRows(School $school): array
    {
        $total = $school->exists ? $school->attendanceRecords()->count() : 0;
        $present = $school->exists ? $school->attendanceRecords()->whereIn('status', ['present', 'late'])->count() : 0;
        $rate = $total > 0 ? round(($present / $total) * 100, 1) : 0;

        return [
            ['label' => 'Overall attendance', 'value' => $rate.'%', 'change' => '—', 'copy' => 'Based on recorded attendance', 'tone' => 'green'],
            ['label' => 'Recorded attendance', 'value' => (string) $total, 'change' => '—', 'copy' => 'All attendance records', 'tone' => 'blue'],
            ['label' => 'Absent records', 'value' => (string) ($school->exists ? $school->attendanceRecords()->where('status', 'absent')->count() : 0), 'change' => '—', 'copy' => 'Requires follow-up', 'tone' => 'orange'],
            ['label' => 'Leave records', 'value' => (string) ($school->exists ? $school->attendanceRecords()->where('status', 'leave')->count() : 0), 'change' => '—', 'copy' => 'Approved leave data', 'tone' => 'purple'],
        ];
    }

    private function workflow($records): array
    {
        $status = $records->first()?->workflow_status ?: 'draft';

        return ['status' => ucfirst($status), 'tone' => $status === 'approved' ? 'active' : 'pending', 'lastSaved' => $records->first()?->updated_at?->format('d M Y H:i') ?: 'Not saved', 'reviewer' => 'Assigned approver'];
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))->filter()->map(fn (string $part): string => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    }

    private function tone(string $status): string
    {
        return match ($status) {
            'present' => 'active', 'absent' => 'warning', 'leave' => 'information', default => 'pending',
        };
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\SchoolWorkspace;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(private readonly SchoolWorkspace $workspace)
    {
    }

    public function parent(): View { return $this->render('parent'); }

    public function parentScreen(string $screen): View
    {
        abort_unless(array_key_exists($screen, $this->parentScreensMeta()), 404);
        return $this->render('parent', $screen);
    }

    public static function parentScreens(): array
    {
        return ['child-profile', 'attendance', 'fees', 'examination', 'homework', 'transport', 'leave', 'communication', 'marketplace', 'profile'];
    }

    public function student(): View { return $this->render('student'); }

    public function studentScreen(string $screen): View
    {
        abort_unless(in_array($screen, self::studentScreens(), true), 404);
        return $this->render('student', $screen);
    }

    public function teacher(): View { return $this->render('teacher'); }

    public function teacherScreen(string $screen): View
    {
        abort_unless(in_array($screen, self::teacherScreens(), true), 404);
        return $this->render('teacher', $screen);
    }

    private function render(string $role, string $screen = 'dashboard'): View
    {
        $student = $this->selectedStudent();
        $portals = $this->portals($student);
        abort_unless(isset($portals[$role]), 404);

        return view('portal.index', [
            'role' => $role,
            'screen' => $screen,
            'portal' => $portals[$role],
            'parentScreen' => $screen === 'dashboard' ? null : $this->parentScreensMeta()[$screen] ?? null,
            'parentScreens' => $this->parentScreensMeta(),
            'parentData' => $this->parentData($student),
            'screenMeta' => $this->screenMeta($role, $screen),
            'screenData' => $this->screenData($role, $screen, $student),
        ]);
    }

    public static function studentScreens(): array
    {
        return ['timetable', 'homework', 'assignment-submission', 'courses', 'study-materials', 'online-examination', 'results', 'library', 'calendar', 'notifications', 'profile'];
    }

    public static function teacherScreens(): array
    {
        return ['my-classes', 'student-list', 'attendance', 'homework', 'lesson-planning', 'timetable', 'marks-entry', 'leave', 'communication', 'payslips', 'profile'];
    }

    private function selectedStudent(): ?Student
    {
        $school = $this->workspace->current();
        return Student::query()
            ->with(['school', 'branch', 'academicYear'])
            ->when($school->exists, fn ($query) => $query->where('school_id', $school->getKey()))
            ->orderBy('id')
            ->first();
    }

    private function screenMeta(string $role, string $screen): ?array
    {
        if ($screen === 'dashboard') return ['title' => ucfirst($role).' Portal', 'description' => ''];
        return match ($role) {
            'student' => $this->studentScreenMeta()[$screen] ?? null,
            'teacher' => $this->teacherScreenMeta()[$screen] ?? null,
            default => $this->parentScreensMeta()[$screen] ?? null,
        };
    }

    private function studentScreenMeta(): array
    {
        return [
            'timetable' => ['title' => 'Timetable', 'description' => 'View daily and weekly class schedules.', 'icon' => 'calendar'],
            'homework' => ['title' => 'Homework', 'description' => 'Track pending, submitted and evaluated assignments.', 'icon' => 'book'],
            'assignment-submission' => ['title' => 'Assignment submission', 'description' => 'Upload your work and confirm submission.', 'icon' => 'upload'],
            'courses' => ['title' => 'Courses', 'description' => 'Continue lessons and follow your learning progress.', 'icon' => 'graduation'],
            'study-materials' => ['title' => 'Study materials', 'description' => 'Access documents and educational videos shared by teachers.', 'icon' => 'report'],
            'online-examination' => ['title' => 'Online examination', 'description' => 'Read instructions, answer questions and submit securely.', 'icon' => 'clock'],
            'results' => ['title' => 'Results', 'description' => 'Review marks, grades and teacher feedback.', 'icon' => 'chart'],
            'library' => ['title' => 'Library', 'description' => 'Search the catalogue and manage issued books.', 'icon' => 'book'],
            'calendar' => ['title' => 'Calendar', 'description' => 'Keep track of academic events and holidays.', 'icon' => 'calendar'],
            'notifications' => ['title' => 'Notifications', 'description' => 'Read school announcements and learning updates.', 'icon' => 'bell'],
            'profile' => ['title' => 'Profile', 'description' => 'View authorized personal and academic details.', 'icon' => 'student'],
        ];
    }

    private function teacherScreenMeta(): array
    {
        return [
            'my-classes' => ['title' => 'My classes', 'description' => 'Review assigned classes and subjects.', 'icon' => 'school'],
            'student-list' => ['title' => 'Student list', 'description' => 'Access authorized student information for your classes.', 'icon' => 'student'],
            'attendance' => ['title' => 'Attendance', 'description' => 'Select a class and mark attendance in bulk.', 'icon' => 'check'],
            'homework' => ['title' => 'Homework', 'description' => 'Create, review and evaluate student assignments.', 'icon' => 'book'],
            'lesson-planning' => ['title' => 'Lesson planning', 'description' => 'Plan lessons and monitor syllabus progress.', 'icon' => 'calendar'],
            'timetable' => ['title' => 'Timetable', 'description' => 'View your daily and weekly teaching schedule.', 'icon' => 'calendar'],
            'marks-entry' => ['title' => 'Marks entry', 'description' => 'Enter marks with validation and submission status.', 'icon' => 'report'],
            'leave' => ['title' => 'Leave', 'description' => 'Apply for leave and track approval status.', 'icon' => 'calendar'],
            'communication' => ['title' => 'Communication', 'description' => 'Use school-approved messaging for families and staff.', 'icon' => 'bell'],
            'payslips' => ['title' => 'Payslips', 'description' => 'View and download monthly salary documents.', 'icon' => 'calculator'],
            'profile' => ['title' => 'Profile', 'description' => 'View employee information and account settings.', 'icon' => 'student'],
        ];
    }

    private function parentScreensMeta(): array
    {
        return [
            'child-profile' => ['title' => 'Child profile', 'description' => 'Academic and school information for the selected child.', 'icon' => 'student'],
            'attendance' => ['title' => 'Attendance', 'description' => 'Review the monthly calendar and absence history.', 'icon' => 'chart'],
            'fees' => ['title' => 'Fees', 'description' => 'View pending invoices, payments and receipts.', 'icon' => 'calculator'],
            'examination' => ['title' => 'Examination', 'description' => 'Keep up with schedules, marks and report cards.', 'icon' => 'graduation'],
            'homework' => ['title' => 'Homework', 'description' => 'Track assignments and submission status.', 'icon' => 'book'],
            'transport' => ['title' => 'Transport', 'description' => 'View authorized bus tracking and route information.', 'icon' => 'branch'],
            'leave' => ['title' => 'Leave', 'description' => 'Submit leave applications and follow approvals.', 'icon' => 'calendar'],
            'communication' => ['title' => 'Communication', 'description' => 'Messages, notices and teacher meetings in one place.', 'icon' => 'bell'],
            'marketplace' => ['title' => 'Marketplace', 'description' => 'Shop school essentials, review orders and manage checkout.', 'icon' => 'store'],
            'profile' => ['title' => 'Profile', 'description' => 'Manage contact information and notification preferences.', 'icon' => 'settings'],
        ];
    }

    private function parentData(?Student $student): array
    {
        $attendance = $student?->attendanceRecords()->whereBetween('attendance_date', [now()->startOfMonth(), now()->endOfMonth()])->get() ?? collect();
        $invoices = $student?->feeInvoices()->with('transactions')->latest('due_date')->get() ?? collect();
        $school = $student?->school ?: $this->workspace->current();
        $present = $attendance->where('status', 'present')->count();
        $absent = $attendance->where('status', 'absent')->count();
        $leave = $attendance->where('status', 'leave')->count();
        $totalAttendance = $present + $absent + $leave;
        $currency = $school->currency ?: '₹';

        return [
            'student' => $this->studentRecord($student, $school),
            'attendance' => [
                'month' => now()->format('F Y'), 'present' => (string) $present, 'absent' => (string) $absent, 'leave' => (string) $leave,
                'percentage' => $totalAttendance ? round(($present / $totalAttendance) * 100).'%' : '—',
                'statusMap' => $attendance->mapWithKeys(fn ($record) => [$record->attendance_date->day => $record->status])->all(),
                'history' => $attendance->whereIn('status', ['absent', 'leave'])->map(fn ($record) => [
                    'date' => $record->attendance_date?->format('d M Y') ?? '', 'period' => $record->period,
                    'reason' => $record->remarks ?: 'No remarks recorded', 'status' => ucfirst($record->status), 'tone' => $record->status === 'absent' ? 'danger' : 'warning',
                ])->values()->all(),
            ],
            'fees' => [
                'summary' => [
                    ['value' => $currency.number_format((float) $invoices->sum(fn ($invoice) => max(0, (float) $invoice->total - (float) $invoice->amount_paid)), 2), 'label' => 'Pending fees', 'hint' => 'Current balance', 'tone' => 'orange', 'icon' => 'calculator'],
                    ['value' => $currency.number_format((float) $invoices->sum('amount_paid'), 2), 'label' => 'Paid this year', 'hint' => 'Recorded payments', 'tone' => 'green', 'icon' => 'check'],
                    ['value' => (string) $invoices->where('status', 'overdue')->count(), 'label' => 'Overdue invoices', 'hint' => 'Needs review', 'tone' => 'purple', 'icon' => 'chart'],
                ],
                'invoices' => $invoices->map(fn ($invoice) => [
                    'number' => $invoice->invoice_number, 'title' => collect($invoice->items ?: [])->pluck('name')->filter()->join(', ') ?: 'Fee invoice',
                    'date' => optional($invoice->due_date)->format('d M Y') ?: '—', 'amount' => $currency.number_format((float) $invoice->total, 2),
                    'balance' => $currency.number_format(max(0, (float) $invoice->total - (float) $invoice->amount_paid), 2), 'status' => ucfirst($invoice->status), 'tone' => $invoice->status === 'paid' ? 'approved' : 'warning',
                ])->values()->all(),
                'receipts' => $invoices->flatMap(fn ($invoice) => $invoice->transactions->map(fn ($transaction) => [
                    'number' => $transaction->reference ?: 'Payment '.$transaction->id, 'date' => optional($transaction->paid_at ?: $transaction->created_at)->format('d M Y'), 'description' => $invoice->invoice_number, 'amount' => $currency.number_format((float) $transaction->amount, 2),
                ]))->values()->all(),
            ],
            'examination' => ['nextExam' => ['name' => '—', 'date' => '—', 'days' => '—'], 'schedule' => [], 'marks' => [], 'reportCards' => []],
            'homework' => ['summary' => $this->zeroSummary('homework', 'book'), 'assignments' => []],
            'transport' => ['route' => '—', 'vehicle' => '—', 'driver' => '—', 'attendant' => '—', 'pickup' => '—', 'dropoff' => '—', 'status' => 'No route assigned', 'lastUpdated' => '—', 'stops' => []],
            'leave' => ['balance' => '—', 'requests' => []],
            'communication' => ['notices' => [], 'messages' => [], 'meeting' => ['date' => '—', 'time' => '—', 'teacher' => '—', 'status' => '—']],
            'marketplace' => ['products' => [], 'cartCount' => '0 items', 'cartTotal' => $currency.'0.00', 'order' => '—'],
            'profile' => ['contact' => $this->profileContact(), 'preferences' => []],
        ];
    }

    private function screenData(string $role, string $screen, ?Student $student): array
    {
        if ($screen === 'dashboard') return [];
        if ($role === 'parent') return $this->parentData($student)[$screen] ?? [];
        return $role === 'student' ? $this->studentData($student)[$screen] ?? [] : $this->teacherData()[$screen] ?? [];
    }

    private function studentData(?Student $student): array
    {
        return [
            'timetable' => ['days' => [], 'slots' => []], 'homework' => ['tabs' => ['Pending', 'Submitted', 'Evaluated'], 'assignments' => []],
            'assignment-submission' => ['assignment' => ['subject' => '—', 'title' => 'No assignment selected', 'due' => '—', 'instructions' => 'Select an assignment from the homework list to submit work.'], 'files' => []],
            'courses' => ['courses' => []], 'study-materials' => ['filters' => ['All', 'Documents', 'Videos'], 'materials' => []],
            'online-examination' => ['exam' => ['name' => 'No active examination', 'questions' => 0, 'duration' => '—', 'attempts' => 0], 'questions' => []],
            'results' => ['summary' => [], 'subjects' => [], 'reports' => []], 'library' => ['summary' => [], 'books' => []],
            'calendar' => ['month' => now()->format('F Y'), 'events' => []], 'notifications' => ['filters' => ['All', 'Unread', 'School', 'Learning'], 'notifications' => []],
            'profile' => ['details' => $this->studentProfileDetails($student), 'access' => 'Your profile is read-only. Contact the school office to request a correction.'],
        ];
    }

    private function teacherData(): array
    {
        return [
            'my-classes' => ['classes' => []], 'student-list' => ['students' => []], 'attendance' => ['selectedClass' => '', 'date' => now()->format('d F Y'), 'summary' => $this->attendanceSummary(), 'students' => []],
            'homework' => ['assignments' => []], 'lesson-planning' => ['plans' => [], 'syllabus' => []], 'timetable' => ['days' => [], 'slots' => []],
            'marks-entry' => ['assessment' => '', 'class' => '', 'subjects' => [], 'students' => [], 'max' => 0], 'leave' => ['balance' => '—', 'requests' => []],
            'communication' => ['messages' => [], 'notices' => []], 'payslips' => ['payslips' => []], 'profile' => ['details' => $this->teacherProfileDetails(), 'access' => 'Your employee record is managed by HR.'],
        ];
    }

    private function portals(?Student $student): array
    {
        $user = auth()->user();
        $school = $student?->school ?: $this->workspace->current();
        $name = $user?->name ?: '—';
        $initials = $this->initials($name);
        $record = $this->studentRecord($student, $school);
        $studentName = $record['name'];
        $studentInitials = $this->initials($studentName);
        $schoolName = $school->name ?: 'School workspace';

        return [
            'parent' => $this->portalConfig('Parent Portal', 'Family space', $name, $initials, 'purple', 'Stay connected with the selected child.', ['name' => $studentName, 'class' => $record['class'].' · Section '.$record['section'], 'initials' => $studentInitials], $this->parentStats($student), $this->parentNav(), $schoolName),
            'student' => $this->portalConfig('Student Portal', 'Learner space', $studentName, $studentInitials, 'blue', 'Your classes, learning and school updates in one place.', ['name' => $studentName, 'class' => $record['class'].' · Section '.$record['section'], 'initials' => $studentInitials], $this->studentStats($student), $this->studentNav(), $schoolName),
            'teacher' => $this->portalConfig('Teacher Portal', 'Teaching space', $name, $initials, 'green', 'Plan lessons, support learners and stay on top of today.', ['name' => $name, 'class' => '—', 'initials' => $initials], $this->teacherStats(), $this->teacherNav(), $schoolName),
        ];
    }

    private function portalConfig(string $label, string $eyebrow, string $name, string $initials, string $accent, string $copy, array $child, array $stats, array $nav, string $school): array
    {
        return ['portalLabel' => $label, 'portalDescription' => $copy, 'eyebrow' => $eyebrow, 'name' => $name, 'greeting' => 'Welcome', 'welcomeCopy' => $copy, 'initials' => $initials, 'accent' => $accent, 'child' => $child, 'stats' => $stats, 'classes' => [], 'learning' => [], 'activity' => [], 'nav' => $nav['nav'], 'screenNav' => $nav['screenNav'], 'school' => $school];
    }

    private function parentStats(?Student $student): array
    {
        $data = $this->parentData($student);
        return [['value' => $data['attendance']['percentage'], 'label' => 'Attendance', 'hint' => 'Current month', 'icon' => 'chart', 'tone' => 'purple'], ['value' => $data['fees']['summary'][0]['value'], 'label' => 'Fees due', 'hint' => 'Current balance', 'icon' => 'calculator', 'tone' => 'orange'], ['value' => '0', 'label' => 'Homework', 'hint' => 'No assignments recorded', 'icon' => 'book', 'tone' => 'blue'], ['value' => '—', 'label' => 'Latest grade', 'hint' => 'No results recorded', 'icon' => 'graduation', 'tone' => 'green']];
    }

    private function studentStats(?Student $student): array
    {
        $data = $this->parentData($student);
        return [['value' => $data['attendance']['percentage'], 'label' => 'Attendance', 'hint' => 'Current month', 'icon' => 'chart', 'tone' => 'purple'], ['value' => '0', 'label' => 'Homework', 'hint' => 'No assignments recorded', 'icon' => 'book', 'tone' => 'blue'], ['value' => '—', 'label' => 'Latest grade', 'hint' => 'No results recorded', 'icon' => 'graduation', 'tone' => 'green']];
    }

    private function teacherStats(): array
    {
        return [['value' => '0', 'label' => 'Classes today', 'hint' => 'No timetable records', 'icon' => 'calendar', 'tone' => 'purple'], ['value' => '0', 'label' => 'Students', 'hint' => 'No assigned students', 'icon' => 'users', 'tone' => 'blue'], ['value' => '0', 'label' => 'Pending tasks', 'hint' => 'No pending tasks', 'icon' => 'report', 'tone' => 'orange'], ['value' => '0', 'label' => 'New messages', 'hint' => 'No unread messages', 'icon' => 'bell', 'tone' => 'green']];
    }

    private function parentNav(): array
    {
        $screenNav = [['label' => 'Dashboard', 'icon' => 'school', 'screen' => 'dashboard']];
        foreach (self::parentScreens() as $screen) $screenNav[] = ['label' => Str::headline($screen), 'icon' => $this->parentScreensMeta()[$screen]['icon'], 'screen' => $screen];
        return ['nav' => [['label' => 'Home', 'icon' => 'school', 'screen' => 'dashboard'], ['label' => 'Activity', 'icon' => 'chart', 'screen' => 'attendance'], ['label' => 'Inbox', 'icon' => 'bell', 'screen' => 'communication'], ['label' => 'Profile', 'icon' => 'student', 'screen' => 'profile']], 'screenNav' => $screenNav];
    }

    private function studentNav(): array
    {
        $screenNav = [['label' => 'Dashboard', 'icon' => 'school', 'screen' => 'dashboard']];
        foreach (self::studentScreens() as $screen) $screenNav[] = ['label' => Str::headline($screen), 'icon' => $this->studentScreenMeta()[$screen]['icon'], 'screen' => $screen];
        return ['nav' => [['label' => 'Home', 'icon' => 'school', 'screen' => 'dashboard'], ['label' => 'Classes', 'icon' => 'calendar', 'screen' => 'timetable'], ['label' => 'Inbox', 'icon' => 'bell', 'screen' => 'notifications'], ['label' => 'Profile', 'icon' => 'student', 'screen' => 'profile']], 'screenNav' => $screenNav];
    }

    private function teacherNav(): array
    {
        $screenNav = [['label' => 'Dashboard', 'icon' => 'school', 'screen' => 'dashboard']];
        foreach (self::teacherScreens() as $screen) $screenNav[] = ['label' => Str::headline($screen), 'icon' => $this->teacherScreenMeta()[$screen]['icon'], 'screen' => $screen];
        return ['nav' => [['label' => 'Home', 'icon' => 'school', 'screen' => 'dashboard'], ['label' => 'Classes', 'icon' => 'calendar', 'screen' => 'timetable'], ['label' => 'Inbox', 'icon' => 'bell', 'screen' => 'communication'], ['label' => 'Profile', 'icon' => 'student', 'screen' => 'profile']], 'screenNav' => $screenNav];
    }

    private function studentRecord(?Student $student, $school): array
    {
        return ['name' => $student?->full_name ?: '—', 'admission' => $student?->admission_number ?: '—', 'class' => $student?->class_name ?: '—', 'section' => $student?->section ?: '—', 'roll' => $student?->roll_number ?: '—', 'academicYear' => $student?->academicYear?->name ?: '—', 'status' => $student?->status ? ucfirst($student->status) : '—', 'dateOfBirth' => optional($student?->date_of_birth)->format('d F Y') ?: '—', 'gender' => $student?->gender ?: '—', 'bloodGroup' => $student?->blood_group ?: '—', 'admissionDate' => optional($student?->admission_date)->format('d F Y') ?: '—', 'school' => $school?->name ?: '—', 'branch' => $student?->branch?->name ?: '—', 'classTeacher' => '—', 'guardian' => $student?->guardian_name ?: '—'];
    }

    private function studentProfileDetails(?Student $student): array
    {
        $record = $this->studentRecord($student, $student?->school ?: $this->workspace->current());
        return [['label' => 'Full name', 'value' => $record['name']], ['label' => 'Admission number', 'value' => $record['admission']], ['label' => 'Class and section', 'value' => $record['class'].' · Section '.$record['section']], ['label' => 'Roll number', 'value' => $record['roll']], ['label' => 'Academic year', 'value' => $record['academicYear']], ['label' => 'Account status', 'value' => $record['status']]];
    }

    private function profileContact(): array
    {
        $user = auth()->user();
        return [['label' => 'Full name', 'value' => $user?->name ?: '—'], ['label' => 'Email address', 'value' => $user?->email ?: '—']];
    }

    private function teacherProfileDetails(): array
    {
        $user = auth()->user();
        return [['label' => 'Full name', 'value' => $user?->name ?: '—'], ['label' => 'Work email', 'value' => $user?->email ?: '—'], ['label' => 'Role', 'value' => $user?->role ? ucfirst($user->role) : '—']];
    }

    private function zeroSummary(string $label, string $icon): array
    {
        return [['value' => '0', 'label' => 'To submit', 'hint' => 'No '.$label.' records', 'tone' => 'orange', 'icon' => $icon], ['value' => '0', 'label' => 'Completed', 'hint' => 'No records', 'tone' => 'green', 'icon' => 'check'], ['value' => '—', 'label' => 'On-time rate', 'hint' => 'No records', 'tone' => 'purple', 'icon' => 'chart']];
    }

    private function attendanceSummary(): array
    {
        return [['value' => '0', 'label' => 'Present', 'tone' => 'green'], ['value' => '0', 'label' => 'Absent', 'tone' => 'danger'], ['value' => '0', 'label' => 'Leave', 'tone' => 'orange']];
    }

    private function initials(string $name): string
    {
        return Str::of($name)->trim()->explode(' ')->filter()->take(2)->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('') ?: '—';
    }
}

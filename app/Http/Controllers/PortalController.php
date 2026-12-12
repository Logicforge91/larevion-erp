<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\AcademicHoliday;
use App\Models\AcademicSection;
use App\Models\AdmissionApplication;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Exam;
use App\Models\LeaveApplication;
use App\Models\Lesson;
use App\Models\LessonPlan;
use App\Models\ParentMeeting;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentResult;
use App\Models\SubjectAllocation;
use App\Models\Timetable;
use App\Models\User;
use App\Models\WorkspaceRecord;
use App\Services\AdmissionManagementService;
use App\Services\GuardianService;
use App\Services\RoleDashboardService;
use App\Services\SchoolAdmin\AuditService;
use App\Support\AdmissionFormConfiguration;
use App\Support\SchoolWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PortalController extends Controller
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
        private readonly AdmissionFormConfiguration $admissionFormConfiguration,
        private readonly GuardianService $guardians,
        private readonly RoleDashboardService $roleDashboards,
    ) {}

    public function parent(): View
    {
        return $this->render('parent');
    }

    public function parentScreen(string $screen): View
    {
        abort_unless(array_key_exists($screen, $this->parentScreensMeta()), 404);

        return $this->render('parent', $screen);
    }

    public function storeParentApplication(Request $request, AdmissionManagementService $admissions, AuditService $audit): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->role === 'parent', 403);

        $linkedStudents = $this->linkedStudents('parent');
        $selectedStudent = $this->selectedStudent($linkedStudents);
        $school = $selectedStudent?->school ?: $this->workspace->current();
        abort_unless($school->exists, 422, 'Select an active school before submitting an application.');

        $request->merge([
            'class_name' => $request->input('class'),
            'form_data' => $this->applicationFormData($request, $school),
        ]);
        $rules = $this->admissionFormConfiguration->applicationRules($school);
        $rules['class_name'][] = Rule::exists('academic_classes', 'name')
            ->where('school_id', $school->getKey())
            ->where('is_active', true);
        foreach ($this->applicationDocumentFields($school) as $field) {
            $rules[$field['name']] = [
                $field['required'] ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ];
        }

        $data = $request->validate($rules);
        $data['branch_id'] = $school->branches()->where('is_active', true)->value('id');
        $data['academic_year_id'] = $school->academicYears()->where('is_current', true)->value('id');
        $data['guardian_user_id'] = $actor->getKey();
        $data['metadata'] = [
            'submitted_from' => 'parent_portal',
            'linked_student_id' => $selectedStudent?->getKey(),
        ];
        $data['guardians'] = [[
            'name' => $data['guardian_name'] ?? $actor->name,
            'relationship' => data_get($data, 'form_data.relationship', 'Parent'),
            'phone' => $data['guardian_phone'] ?? $selectedStudent?->guardian_phone,
            'email' => $data['guardian_email'] ?? $actor->email,
            'address' => data_get($data, 'form_data.address'),
            'is_primary' => true,
        ]];
        $data['documents'] = collect($this->applicationDocumentFields($school))
            ->map(fn (array $field): ?array => $request->file($field['name']) instanceof UploadedFile
                ? ['type' => $field['name'], 'file' => $request->file($field['name'])]
                : null)
            ->filter()
            ->values()
            ->all();
        unset($data['admission_date']);

        $application = $admissions->createApplication($school, $data, $actor);
        $application = $admissions->submit($school, $application->getKey(), $actor);
        $audit->record($school, 'admission_application.parent_submitted', AdmissionApplication::class, $application->getKey(), [
            'application_number' => $application->application_number,
        ]);

        return redirect()
            ->route('parent.screen', ['screen' => 'applications'])
            ->with('status', 'Application submitted for school review.');
    }

    public static function parentScreens(): array
    {
        return ['child-profile', 'applications', 'attendance', 'fees', 'examination', 'homework', 'transport', 'leave', 'communication', 'marketplace', 'profile'];
    }

    public function student(): View
    {
        return $this->render('student');
    }

    public function studentScreen(string $screen): View
    {
        abort_unless(in_array($screen, self::studentScreens(), true), 404);

        return $this->render('student', $screen);
    }

    public function downloadLessonMedia(int $lesson): StreamedResponse
    {
        $user = request()->user();
        abort_unless($user && $user->role === 'student', 403);
        $student = Student::query()->where('user_id', $user->getAuthIdentifier())->firstOrFail();
        $record = Lesson::query()
            ->where('school_id', $student->school_id)
            ->where('status', 'published')
            ->whereHas('course', fn (Builder $query) => $query->where('status', 'published')
                ->whereHas('enrollments', fn (Builder $enrollmentQuery) => $enrollmentQuery
                    ->where('student_id', $student->id)
                    ->whereIn('status', ['active', 'completed'])))
            ->findOrFail($lesson);

        abort_unless($record->media_path && Storage::disk('local')->exists($record->media_path), 404);

        return Storage::disk('local')->download($record->media_path, basename($record->media_path));
    }

    public function teacher(): View
    {
        return $this->render('teacher');
    }

    public function principal(): View
    {
        return $this->render('principal');
    }

    public function accountant(): View
    {
        return $this->render('accountant');
    }

    public function hr(): View
    {
        return $this->render('hr');
    }

    public function teacherScreen(string $screen): View
    {
        abort_unless(in_array($screen, self::teacherScreens(), true), 404);

        return $this->render('teacher', $screen);
    }

    private function render(string $role, string $screen = 'dashboard'): View
    {
        $requiresStudent = in_array($role, ['parent', 'student'], true);
        $linkedStudents = $requiresStudent ? $this->linkedStudents($role) : collect();
        $student = $requiresStudent ? $this->selectedStudent($linkedStudents) : null;
        $parentData = $requiresStudent ? $this->parentData($student, $linkedStudents) : [];
        $studentData = $role === 'student' ? $this->studentData($student) : [];
        $portalData = $role === 'student' ? array_replace($parentData, $studentData) : $parentData;
        $portal = $this->portal($role, $student, $portalData);
        abort_unless($portal !== [], 404);

        $dashboard = $screen === 'dashboard'
            ? $this->roleDashboards->portalDashboard($role, $student?->school ?: $this->workspace->current(), auth()->user(), $student, $portal, $portalData)
            : [];

        return view('portal.index', [
            'role' => $role,
            'screen' => $screen,
            'currentUserName' => auth()->user()?->name ?? '',
            'dashboard' => $dashboard,
            'portal' => $portal,
            'parentScreen' => $screen === 'dashboard' ? null : $this->parentScreensMeta()[$screen] ?? null,
            'parentScreens' => $this->parentScreensMeta(),
            'parentData' => $parentData,
            'linkedStudents' => $linkedStudents,
            'selectedStudentId' => $student?->id,
            'screenMeta' => $this->screenMeta($role, $screen),
            'screenData' => $this->screenData($role, $screen, $student, $portalData),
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

    private function linkedStudents(string $role): Collection
    {
        $user = request()->user();
        abort_unless($user && $user->role === $role, 403);

        if ($role === 'student') {
            return Student::query()
                ->with(['school', 'branch', 'academicYear'])
                ->where('user_id', $user->getAuthIdentifier())
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->orderBy('id')
                ->get();
        }

        $school = $this->workspace->current();

        return $this->guardians->accessibleStudents($school, $user)
            ->with(['school', 'branch', 'academicYear'])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->orderBy('id')
            ->get();
    }

    private function selectedStudent(Collection $linkedStudents): ?Student
    {
        if (request()->filled('student_id')) {
            $selectedStudent = $linkedStudents->firstWhere('id', request()->integer('student_id'));
            abort_unless($selectedStudent, 404);

            return $selectedStudent;
        }

        return $linkedStudents->first();
    }

    private function screenMeta(string $role, string $screen): ?array
    {
        if ($screen === 'dashboard') {
            return ['title' => ucfirst($role).' Portal', 'description' => ''];
        }

        $portal = match ($role) {
            'student' => $this->studentScreenMeta()[$screen] ?? null,
            'teacher' => $this->teacherScreenMeta()[$screen] ?? null,
            default => $this->parentScreensMeta()[$screen] ?? null,
        };

        return $portal;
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
            'applications' => ['title' => 'Applications', 'description' => 'Submit a class application and follow every review update.', 'icon' => 'report'],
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

    private function parentData(?Student $student, ?Collection $linkedStudents = null): array
    {
        $linkedStudents ??= collect();
        $attendance = $student
            ? StudentAttendance::query()
                ->where('student_id', $student->getKey())
                ->whereHas('session', fn ($query) => $query
                    ->whereBetween('session_date', [now()->startOfMonth(), now()->endOfMonth()])
                    ->where('session_type', 'student')
                    ->whereIn('workflow_status', ['submitted', 'approved']))
                ->with('session:id,session_date,period')
                ->get()
                ->map(fn (StudentAttendance $record): object => (object) [
                    'attendance_date' => $record->session?->session_date,
                    'period' => $record->session?->period ?: 'full-day',
                    'status' => match (strtoupper((string) $record->status)) {
                        'PRESENT', 'LATE' => 'present',
                        'ABSENT' => 'absent',
                        'ON_LEAVE' => 'leave',
                        default => 'not-marked',
                    },
                    'remarks' => $record->remarks,
                ])
            : collect();
        if ($student && $attendance->isEmpty()) {
            $attendance = $student->attendanceRecords()->whereBetween('attendance_date', [now()->startOfMonth(), now()->endOfMonth()])->get();
        }
        $invoices = $student?->feeInvoices()->with('transactions')->latest('due_date')->get() ?? collect();
        $school = $student?->school ?: $this->workspace->current();
        $present = $attendance->where('status', 'present')->count();
        $absent = $attendance->where('status', 'absent')->count();
        $leave = $attendance->where('status', 'leave')->count();
        $totalAttendance = $present + $absent + $leave;
        $currency = $school->currency ?: '₹';

        return [
            'student' => $this->studentRecord($student, $school),
            'applications' => auth()->user()?->role === 'parent' ? $this->parentApplicationsData($school, $linkedStudents, $student) : [],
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
            'examination' => $this->examinationData($student),
            'homework' => $this->homeworkData($student),
            'transport' => ['route' => '—', 'vehicle' => '—', 'driver' => '—', 'attendant' => '—', 'pickup' => '—', 'dropoff' => '—', 'status' => 'No route assigned', 'lastUpdated' => '—', 'stops' => []],
            'leave' => auth()->user()?->role === 'parent' ? $this->parentLeaveData($student) : ['balance' => '—', 'requests' => []],
            'communication' => auth()->user()?->role === 'parent' ? $this->parentCommunicationData($student) : ['notices' => [], 'messages' => [], 'meeting' => ['date' => '—', 'time' => '—', 'teacher' => '—', 'status' => '—']],
            'marketplace' => ['products' => [], 'cartCount' => '0 items', 'cartTotal' => $currency.'0.00', 'order' => '—'],
            'profile' => ['contact' => $this->profileContact(), 'preferences' => []],
        ];
    }

    private function parentLeaveData(?Student $student): array
    {
        if (! $student) {
            return ['balance' => '—', 'requests' => []];
        }

        $requests = LeaveApplication::query()
            ->where('school_id', $student->school_id)
            ->where('student_id', $student->getKey())
            ->latest('starts_on')
            ->latest('id')
            ->limit(25)
            ->get();

        return [
            'balance' => '—',
            'requests' => $requests->map(fn (LeaveApplication $request): array => [
                'type' => Str::headline($request->leave_type),
                'dates' => $request->starts_on->format('d M Y').' – '.$request->ends_on->format('d M Y'),
                'reason' => $request->reason,
                'status' => ucfirst($request->status),
                'tone' => match ($request->status) {
                    'approved' => 'approved',
                    'rejected' => 'danger',
                    default => 'warning',
                },
            ])->all(),
        ];
    }

    private function parentCommunicationData(?Student $student): array
    {
        $notices = $student
            ? WorkspaceRecord::query()
                ->where('school_id', $student->school_id)
                ->where('module', 'communication')
                ->where('screen', 'announcements')
                ->whereIn('status', ['active', 'approved'])
                ->where(fn (Builder $query) => $query
                    ->whereNull('effective_date')
                    ->orWhereDate('effective_date', '<=', today()))
                ->latest('effective_date')
                ->latest('id')
                ->limit(10)
                ->get()
            : collect();
        $meeting = $student && auth()->id()
            ? ParentMeeting::query()
                ->where('school_id', $student->school_id)
                ->where('student_id', $student->getKey())
                ->where('parent_id', auth()->id())
                ->with('teacher:id,name')
                ->whereIn('status', ['requested', 'confirmed'])
                ->orderBy('scheduled_at')
                ->first()
            : null;

        return [
            'notices' => $notices->map(fn (WorkspaceRecord $notice): array => [
                'date' => $notice->effective_date?->format('d M Y') ?: $notice->created_at?->format('d M Y'),
                'title' => $notice->name,
                'copy' => $notice->notes ?: $notice->detail ?: 'School announcement',
                'tone' => 'blue',
            ])->all(),
            'messages' => [],
            'meeting' => [
                'date' => $meeting?->scheduled_at?->format('d M Y') ?? '—',
                'time' => $meeting?->scheduled_at?->format('h:i A') ?? '—',
                'teacher' => $meeting?->teacher?->name ?? 'No meeting scheduled',
                'status' => $meeting ? ucfirst($meeting->status) : '—',
            ],
        ];
    }

    private function parentApplicationsData(School $school, Collection $linkedStudents, ?Student $selectedStudent): array
    {
        $applications = collect();
        $userId = auth()->id();
        $studentIds = $linkedStudents->pluck('id')->filter()->values();

        if ($school->exists && $userId) {
            $applications = $school->admissionApplications()
                ->with(['statusHistory.actor'])
                ->where(function (Builder $query) use ($userId, $studentIds): void {
                    $query->where('guardian_user_id', $userId);
                    if ($studentIds->isNotEmpty()) {
                        $query->orWhereIn('student_id', $studentIds->all());
                    }
                })
                ->latest()
                ->get()
                ->map(fn (AdmissionApplication $application): array => [
                    'number' => $application->application_number,
                    'name' => trim($application->first_name.' '.($application->last_name ?? '')),
                    'class' => $application->class_name ?: '—',
                    'section' => data_get($application->form_data, 'section', data_get($application->metadata, 'section', '—')),
                    'submittedAt' => $application->submitted_at?->format('d M Y H:i') ?: 'Draft',
                    'status' => $this->applicationStatusLabel($application->status),
                    'tone' => $this->applicationStatusTone($application->status),
                    'timeline' => $this->applicationTimeline($application),
                ])
                ->values();
        }

        return [
            'school' => $school->name ?: 'School workspace',
            'academicYear' => $school->exists ? ($school->academicYears()->where('is_current', true)->value('name') ?: 'No academic year configured') : 'No academic year configured',
            'selectedStudentId' => $selectedStudent?->getKey(),
            'selectedStudent' => $this->studentRecord($selectedStudent, $school),
            'defaults' => [
                'first_name' => $selectedStudent?->first_name,
                'last_name' => $selectedStudent?->last_name,
                'date_of_birth' => $selectedStudent?->date_of_birth?->format('Y-m-d'),
                'gender' => $selectedStudent?->gender,
                'admission_date' => now()->toDateString(),
                'guardian_name' => $selectedStudent?->guardian_name ?: auth()->user()?->name,
                'guardian_phone' => $selectedStudent?->guardian_phone,
                'guardian_email' => $selectedStudent?->guardian_email ?: auth()->user()?->email,
                'relationship' => 'Parent',
            ],
            'formSections' => $this->applicationFormSections($school),
            'applications' => $applications->all(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function applicationFormSections(School $school): array
    {
        $classOptions = $school->exists
            ? $school->academicClasses()->where('is_active', true)->orderBy('name')->pluck('name')->all()
            : [];
        $sectionOptions = $school->exists
            ? $school->academicClasses()->where('is_active', true)->with('sections:id,academic_class_id,name')->get()->flatMap(fn (AcademicClass $class) => $class->sections->pluck('name'))->filter()->unique()->sort()->values()->all()
            : [];

        return collect($this->admissionFormConfiguration->sections($school))->map(function (array $section) use ($classOptions, $sectionOptions): array {
            $section['fields'] = collect($section['fields'])->map(function (array $field) use ($classOptions, $sectionOptions): array {
                if ($field['name'] === 'class') {
                    $field['options'] = $classOptions;
                }
                if ($field['name'] === 'section') {
                    $field['options'] = $sectionOptions;
                }

                return $field;
            })->all();

            return $section;
        })->all();
    }

    /**
     * @return array<int, array{name: string, required: bool, type: string}>
     */
    private function applicationDocumentFields(School $school): array
    {
        return collect($this->admissionFormConfiguration->sections($school))
            ->flatMap(fn (array $section): array => $section['fields'])
            ->filter(fn (array $field): bool => ($field['type'] ?? null) === 'file' && ($field['visible'] ?? false))
            ->map(fn (array $field): array => [
                'name' => $field['name'],
                'required' => (bool) ($field['required'] ?? false),
                'type' => $field['type'],
            ])
            ->values()
            ->all();
    }

    private function applicationFormData(Request $request, School $school): array
    {
        $builtIn = ['first_name', 'last_name', 'date_of_birth', 'gender', 'blood_group', 'admission_date', 'class', 'class_name', 'guardian_name', 'guardian_phone', 'guardian_email'];

        return collect($this->admissionFormConfiguration->sections($school))
            ->flatMap(fn (array $section): array => $section['fields'])
            ->filter(fn (array $field): bool => ($field['type'] ?? null) !== 'file' && ! in_array($field['name'], $builtIn, true))
            ->mapWithKeys(fn (array $field): array => [$field['name'] => $request->input($field['name'])])
            ->filter(fn ($value): bool => $value !== null && $value !== '')
            ->all();
    }

    /**
     * @return array<int, array{date: string, title: string, copy: string}>
     */
    private function applicationTimeline(AdmissionApplication $application): array
    {
        if ($application->statusHistory->isEmpty()) {
            return collect(data_get($application->metadata, 'timeline', []))->map(fn (array $event): array => [
                'date' => $event['date'] ?? '—',
                'title' => $event['title'] ?? 'Application update',
                'copy' => $event['copy'] ?? '',
            ])->all();
        }

        return $application->statusHistory
            ->sortBy('created_at')
            ->map(fn ($event): array => [
                'date' => $event->created_at?->format('d M Y H:i') ?: '—',
                'title' => $this->applicationStatusTitle($event->to_status),
                'copy' => $event->note ?: 'Status updated to '.$this->applicationStatusLabel($event->to_status).'.',
            ])
            ->values()
            ->all();
    }

    private function applicationStatusLabel(?string $status): string
    {
        return ucfirst(str_replace('_', ' ', $status ?: 'unknown'));
    }

    private function applicationStatusTitle(?string $status): string
    {
        return match ($status) {
            'draft' => 'Application draft created',
            'submitted' => 'Application submitted',
            'under_review' => 'Application under review',
            'approved' => 'Application approved',
            'waitlisted' => 'Application waitlisted',
            'rejected' => 'Application rejected',
            'cancelled' => 'Application cancelled',
            default => 'Application status updated',
        };
    }

    private function applicationStatusTone(?string $status): string
    {
        return match ($status) {
            'approved' => 'approved',
            'rejected', 'cancelled' => 'danger',
            'submitted', 'under_review', 'waitlisted' => 'pending',
            default => 'information',
        };
    }

    private function screenData(string $role, string $screen, ?Student $student, array $parentData = []): array
    {
        if ($screen === 'dashboard') {
            return [];
        }
        if ($role === 'parent') {
            if ($screen === 'child-profile') {
                return ['student' => $parentData['student']];
            }

            return $parentData[$screen] ?? [];
        }

        return $role === 'student' ? $parentData[$screen] ?? [] : $this->teacherData(auth()->user(), $this->workspace->current())[$screen] ?? [];
    }

    private function studentData(?Student $student): array
    {
        $homework = $this->studentHomework($student);
        $learningData = $this->learningData($student);
        $selectedAssignment = collect($homework)->firstWhere('id', request()->integer('assignment_id'));

        return [
            'timetable' => $this->timetableData($student), 'homework' => ['tabs' => ['Pending', 'Submitted', 'Evaluated', 'Completed'], 'assignments' => $homework],
            'assignment-submission' => [
                'assignment' => $selectedAssignment ? [
                    'id' => $selectedAssignment['id'],
                    'subject' => $selectedAssignment['subject'],
                    'title' => $selectedAssignment['title'],
                    'due' => $selectedAssignment['due'],
                    'instructions' => $selectedAssignment['instructions'],
                    'status' => $selectedAssignment['status'],
                    'comment' => $selectedAssignment['comment'],
                    'materials' => $selectedAssignment['materials'],
                    'feedback' => $selectedAssignment['feedback'],
                ] : ['id' => null, 'subject' => '—', 'title' => 'No assignment selected', 'due' => '—', 'instructions' => 'Select an assignment from the homework list to submit work.', 'status' => 'Pending', 'comment' => '', 'materials' => [], 'feedback' => null],
                'files' => $selectedAssignment['files'] ?? [],
            ],
            'courses' => ['courses' => $learningData['courses']], 'study-materials' => ['filters' => ['All', 'Documents', 'Videos'], 'materials' => $learningData['materials']],
            'online-examination' => ['exam' => ['name' => 'No active examination', 'questions' => 0, 'duration' => '—', 'attempts' => 0], 'questions' => []],
            'results' => $this->resultsData($student), 'library' => ['search' => 'Search by title, author or ISBN', 'summary' => [], 'books' => [], 'issued' => []],
            'calendar' => $this->calendarData($student), 'notifications' => ['filters' => ['All', 'Unread', 'School', 'Learning'], 'notifications' => []],
            'profile' => ['details' => $this->studentProfileDetails($student), 'access' => 'Your profile is read-only. Contact the school office to request a correction.'],
        ];
    }

    private function learningData(?Student $student): array
    {
        if (! $student) {
            return ['courses' => [], 'materials' => []];
        }

        $courses = Course::query()
            ->where('school_id', $student->school_id)
            ->where('status', 'published')
            ->where(fn (Builder $query) => $query->whereNull('academic_year_id')->orWhere('academic_year_id', $student->academic_year_id))
            ->where(fn (Builder $query) => $query->whereNull('branch_id')->orWhere('branch_id', $student->branch_id))
            ->whereHas('enrollments', fn (Builder $query) => $query->where('student_id', $student->id)->whereIn('status', ['active', 'completed']))
            ->with(['creator:id,name', 'lessons' => fn ($query) => $query->where('status', 'published')->with(['progress' => fn ($progressQuery) => $progressQuery->where('student_id', $student->id)])])
            ->orderBy('title')
            ->get();

        $courseCards = $courses->map(fn (Course $course) => [
            'id' => $course->id,
            'name' => $course->title,
            'teacher' => $course->creator?->name ?? 'School course',
            'lessons' => $course->lessons->count().' published lessons',
            'progress' => $course->lessons->isEmpty() ? 0 : (int) round($course->lessons->avg(fn ($lesson) => (float) ($lesson->progress->first()?->progress_percent ?? 0))),
            'tone' => ['blue', 'purple', 'green', 'orange'][$course->id % 4],
        ])->values();

        $materials = $courses->flatMap(fn (Course $course) => $course->lessons
            ->filter(fn (Lesson $lesson) => in_array($lesson->lesson_type, ['document', 'video', 'link'], true))
            ->map(fn (Lesson $lesson) => [
                'course_id' => $course->id,
                'subject' => $course->title,
                'type' => match ($lesson->lesson_type) {
                    'video' => 'Video', 'link' => 'Link', default => 'Document',
                },
                'title' => $lesson->title,
                'meta' => $lesson->duration_minutes ? $lesson->duration_minutes.' min lesson' : 'Published learning material',
                'tone' => $lesson->lesson_type === 'video' ? 'purple' : ($lesson->lesson_type === 'link' ? 'blue' : 'green'),
                'icon' => $lesson->lesson_type === 'video' ? 'play' : ($lesson->lesson_type === 'link' ? 'arrow' : 'report'),
                'url' => $lesson->media_url ?: ($lesson->media_path ? route('student.lesson-media', ['lesson' => $lesson->id]) : null),
            ]))->values();

        if (request()->filled('course_id')) {
            $authorizedCourseId = $courseCards->firstWhere('id', request()->integer('course_id'))['id'] ?? null;
            abort_unless($authorizedCourseId, 404);
            $materials = $materials->where('course_id', $authorizedCourseId)->values();
        }

        return ['courses' => $courseCards->all(), 'materials' => $materials->all()];
    }

    private function timetableData(?Student $student): array
    {
        if (! $student) {
            return ['days' => [], 'slots' => []];
        }

        $timetable = Timetable::query()
            ->where('school_id', $student->school_id)
            ->where('academic_year_id', $student->academic_year_id)
            ->where('status', 'published')
            ->where(function (Builder $branchQuery) use ($student): void {
                $branchQuery->whereNull('branch_id');
                if ($student->branch_id) {
                    $branchQuery->orWhere('branch_id', $student->branch_id);
                }
            })
            ->whereHas('entries', fn (Builder $query) => $query->where('academic_class_id', $this->classId($student))
                ->where(function (Builder $sectionQuery) use ($student): void {
                    $sectionQuery->whereNull('section_id');
                    if ($sectionId = $this->sectionId($student)) {
                        $sectionQuery->orWhere('section_id', $sectionId);
                    }
                }))
            ->with(['entries' => fn ($query) => $query
                ->where('academic_class_id', $this->classId($student))
                ->where(function (Builder $sectionQuery) use ($student): void {
                    $sectionQuery->whereNull('section_id');
                    if ($sectionId = $this->sectionId($student)) {
                        $sectionQuery->orWhere('section_id', $sectionId);
                    }
                })
                ->with(['period', 'subject', 'classroom'])])
            ->latest('published_at')
            ->first();

        if (! $timetable) {
            return ['days' => [], 'slots' => []];
        }

        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $entries = $timetable->entries->sortBy(fn ($entry) => sprintf('%03d-%03d', $entry->period?->period_number ?? 0, $entry->day_of_week));
        $periods = $entries->pluck('period')->filter()->unique('id')->sortBy('period_number');

        return [
            'days' => $days,
            'slots' => $periods->map(fn ($period) => [
                'time' => substr((string) $period->starts_at, 0, 5).' – '.substr((string) $period->ends_at, 0, 5),
                'lessons' => collect($days)->map(function (string $day, int $index) use ($entries, $period): array|string {
                    $entry = $entries->first(fn ($item) => $item->period_id === $period->id && $item->day_of_week === $index + 1);

                    return $entry ? [
                        'subject' => $entry->subject?->name ?? ($entry->entry_type === 'break' ? 'Break' : 'Class'),
                        'room' => $entry->classroom?->name,
                        'is_break' => $entry->entry_type === 'break' || $period->is_break,
                    ] : '';
                })->all(),
            ])->values()->all(),
        ];
    }

    private function studentHomework(?Student $student): array
    {
        if (! $student) {
            return [];
        }

        return Assignment::query()
            ->where('school_id', $student->school_id)
            ->where('academic_year_id', $student->academic_year_id)
            ->where('academic_class_id', $this->classId($student))
            ->where(function (Builder $query) use ($student): void {
                $query->whereNull('branch_id');
                if ($student->branch_id !== null) {
                    $query->orWhere('branch_id', $student->branch_id);
                }
            })
            ->where(function (Builder $query) use ($student): void {
                $query->whereNull('academic_section_id');
                if ($sectionId = $this->sectionId($student)) {
                    $query->orWhere('academic_section_id', $sectionId);
                }
            })
            ->where('status', 'published')
            ->with(['subject', 'attachments' => fn ($query) => $query->whereNull('submission_id'), 'submissions' => fn ($query) => $query->where('student_id', $student->id)->with(['attachments', 'evaluation' => fn ($evaluationQuery) => $evaluationQuery->where('status', 'published')])])
            ->orderBy('due_at')
            ->get()
            ->map(fn (Assignment $assignment) => [
                'id' => $assignment->id,
                'subject' => $assignment->subject?->name ?? 'General',
                'title' => $assignment->title,
                'due' => $assignment->due_at?->format('d M Y, h:i A') ?? 'No due date',
                'instructions' => $assignment->instructions ?: ($assignment->description ?: 'Review the assignment brief and submit your completed work.'),
                'status' => $this->assignmentStatus($assignment),
                'tone' => $this->assignmentTone($assignment),
                'score' => $assignment->submissions->first()?->evaluation?->marks,
                'progress' => $assignment->submissions->isNotEmpty() ? '100%' : '0%',
                'comment' => $assignment->submissions->first()?->content ?: '',
                'feedback' => $assignment->submissions->first()?->evaluation?->feedback,
                'materials' => $assignment->attachments->map(fn ($attachment): array => [
                    'name' => $attachment->original_name,
                    'size' => number_format(((int) $attachment->size) / 1024, 1).' KB',
                    'status' => ucfirst((string) $attachment->processing_status),
                ])->all(),
                'files' => $assignment->submissions->first()?->attachments->map(fn ($attachment): array => [
                    'name' => $attachment->original_name,
                    'size' => number_format(((int) $attachment->size) / 1024, 1).' KB',
                    'status' => ucfirst((string) $attachment->processing_status),
                ])->all() ?? [],
            ])->all();
    }

    private function homeworkData(?Student $student): array
    {
        $assignments = $this->studentHomework($student);
        $pending = collect($assignments)->where('status', 'Pending')->count();
        $submitted = collect($assignments)->where('status', 'Submitted')->count();
        $evaluated = collect($assignments)->where('status', 'Evaluated')->count();
        $completed = collect($assignments)->where('status', 'Completed')->count();

        return [
            'summary' => [
                ['value' => (string) $pending, 'label' => 'Pending', 'hint' => 'Due or upcoming', 'tone' => 'orange', 'icon' => 'book'],
                ['value' => (string) $submitted, 'label' => 'Submitted', 'hint' => 'Awaiting review', 'tone' => 'blue', 'icon' => 'check'],
                ['value' => (string) $evaluated, 'label' => 'Evaluated', 'hint' => 'Feedback available', 'tone' => 'green', 'icon' => 'chart'],
                ['value' => (string) $completed, 'label' => 'Completed', 'hint' => 'Feedback published', 'tone' => 'purple', 'icon' => 'graduation'],
            ],
            'assignments' => $assignments,
        ];
    }

    private function calendarData(?Student $student): array
    {
        $holidays = $student ? AcademicHoliday::query()
            ->where('school_id', $student->school_id)
            ->where(function (Builder $query) use ($student): void {
                $query->whereNull('branch_id')->orWhere('branch_id', $student->branch_id);
            })
            ->whereDate('starts_on', '<=', now()->copy()->addMonths(3)->endOfMonth())
            ->whereDate('ends_on', '>=', now()->startOfMonth())
            ->orderBy('starts_on')->get() : collect();

        return [
            'month' => now()->format('F Y'),
            'events' => $holidays->map(fn (AcademicHoliday $holiday) => [
                'date' => $holiday->starts_on->format('d'), 'month' => $holiday->starts_on->format('M'),
                'title' => $holiday->name, 'type' => ucfirst($holiday->type), 'tone' => 'green',
            ])->all(),
            'holidays' => $holidays->map(fn (AcademicHoliday $holiday) => [
                'name' => $holiday->name,
                'date' => $holiday->starts_on->format('d M Y').($holiday->ends_on->format('Y-m-d') !== $holiday->starts_on->format('Y-m-d') ? ' – '.$holiday->ends_on->format('d M Y') : ''),
            ])->all(),
        ];
    }

    private function examinationData(?Student $student): array
    {
        if (! $student) {
            return ['nextExam' => ['name' => '—', 'date' => '—', 'days' => '—'], 'schedule' => [], 'marks' => [], 'reportCards' => []];
        }

        $exams = Exam::query()
            ->where('school_id', $student->school_id)
            ->where('academic_year_id', $student->academic_year_id)
            ->whereIn('status', ['scheduled', 'marks_entry', 'marks_verified', 'results_calculated', 'approved', 'published'])
            ->where(fn (Builder $branchQuery) => $branchQuery->whereNull('branch_id')->orWhere('branch_id', $student->branch_id))
            ->where(function (Builder $examQuery): void {
                $examQuery->whereDate('starts_on', '>=', now()->toDateString())
                    ->orWhereHas('results', fn (Builder $resultQuery) => $resultQuery->where('status', 'published'));
            })
            ->whereHas('subjects', fn (Builder $query) => $query->where('academic_class_id', $this->classId($student))
                ->where(function (Builder $sectionQuery) use ($student): void {
                    $sectionQuery->whereNull('academic_section_id');
                    if ($sectionId = $this->sectionId($student)) {
                        $sectionQuery->orWhere('academic_section_id', $sectionId);
                    }
                }))
            ->with(['schedules' => fn ($query) => $query->whereHas('examSubject', fn (Builder $subjectQuery) => $subjectQuery
                ->where('academic_class_id', $this->classId($student))
                ->where(function (Builder $sectionQuery) use ($student): void {
                    $sectionQuery->whereNull('academic_section_id');
                    if ($sectionId = $this->sectionId($student)) {
                        $sectionQuery->orWhere('academic_section_id', $sectionId);
                    }
                }))->with('examSubject.subject')])
            ->orderBy('starts_on')
            ->get();

        $schedule = $exams->flatMap(fn (Exam $exam) => $exam->schedules->map(fn ($item) => [
            'exam' => $exam->name,
            'date' => $item->exam_date->format('d M Y'),
            'day' => $item->exam_date->format('l'),
            'subject' => $item->examSubject?->subject?->name ?? 'Subject',
            'time' => substr((string) $item->starts_at, 0, 5).' – '.substr((string) $item->ends_at, 0, 5),
            'room' => $item->room ?: 'To be announced',
            'exam_date' => $item->exam_date->format('Y-m-d'),
        ]))->sortBy('exam_date')->values();
        $nextExam = $schedule->first(fn (array $item) => $item['exam_date'] >= now()->toDateString());
        $publishedResults = $this->publishedResults($student);
        $reportCards = ReportCard::query()
            ->where('school_id', $student->school_id)
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->with(['exam', 'studentResult' => fn ($query) => $query->where('status', 'published')])
            ->orderByDesc('published_at')
            ->get();

        return [
            'nextExam' => $nextExam ? [
                'name' => $nextExam['exam'].' · '.$nextExam['subject'],
                'date' => $nextExam['date'],
                'days' => now()->diffForHumans(Carbon::parse($nextExam['exam_date']), ['parts' => 2, 'syntax' => Carbon::DIFF_ABSOLUTE]),
            ] : ['name' => '—', 'date' => 'No upcoming exams', 'days' => '—'],
            'schedule' => $schedule->map(fn (array $item) => collect($item)->except(['exam_date', 'exam'])->all())->all(),
            'marks' => $publishedResults->first()?->items->map(fn ($item) => [
                'subject' => $item->subject?->name ?? 'Subject',
                'score' => $item->marks.'/'.$item->maximum_marks,
                'grade' => $item->grade ?: ucfirst($item->result_status),
                'tone' => $item->result_status === 'fail' ? 'orange' : ($item->result_status === 'pass' ? 'green' : 'blue'),
            ])->all() ?? [],
            'reportCards' => $reportCards->map(fn (ReportCard $card) => [
                'name' => $card->exam?->name ?? 'Report card',
                'date' => $card->published_at?->format('d M Y') ?? 'Published',
                'size' => $card->file_path ? 'Available' : 'Digital record',
                'grade' => $card->studentResult?->grade ?? 'Published',
                'url' => route('api.v1.examinations.student-report-card-pdf', ['id' => $student->id, 'reportCard' => $card->id]),
            ])->all(),
        ];
    }

    private function resultsData(?Student $student): array
    {
        if (! $student) {
            return ['summary' => [], 'subjects' => [], 'reports' => []];
        }

        $results = $this->publishedResults($student);
        $latest = $results->first();
        $items = $latest?->items ?? collect();

        return [
            'summary' => [
                ['value' => $latest?->percentage !== null ? number_format((float) $latest->percentage, 1).'%' : '—', 'label' => 'Latest overall', 'hint' => $latest?->exam?->name ?? 'No published result', 'tone' => 'purple', 'icon' => 'chart'],
                ['value' => (string) $results->count(), 'label' => 'Published exams', 'hint' => 'Available result records', 'tone' => 'blue', 'icon' => 'report'],
                ['value' => (string) $items->count(), 'label' => 'Subjects graded', 'hint' => 'Latest published exam', 'tone' => 'green', 'icon' => 'graduation'],
            ],
            'subjects' => $items->map(fn ($item) => [
                'subject' => $item->subject?->name ?? 'Subject',
                'marks' => $item->marks.'/'.$item->maximum_marks,
                'grade' => $item->grade ?: ucfirst($item->result_status),
                'feedback' => $item->remarks ?: 'No additional feedback',
                'tone' => $item->result_status === 'fail' ? 'orange' : ($item->result_status === 'pass' ? 'green' : 'blue'),
            ])->all(),
            'reports' => ReportCard::query()->where('school_id', $student->school_id)->where('student_id', $student->id)
                ->where('status', 'published')->with(['exam', 'studentResult' => fn ($query) => $query->where('status', 'published')])->orderByDesc('published_at')->get()
                ->map(fn (ReportCard $card) => ['name' => $card->exam?->name ?? 'Report card', 'date' => $card->published_at?->format('d M Y') ?? 'Published', 'url' => route('api.v1.examinations.student-report-card-pdf', ['id' => $student->id, 'reportCard' => $card->id])])->all(),
        ];
    }

    private function publishedResults(Student $student): Collection
    {
        return StudentResult::query()
            ->where('school_id', $student->school_id)
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->with(['exam', 'items' => fn ($query) => $query->whereIn('result_status', ['pass', 'fail', 'exempted'])->with('subject')])
            ->orderByDesc('published_at')
            ->get();
    }

    private function classId(Student $student): ?int
    {
        $enrollment = $student->enrollments()->where('academic_year_id', $student->academic_year_id)->where('status', 'active')->first();

        return AcademicClass::query()->where('school_id', $student->school_id)
            ->where('academic_year_id', $student->academic_year_id)
            ->where('name', $enrollment?->class_name ?? $student->class_name)
            ->value('id');
    }

    private function sectionId(Student $student): ?int
    {
        $enrollment = $student->enrollments()->where('academic_year_id', $student->academic_year_id)->where('status', 'active')->first();

        return AcademicSection::query()->whereHas('academicClass', fn (Builder $query) => $query
            ->where('school_id', $student->school_id)
            ->where('academic_year_id', $student->academic_year_id)
            ->where('name', $enrollment?->class_name ?? $student->class_name))
            ->where('name', $enrollment?->section ?? $student->section)
            ->value('id');
    }

    private function assignmentStatus(Assignment $assignment): string
    {
        return match ($assignment->submissions->first()?->status) {
            'completed' => 'Completed',
            'evaluated' => 'Evaluated',
            'submitted', 'late' => 'Submitted',
            default => 'Pending',
        };
    }

    private function assignmentTone(Assignment $assignment): string
    {
        return match ($this->assignmentStatus($assignment)) {
            'Completed' => 'purple', 'Evaluated' => 'green', 'Submitted' => 'blue', default => $assignment->due_at?->isPast() ? 'red' : 'orange',
        };
    }

    private function teacherData(?User $user, $school): array
    {
        $empty = [
            'my-classes' => ['classes' => []], 'student-list' => ['students' => []], 'attendance' => ['selectedClass' => '', 'date' => now()->format('d F Y'), 'summary' => $this->attendanceSummary(), 'students' => []],
            'homework' => ['assignments' => [], 'contexts' => []], 'lesson-planning' => ['plans' => [], 'syllabus' => [], 'contexts' => []], 'timetable' => ['days' => [], 'slots' => []],
            'marks-entry' => ['assessment' => '', 'class' => '', 'subjects' => [], 'students' => [], 'max' => 0], 'leave' => ['balance' => '—', 'requests' => []],
            'communication' => ['messages' => [], 'notices' => []], 'payslips' => ['payslips' => []], 'profile' => ['details' => $this->teacherProfileDetails($user), 'access' => 'Your employee record is managed by HR.'],
        ];
        if (! $user || ! $school?->exists) {
            return $empty;
        }

        try {
            $allocations = SubjectAllocation::query()
                ->where('school_id', $school->getKey())
                ->where('teacher_id', $user->getKey())
                ->with(['academicClass', 'subject'])
                ->get();
            $classTeacherSections = AcademicSection::query()
                ->where('school_id', $school->getKey())
                ->where('class_teacher_id', $user->getKey())
                ->with('academicClass')
                ->get();
            $classIds = $allocations->pluck('academic_class_id')->merge($classTeacherSections->pluck('academic_class_id'))->unique()->values();
            $classes = AcademicClass::query()->where('school_id', $school->getKey())->whereIn('id', $classIds)->with('sections:id,academic_class_id,name')->get()->keyBy('id');
            $classNames = $classes->pluck('name')->filter()->unique()->values();
            $students = $school->students()->whereIn('class_name', $classNames)->orderBy('class_name')->orderBy('first_name')->get();
            $studentCounts = $students->groupBy('class_name')->map->count();
            $curriculums = Curriculum::query()
                ->where('school_id', $school->getKey())
                ->whereIn('academic_class_id', $classIds)
                ->with(['academicClass', 'subject', 'topics'])
                ->get();
            $syllabus = $curriculums->map(function (Curriculum $curriculum): array {
                $units = $curriculum->topics->count();
                $completed = $curriculum->topics->where('status', 'completed')->count();

                return [
                    'name' => ($curriculum->academicClass?->name ?: 'Class').' · '.($curriculum->subject?->name ?: $curriculum->name),
                    'completed' => $completed.' of '.$units.' units completed',
                    'progress' => $units > 0 ? (int) round(($completed / $units) * 100) : 0,
                ];
            })->values()->all();
            $classCards = $classes->map(function (AcademicClass $class) use ($allocations, $classTeacherSections, $studentCounts, $curriculums): array {
                $classAllocations = $allocations->where('academic_class_id', $class->getKey());
                $classCurriculum = $curriculums->where('academic_class_id', $class->getKey());
                $units = $classCurriculum->sum(fn (Curriculum $curriculum): int => $curriculum->topics->count());
                $completed = $classCurriculum->sum(fn (Curriculum $curriculum): int => $curriculum->topics->where('status', 'completed')->count());
                $sections = $classTeacherSections->where('academic_class_id', $class->getKey());

                return [
                    'subject' => $classAllocations->pluck('subject.name')->filter()->join(', ') ?: ($sections->isNotEmpty() ? 'Class teacher' : 'Assigned class'),
                    'name' => $class->name,
                    'students' => ($studentCounts->get($class->name, 0)).' students',
                    'room' => $sections->pluck('room')->filter()->join(', ') ?: 'Room to be assigned',
                    'progress' => $units > 0 ? (int) round(($completed / $units) * 100).'%' : 'Not started',
                    'tone' => ['purple', 'blue', 'green', 'orange'][$class->getKey() % 4],
                ];
            })->values()->all();
            $assignments = Assignment::query()->where('school_id', $school->getKey())->where(function (Builder $query) use ($user): void {
                $query->where('teacher_id', $user->getKey())->orWhere('created_by', $user->getKey());
            })->with('academicClass')->withCount('submissions')->latest('id')->get();
            $plans = LessonPlan::query()->where('school_id', $school->getKey())->where('teacher_id', $user->getKey())->with(['academicClass', 'subject'])->whereBetween('plan_date', [now()->startOfWeek(), now()->endOfWeek()])->orderBy('plan_date')->get();
            $qualifications = $user->teacherQualifications()->latest('completed_year')->latest('id')->get();
            $employmentRecords = $user->employmentRecords()->with('department')->latest('started_on')->latest('id')->get();
            $contexts = $allocations->map(fn (SubjectAllocation $allocation): array => [
                'class_id' => $allocation->academic_class_id,
                'class' => $allocation->academicClass?->name ?: 'Assigned class',
                'academic_year_id' => $allocation->academicClass?->academic_year_id,
                'subject_id' => $allocation->subject_id,
                'subject' => $allocation->subject?->name ?: 'Subject',
            ])->values()->all();

            return [
                'my-classes' => ['classes' => $classCards],
                'student-list' => ['students' => $students->map(fn (Student $student): array => ['initials' => $this->initials($student->full_name), 'name' => $student->full_name, 'class' => $student->class_name, 'roll' => $student->roll_number ?: '—', 'attendance' => '—', 'status' => ucfirst($student->status ?: 'active'), 'tone' => $student->status === 'inactive' ? 'danger' : 'approved'])->all()],
                'attendance' => ['selectedClass' => $classNames->first() ?: '', 'date' => now()->format('d F Y'), 'summary' => $this->attendanceSummary(), 'students' => $students->map(fn (Student $student): array => ['name' => $student->full_name, 'roll' => $student->roll_number ?: '—', 'status' => 'Present', 'tone' => 'green'])->all()],
                'homework' => ['assignments' => $assignments->map(fn (Assignment $assignment): array => ['id' => $assignment->id, 'title' => $assignment->title, 'class' => $assignment->academicClass?->name ?: 'Assigned class', 'due' => $assignment->due_at?->format('d M Y, h:i A') ?: '—', 'submitted' => (string) $assignment->submissions_count, 'status' => ucfirst($assignment->status), 'tone' => $assignment->status === 'published' ? 'blue' : 'orange'])->all(), 'contexts' => $contexts],
                'lesson-planning' => ['plans' => $plans->map(fn (LessonPlan $plan): array => ['date' => $plan->plan_date?->format('d M') ?: '—', 'lesson' => $plan->title, 'class' => $plan->academicClass?->name ?: 'Assigned class', 'progress' => ucfirst($plan->status), 'tone' => $plan->status === 'completed' ? 'green' : 'blue'])->all(), 'syllabus' => $syllabus, 'contexts' => $contexts],
                'profile' => [
                    'details' => $this->teacherProfileDetails($user),
                    'qualifications' => $qualifications->map(fn (TeacherQualification $qualification): array => [
                        'qualification' => $qualification->qualification,
                        'institution' => $qualification->institution ?: 'Institution not recorded',
                        'specialization' => $qualification->specialization,
                        'completed_year' => $qualification->completed_year ?: '—',
                        'document' => $qualification->document_name,
                    ])->values()->all(),
                    'employment' => $employmentRecords->map(fn (TeacherEmploymentRecord $record): array => [
                        'job_title' => $record->job_title,
                        'department' => $record->department?->name ?: 'Department not recorded',
                        'started_on' => $record->started_on?->format('d M Y') ?: '—',
                        'ended_on' => $record->ended_on?->format('d M Y') ?: 'Present',
                        'status' => ucfirst($record->status),
                    ])->values()->all(),
                    'access' => 'Your employee record is managed by HR.',
                ],
            ] + $empty;
        } catch (Throwable) {
            return $empty;
        }
    }

    private function portal(string $role, ?Student $student, array $parentData): array
    {
        $user = auth()->user();
        $school = $student?->school ?: $this->workspace->current();
        $name = $user?->name ?: '—';
        $initials = $this->initials($name);
        $record = $this->studentRecord($student, $school);
        $studentName = $record['name'];
        $studentInitials = $this->initials($studentName);
        $schoolName = $school->name ?: 'School workspace';

        $portal = match ($role) {
            'parent' => $this->portalConfig('Parent Portal', 'Family space', $name, $initials, 'purple', 'Stay connected with the selected child.', ['name' => $studentName, 'class' => $record['class'].' · Section '.$record['section'], 'initials' => $studentInitials], $this->parentStats($parentData), $this->parentNav($student), $schoolName),
            'student' => $this->portalConfig('Student Portal', 'Learner space', $studentName, $studentInitials, 'blue', 'Your classes, learning and school updates in one place.', ['name' => $studentName, 'class' => $record['class'].' · Section '.$record['section'], 'initials' => $studentInitials], $this->studentStats($parentData), $this->studentNav(), $schoolName),
            'teacher' => $this->portalConfig('Teacher Portal', 'Teaching space', $name, $initials, 'green', 'Plan lessons, support learners and stay on top of today.', ['name' => $name, 'class' => 'Assigned classes', 'initials' => $initials], $this->teacherStats($school, $user), $this->teacherNav(), $schoolName),
            'principal' => $this->portalConfig('Principal Portal', 'Leadership space', $name, $initials, 'purple', 'Monitor school performance, attendance and outcomes.', ['name' => $name, 'class' => 'School leadership', 'initials' => $initials], $this->leadershipStats($school), $this->genericNav('principal'), $schoolName),
            'accountant' => $this->portalConfig('Accountant Portal', 'Finance space', $name, $initials, 'orange', 'Manage collections, invoices and financial reporting.', ['name' => $name, 'class' => 'Finance team', 'initials' => $initials], $this->accountantStats($school), $this->genericNav('accountant'), $schoolName),
            'hr' => $this->portalConfig('HR Portal', 'People space', $name, $initials, 'blue', 'Manage employee records, leave and payroll workflows.', ['name' => $name, 'class' => 'People operations', 'initials' => $initials], $this->hrStats($school), $this->genericNav('hr'), $schoolName),
            default => [],
        };
        if ($role === 'teacher') {
            $portal['classes'] = $this->teacherTodayClasses($school, $user);
        }

        return $portal;
    }

    private function portalConfig(string $label, string $eyebrow, string $name, string $initials, string $accent, string $copy, array $child, array $stats, array $nav, string $school): array
    {
        $studentQuery = $child['id'] ?? null ? ['student_id' => $child['id']] : [];
        $quickAccess = $label === 'Parent Portal' ? [
            ['label' => 'Fees', 'hint' => 'Invoices and receipts', 'icon' => 'calculator', 'href' => route('parent.screen', ['screen' => 'fees', ...$studentQuery])],
            ['label' => 'Results', 'hint' => 'Marks and report cards', 'icon' => 'graduation', 'href' => route('parent.screen', ['screen' => 'examination', ...$studentQuery])],
            ['label' => 'Bus', 'hint' => 'Authorized transport', 'icon' => 'branch', 'href' => route('parent.screen', ['screen' => 'transport', ...$studentQuery])],
            ['label' => 'Leave', 'hint' => 'Requests and approvals', 'icon' => 'calendar', 'href' => route('parent.screen', ['screen' => 'leave', ...$studentQuery])],
            ['label' => 'Notices', 'hint' => 'School announcements', 'icon' => 'bell', 'href' => route('parent.screen', ['screen' => 'communication', ...$studentQuery])],
            ['label' => 'Store', 'hint' => 'Approved catalogue', 'icon' => 'store', 'href' => route('marketplace.home')],
        ] : [];
        $learning = $nav['cards'] ?? match ($label) {
            'Student Portal' => [
                ['label' => 'Homework', 'hint' => 'Assignments and submissions', 'icon' => 'book', 'tone' => 'blue', 'href' => route('student.screen', ['screen' => 'homework'])],
                ['label' => 'Courses', 'hint' => 'Lessons and progress', 'icon' => 'graduation', 'tone' => 'purple', 'href' => route('student.screen', ['screen' => 'courses'])],
                ['label' => 'Exams', 'hint' => 'Schedules and results', 'icon' => 'report', 'tone' => 'orange', 'href' => route('student.screen', ['screen' => 'results'])],
                ['label' => 'Library', 'hint' => 'Books and reservations', 'icon' => 'book', 'tone' => 'green', 'href' => route('student.screen', ['screen' => 'library'])],
            ],
            'Teacher Portal' => [
                ['label' => 'Attendance', 'hint' => 'Mark class attendance', 'icon' => 'check', 'tone' => 'green', 'href' => route('teacher.screen', ['screen' => 'attendance'])],
                ['label' => 'Homework', 'hint' => 'Review submissions', 'icon' => 'book', 'tone' => 'blue', 'href' => route('teacher.screen', ['screen' => 'homework'])],
                ['label' => 'Timetable', 'hint' => 'View teaching schedule', 'icon' => 'calendar', 'tone' => 'purple', 'href' => route('teacher.screen', ['screen' => 'timetable'])],
                ['label' => 'Marks entry', 'hint' => 'Enter and verify marks', 'icon' => 'report', 'tone' => 'orange', 'href' => route('teacher.screen', ['screen' => 'marks-entry'])],
            ],
            'Principal Portal' => [
                ['label' => 'Academics', 'hint' => 'Review school setup', 'icon' => 'graduation', 'tone' => 'purple'],
                ['label' => 'Attendance', 'hint' => 'Monitor daily trends', 'icon' => 'check', 'tone' => 'green'],
                ['label' => 'Examinations', 'hint' => 'Review outcomes', 'icon' => 'report', 'tone' => 'orange'],
                ['label' => 'Reports', 'hint' => 'Open school reports', 'icon' => 'chart', 'tone' => 'blue'],
            ],
            'Accountant Portal' => [
                ['label' => 'Collections', 'hint' => 'Review fee payments', 'icon' => 'check', 'tone' => 'green'],
                ['label' => 'Invoices', 'hint' => 'Manage fee invoices', 'icon' => 'calculator', 'tone' => 'orange'],
                ['label' => 'Reports', 'hint' => 'View financial reports', 'icon' => 'chart', 'tone' => 'purple'],
                ['label' => 'Reconciliation', 'hint' => 'Match bank activity', 'icon' => 'report', 'tone' => 'blue'],
            ],
            'HR Portal' => [
                ['label' => 'Employees', 'hint' => 'Manage employee records', 'icon' => 'users', 'tone' => 'blue'],
                ['label' => 'Leave', 'hint' => 'Review leave workflows', 'icon' => 'calendar', 'tone' => 'orange'],
                ['label' => 'Payroll', 'hint' => 'Run salary workflows', 'icon' => 'calculator', 'tone' => 'purple'],
                ['label' => 'Reports', 'hint' => 'Open people reports', 'icon' => 'chart', 'tone' => 'green'],
            ],
            default => [],
        };

        return ['portalLabel' => $label, 'portalDescription' => $copy, 'eyebrow' => $eyebrow, 'name' => $name, 'greeting' => 'Welcome', 'welcomeCopy' => $copy, 'initials' => $initials, 'accent' => $accent, 'child' => $child, 'stats' => $stats, 'classes' => [], 'learning' => $learning, 'activity' => [], 'quickAccess' => $quickAccess, 'nav' => $nav['nav'], 'screenNav' => $nav['screenNav'], 'homeRoute' => $nav['homeRoute'] ?? null, 'profileRoute' => $nav['profileRoute'] ?? null, 'screenRoutes' => $nav['screenRoutes'] ?? [], 'quickRoute' => $nav['quickRoute'] ?? null, 'quickLabel' => $nav['quickLabel'] ?? null, 'school' => $school];
    }

    private function genericNav(string $role): array
    {
        $config = [
            'principal' => ['home' => 'principal.portal', 'profile' => 'principal.portal', 'quick' => 'school-admin.academics.index', 'quickLabel' => 'Open academics', 'items' => [['label' => 'Dashboard', 'icon' => 'school', 'screen' => 'dashboard', 'href' => route('principal.portal')], ['label' => 'Academics', 'icon' => 'graduation', 'screen' => 'academics', 'href' => route('school-admin.academics.index')], ['label' => 'Attendance', 'icon' => 'check', 'screen' => 'attendance', 'href' => route('school-admin.attendance.index')], ['label' => 'Examinations', 'icon' => 'report', 'screen' => 'examinations', 'href' => route('school-admin.examinations.index')], ['label' => 'Reports', 'icon' => 'chart', 'screen' => 'reports', 'href' => route('school-admin.operations.index', ['module' => 'reports'])]]],
            'accountant' => ['home' => 'accountant.portal', 'profile' => 'accountant.portal', 'quick' => 'school-admin.finance.index', 'quickLabel' => 'Open fee management', 'items' => [['label' => 'Dashboard', 'icon' => 'calculator', 'screen' => 'dashboard', 'href' => route('accountant.portal')], ['label' => 'Fees', 'icon' => 'calculator', 'screen' => 'fees', 'href' => route('school-admin.finance.index')], ['label' => 'Collection', 'icon' => 'check', 'screen' => 'collection', 'href' => route('school-admin.finance.screen', ['screen' => 'collection'])], ['label' => 'Reports', 'icon' => 'chart', 'screen' => 'reports', 'href' => route('school-admin.finance.screen', ['screen' => 'reports'])], ['label' => 'Reconciliation', 'icon' => 'report', 'screen' => 'reconciliation', 'href' => route('school-admin.finance.screen', ['screen' => 'reconciliation'])]]],
            'hr' => ['home' => 'hr.portal', 'profile' => 'hr.portal', 'quick' => 'school-admin.operations.index', 'quickParams' => ['module' => 'hr'], 'quickLabel' => 'Open employee records', 'items' => [['label' => 'Dashboard', 'icon' => 'users', 'screen' => 'dashboard', 'href' => route('hr.portal')], ['label' => 'Employees', 'icon' => 'users', 'screen' => 'employees', 'href' => route('school-admin.operations.index', ['module' => 'hr'])], ['label' => 'Leave', 'icon' => 'calendar', 'screen' => 'leave', 'href' => route('school-admin.operations.screen', ['module' => 'hr', 'screen' => 'leave'])], ['label' => 'Payroll', 'icon' => 'calculator', 'screen' => 'payroll', 'href' => route('school-admin.operations.index', ['module' => 'payroll'])], ['label' => 'Reports', 'icon' => 'chart', 'screen' => 'reports', 'href' => route('school-admin.operations.screen', ['module' => 'reports', 'screen' => 'hr-payroll'])]]],
        ][$role];

        $cards = collect($config['items'])
            ->reject(fn (array $item): bool => $item['screen'] === 'dashboard')
            ->take(4)
            ->values()
            ->map(fn (array $item, int $index): array => [
                'label' => $item['label'],
                'hint' => match ($role) {
                    'principal' => ['Review academic setup', 'Monitor daily trends', 'Review outcomes', 'Open school reports'][$index] ?? 'Open workspace',
                    'accountant' => ['Review fee payments', 'Manage fee invoices', 'View financial reports', 'Match bank activity'][$index] ?? 'Open workspace',
                    'hr' => ['Manage employee records', 'Review leave workflows', 'Run salary workflows', 'Open people reports'][$index] ?? 'Open workspace',
                    default => 'Open workspace',
                },
                'icon' => $item['icon'],
                'tone' => ['purple', 'green', 'orange', 'blue'][$index] ?? 'blue',
                'href' => $item['href'],
            ])
            ->all();

        return ['nav' => array_slice($config['items'], 0, 4), 'screenNav' => $config['items'], 'cards' => $cards, 'homeRoute' => route($config['home']), 'profileRoute' => route($config['profile']), 'quickRoute' => route($config['quick'], $config['quickParams'] ?? []), 'quickLabel' => $config['quickLabel']];
    }

    private function leadershipStats($school): array
    {
        try {
            $students = $school->exists ? $school->students()->count() : 0;
            $attendance = $school->exists
                ? StudentAttendance::query()
                    ->where('school_id', $school->getKey())
                    ->whereHas('session', fn ($query) => $query->whereDate('session_date', today())->where('session_type', 'student')->whereIn('workflow_status', ['submitted', 'approved']))
                : null;
            $attendanceTotal = $attendance?->count() ?? 0;
            $present = $attendance?->whereIn('status', ['PRESENT', 'LATE'])->count() ?? 0;
            if ($school->exists && $attendanceTotal === 0) {
                $legacyAttendance = $school->attendanceRecords()->whereDate('attendance_date', today())->whereIn('workflow_status', ['submitted', 'approved']);
                $attendanceTotal = $legacyAttendance->count();
                $present = $legacyAttendance->whereIn('status', ['present', 'late'])->count();
            }

            return [['value' => (string) $students, 'label' => 'Students', 'hint' => 'Current school roster', 'icon' => 'student', 'tone' => 'purple'], ['value' => $attendanceTotal ? round(($present / $attendanceTotal) * 100).'%' : '—', 'label' => 'Attendance today', 'hint' => 'Recorded attendance', 'icon' => 'check', 'tone' => 'green'], ['value' => (string) ($school->exists ? $school->academicClasses()->count() : 0), 'label' => 'Classes', 'hint' => 'Academic setup', 'icon' => 'school', 'tone' => 'blue'], ['value' => (string) ($school->exists ? $school->admissionApplications()->count() : 0), 'label' => 'Applications', 'hint' => 'Admission pipeline', 'icon' => 'report', 'tone' => 'orange']];
        } catch (Throwable) {
            return $this->zeroPortalStats(['Students', 'Attendance today', 'Classes', 'Applications']);
        }
    }

    private function accountantStats($school): array
    {
        try {
            $summary = $school->exists ? $school->feeInvoices()
                ->selectRaw('COUNT(*) as invoice_count, COALESCE(SUM(amount_paid), 0) as collected, COALESCE(SUM(CASE WHEN total > amount_paid THEN total - amount_paid ELSE 0 END), 0) as outstanding')
                ->first() : null;
            $overdue = $school->exists ? $school->feeInvoices()->where('status', 'overdue')->count() : 0;
            $currency = $school->currency ?: '₹';

            return [['value' => (string) ($summary?->invoice_count ?? 0), 'label' => 'Invoices', 'hint' => 'Recorded fee invoices', 'icon' => 'calculator', 'tone' => 'purple'], ['value' => $currency.number_format((float) ($summary?->collected ?? 0), 2), 'label' => 'Collected', 'hint' => 'Recorded payments', 'icon' => 'check', 'tone' => 'green'], ['value' => $currency.number_format((float) ($summary?->outstanding ?? 0), 2), 'label' => 'Outstanding', 'hint' => 'Current balances', 'icon' => 'report', 'tone' => 'orange'], ['value' => (string) $overdue, 'label' => 'Overdue', 'hint' => 'Needs review', 'icon' => 'warning', 'tone' => 'blue']];
        } catch (Throwable) {
            return $this->zeroPortalStats(['Invoices', 'Collected', 'Outstanding', 'Overdue']);
        }
    }

    private function hrStats($school): array
    {
        return [['value' => (string) ($school->staff_count ?? 0), 'label' => 'Employees', 'hint' => 'School staff records', 'icon' => 'users', 'tone' => 'purple'], ['value' => '0', 'label' => 'Open leave', 'hint' => 'No leave records', 'icon' => 'calendar', 'tone' => 'orange'], ['value' => '0', 'label' => 'Payroll run', 'hint' => 'No payroll records', 'icon' => 'calculator', 'tone' => 'green'], ['value' => '0', 'label' => 'Recruitment', 'hint' => 'No open requisitions', 'icon' => 'report', 'tone' => 'blue']];
    }

    private function zeroPortalStats(array $labels): array
    {
        return collect($labels)->map(fn ($label, $index) => ['value' => '0', 'label' => $label, 'hint' => 'No records available', 'icon' => ['report', 'check', 'school', 'users'][$index] ?? 'report', 'tone' => ['purple', 'green', 'blue', 'orange'][$index] ?? 'blue'])->all();
    }

    private function parentStats(array $data): array
    {
        return [['value' => $data['attendance']['percentage'], 'label' => 'Attendance', 'hint' => 'Current month', 'icon' => 'chart', 'tone' => 'purple'], ['value' => $data['fees']['summary'][0]['value'], 'label' => 'Fees due', 'hint' => 'Current balance', 'icon' => 'calculator', 'tone' => 'orange'], ['value' => (string) collect($data['homework']['assignments'] ?? [])->where('status', 'Pending')->count(), 'label' => 'Homework', 'hint' => 'Assignments to complete', 'icon' => 'book', 'tone' => 'blue'], ['value' => '—', 'label' => 'Latest grade', 'hint' => 'No results recorded', 'icon' => 'graduation', 'tone' => 'green']];
    }

    private function studentStats(array $data): array
    {
        return [['value' => $data['attendance']['percentage'], 'label' => 'Attendance', 'hint' => 'Current month', 'icon' => 'chart', 'tone' => 'purple'], ['value' => (string) collect($data['homework']['assignments'] ?? [])->where('status', 'Pending')->count(), 'label' => 'Homework', 'hint' => 'Assignments to complete', 'icon' => 'book', 'tone' => 'blue'], ['value' => '—', 'label' => 'Latest grade', 'hint' => 'No results recorded', 'icon' => 'graduation', 'tone' => 'green']];
    }

    private function teacherTodayClasses($school, ?User $user): array
    {
        if (! $user || ! $school?->exists) {
            return [];
        }

        try {
            return TimetableEntry::query()
                ->where('school_id', $school->getKey())
                ->where('teacher_id', $user->getKey())
                ->where('day_of_week', now()->dayOfWeekIso)
                ->whereHas('timetable', fn (Builder $query): Builder => $query->where('status', 'published'))
                ->with(['period', 'subject', 'academicClass', 'classroom'])
                ->get()
                ->sortBy('period.period_number')
                ->map(fn (TimetableEntry $entry): array => ['time' => $entry->period ? substr((string) $entry->period->starts_at, 0, 5).' – '.substr((string) $entry->period->ends_at, 0, 5) : '—', 'subject' => $entry->subject?->name ?: ($entry->entry_type === 'break' ? 'Break' : 'Class'), 'teacher' => $entry->academicClass?->name ?: 'Assigned class', 'room' => $entry->classroom?->name ?: 'Room to be assigned', 'tone' => ['purple', 'blue', 'green', 'orange'][$entry->academic_class_id % 4], 'icon' => $entry->entry_type === 'break' ? 'clock' : 'school'])->values()->all();
        } catch (Throwable) {
            return [];
        }
    }

    private function teacherStats($school, ?User $user): array
    {
        if (! $user || ! $school?->exists) {
            return [['value' => '0', 'label' => 'Classes today', 'hint' => 'No timetable records', 'icon' => 'calendar', 'tone' => 'purple'], ['value' => '0', 'label' => 'Students', 'hint' => 'No assigned students', 'icon' => 'users', 'tone' => 'blue'], ['value' => '0', 'label' => 'Pending tasks', 'hint' => 'No pending tasks', 'icon' => 'report', 'tone' => 'orange'], ['value' => '0', 'label' => 'New messages', 'hint' => 'No unread messages', 'icon' => 'bell', 'tone' => 'green']];
        }

        try {
            $allocations = SubjectAllocation::query()->where('school_id', $school->getKey())->where('teacher_id', $user->getKey())->get();
            $classTeacherClassIds = AcademicSection::query()->where('school_id', $school->getKey())->where('class_teacher_id', $user->getKey())->pluck('academic_class_id');
            $classIds = $allocations->pluck('academic_class_id')->merge($classTeacherClassIds)->unique()->values();
            $classNames = AcademicClass::query()->where('school_id', $school->getKey())->whereIn('id', $classIds)->pluck('name')->unique();
            $students = $school->students()->whereIn('class_name', $classNames)->count();
            $classesToday = TimetableEntry::query()->where('school_id', $school->getKey())->where('teacher_id', $user->getKey())->where('day_of_week', now()->dayOfWeekIso)->whereHas('timetable', fn (Builder $query): Builder => $query->where('status', 'published'))->count();
            $pending = Assignment::query()->where('school_id', $school->getKey())->where(function (Builder $query) use ($user): void {
                $query->where('teacher_id', $user->getKey())->orWhere('created_by', $user->getKey());
            })->whereIn('status', ['draft', 'published'])->count() + LessonPlan::query()->where('school_id', $school->getKey())->where('teacher_id', $user->getKey())->whereIn('status', ['draft', 'published'])->count();

            return [['value' => (string) $classesToday, 'label' => 'Classes today', 'hint' => 'Published timetable', 'icon' => 'calendar', 'tone' => 'purple'], ['value' => (string) $students, 'label' => 'Students', 'hint' => 'Assigned class rosters', 'icon' => 'users', 'tone' => 'blue'], ['value' => (string) $pending, 'label' => 'Pending tasks', 'hint' => 'Homework and lesson plans', 'icon' => 'report', 'tone' => 'orange'], ['value' => '0', 'label' => 'New messages', 'hint' => 'No unread messages', 'icon' => 'bell', 'tone' => 'green']];
        } catch (Throwable) {
            return [['value' => '0', 'label' => 'Classes today', 'hint' => 'No timetable records', 'icon' => 'calendar', 'tone' => 'purple'], ['value' => '0', 'label' => 'Students', 'hint' => 'No assigned students', 'icon' => 'users', 'tone' => 'blue'], ['value' => '0', 'label' => 'Pending tasks', 'hint' => 'No pending tasks', 'icon' => 'report', 'tone' => 'orange'], ['value' => '0', 'label' => 'New messages', 'hint' => 'No unread messages', 'icon' => 'bell', 'tone' => 'green']];
        }
    }

    private function parentNav(?Student $student = null): array
    {
        $studentQuery = $student?->getKey() ? ['student_id' => $student->getKey()] : [];
        $screenUrl = fn (string $screen): string => $screen === 'dashboard'
            ? route('parent.portal', $studentQuery)
            : route('parent.screen', ['screen' => $screen, ...$studentQuery]);
        $screenNav = [['label' => 'Dashboard', 'icon' => 'school', 'screen' => 'dashboard', 'href' => $screenUrl('dashboard')]];
        foreach (self::parentScreens() as $screen) {
            $screenNav[] = ['label' => Str::headline($screen), 'icon' => $this->parentScreensMeta()[$screen]['icon'], 'screen' => $screen, 'href' => $screenUrl($screen)];
        }

        return [
            'nav' => [['label' => 'Home', 'icon' => 'school', 'screen' => 'dashboard', 'href' => $screenUrl('dashboard')], ['label' => 'Activity', 'icon' => 'chart', 'screen' => 'attendance', 'href' => $screenUrl('attendance')], ['label' => 'Inbox', 'icon' => 'bell', 'screen' => 'communication', 'href' => $screenUrl('communication')], ['label' => 'Profile', 'icon' => 'student', 'screen' => 'profile', 'href' => $screenUrl('profile')]],
            'screenNav' => $screenNav,
            'quickRoute' => route('parent.screen', ['screen' => 'applications', 'create' => 1, ...$studentQuery]),
            'quickLabel' => 'Start application',
        ];
    }

    private function studentNav(): array
    {
        $screenNav = [['label' => 'Dashboard', 'icon' => 'school', 'screen' => 'dashboard']];
        foreach (self::studentScreens() as $screen) {
            $screenNav[] = ['label' => Str::headline($screen), 'icon' => $this->studentScreenMeta()[$screen]['icon'], 'screen' => $screen];
        }

        return ['nav' => [['label' => 'Home', 'icon' => 'school', 'screen' => 'dashboard'], ['label' => 'Classes', 'icon' => 'calendar', 'screen' => 'timetable'], ['label' => 'Inbox', 'icon' => 'bell', 'screen' => 'notifications'], ['label' => 'Profile', 'icon' => 'student', 'screen' => 'profile']], 'screenNav' => $screenNav];
    }

    private function teacherNav(): array
    {
        $screenNav = [['label' => 'Dashboard', 'icon' => 'school', 'screen' => 'dashboard']];
        foreach (self::teacherScreens() as $screen) {
            $screenNav[] = ['label' => Str::headline($screen), 'icon' => $this->teacherScreenMeta()[$screen]['icon'], 'screen' => $screen];
        }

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

    private function teacherProfileDetails(?User $user = null): array
    {
        $user ??= auth()->user();
        $profile = $user?->relationLoaded('teacherProfile') ? $user->teacherProfile : $user?->teacherProfile()->first();

        return [['label' => 'Full name', 'value' => $user?->name ?: '—'], ['label' => 'Work email', 'value' => $user?->email ?: '—'], ['label' => 'Role', 'value' => $user?->role ? ucfirst($user->role) : '—'], ['label' => 'Designation', 'value' => $profile?->designation ?: '—'], ['label' => 'Employee number', 'value' => $profile?->employee_number ?: '—'], ['label' => 'Joined on', 'value' => $profile?->joined_on?->format('d M Y') ?: '—']];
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

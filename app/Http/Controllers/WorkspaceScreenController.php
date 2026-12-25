<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\AcademicHoliday;
use App\Models\AcademicSection;
use App\Models\AdmissionApplication;
use App\Models\Assignment;
use App\Models\Book;
use App\Models\BookLoan;
use App\Models\Course;
use App\Models\Curriculum;
use App\Models\Exam;
use App\Models\LeaveApplication;
use App\Models\Lesson;
use App\Models\LessonPlan;
use App\Models\MessageDelivery;
use App\Models\Order;
use App\Models\ParentMeeting;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentResult;
use App\Models\StudentTransportAllocation;
use App\Models\SubjectAllocation;
use App\Models\TeacherEmploymentRecord;
use App\Models\TeacherQualification;
use App\Models\Timetable;
use App\Models\User;
use App\Models\WorkspaceRecord;
use App\Services\AdmissionManagementService;
use App\Services\GuardianService;
use App\Services\MarketplaceOrderService;
use App\Services\SchoolAdmin\AuditService;
use App\Support\AdmissionFormConfiguration;
use App\Support\CurrencySymbol;
use App\Support\Money;
use App\Support\Percentage;
use App\Support\SchoolWorkspace;
use App\Support\WorkspaceRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class WorkspaceScreenController extends Controller
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
        private readonly AdmissionFormConfiguration $admissionFormConfiguration,
        private readonly GuardianService $guardians,
        private readonly MarketplaceOrderService $marketplace,

    ) {}

    public function parentScreen(Request $request, string $screen): View|RedirectResponse
    {
        abort_unless(array_key_exists($screen, $this->parentScreensMeta()), 404);

        // Unique listing form: /parent/applications keeps no ?create=1
        // trigger in the URL. "New application" links still carry it;
        // redirect to the clean listing URL (other params preserved)
        // and carry the open-form intent in flash data instead.
        if ($screen === 'applications' && $request->exists('create')) {
            $query = $request->query();
            unset($query['create']);

            return redirect()
                ->route('parent.screen', ['screen' => 'applications', ...$query])
                ->with('open_parent_application_create', true);
        }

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
        $workspace = WorkspaceRegistry::find($role);

        return view('dashboard.screen', [
            'role' => $role,
            'screen' => $screen,
            'currentUserName' => auth()->user()?->name ?? '',
            'workspace' => $workspace,
            'workspaceKey' => $role,
            'user' => request()->user(),
            'initials' => $this->initials(request()->user()->name),
            'workspaces' => WorkspaceRegistry::edunexaWorkspaces(),
            'attention' => [],
            ...WorkspaceRegistry::navigation($workspace, request()),
            'parentScreen' => $screen === 'dashboard' ? null : $this->parentScreensMeta()[$screen] ?? null,
            'parentScreens' => $this->parentScreensMeta(),
            'parentData' => $parentData,
            'linkedStudents' => $linkedStudents,
            'selectedStudentId' => $student?->id,
            'portal' => $this->portalIdentity($student),
            'screenMeta' => $this->screenMeta($role, $screen),
            'screenData' => $this->screenData($role, $screen, $student, $portalData),
        ]);
    }

    /**
     * @return array{initials: string, name: string, school: string, child: array{initials: string}}
     */
    private function portalIdentity(?Student $student): array
    {
        $user = request()->user();
        $school = $student?->school ?: $this->workspace->current();
        $name = $user?->name ?: 'Portal user';

        return [
            'initials' => $this->initials($name),
            'name' => $name,
            'school' => $school->name ?: 'School workspace',
            'child' => ['initials' => $this->initials($student?->full_name ?: $name)],
        ];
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
                ->select(['id', 'user_id', 'school_id', 'branch_id', 'academic_year_id', 'admission_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'blood_group', 'admission_date', 'class_name', 'section', 'roll_number', 'status', 'guardian_name'])
                ->with(['school:id,name', 'branch:id,name', 'academicYear:id,name'])
                ->where('user_id', $user->getAuthIdentifier())
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->orderBy('id')
                ->get();
        }

        $school = $this->workspace->current();

        return $this->guardians->accessibleStudents($school, $user)
            ->select(['id', 'user_id', 'school_id', 'branch_id', 'academic_year_id', 'admission_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'blood_group', 'admission_date', 'class_name', 'section', 'roll_number', 'status', 'guardian_name'])
            ->with(['school:id,name', 'branch:id,name', 'academicYear:id,name'])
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
                ->select(['id', 'student_id', 'attendance_session_id', 'status', 'remarks'])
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
            $attendance = $student->attendanceRecords()->select(['id', 'student_id', 'attendance_date', 'period', 'status', 'remarks'])->whereBetween('attendance_date', [now()->startOfMonth(), now()->endOfMonth()])->get();
        }
        $invoices = $student?->feeInvoices()
            ->select(['id', 'student_id', 'invoice_number', 'due_date', 'total', 'amount_paid', 'status', 'items'])
            ->with(['transactions:id,fee_invoice_id,reference,paid_at,created_at,amount'])
            ->latest('due_date')
            ->limit(50)
            ->get() ?? collect();
        $school = $student?->school ?: $this->workspace->current();
        $present = $attendance->where('status', 'present')->count();
        $absent = $attendance->where('status', 'absent')->count();
        $leave = $attendance->where('status', 'leave')->count();
        $totalAttendance = $present + $absent + $leave;
        $currency = CurrencySymbol::forSchool($school);

        return [
            'student' => $this->studentRecord($student, $school),
            'applications' => auth()->user()?->role === 'parent' ? $this->parentApplicationsData($school, $linkedStudents, $student) : [],
            'attendance' => [
                'month' => now()->format('F Y'), 'present' => (string) $present, 'absent' => (string) $absent, 'leave' => (string) $leave,
                'percentage' => Percentage::format($present, $totalAttendance),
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
            'transport' => $this->parentTransportData($student),
            'leave' => auth()->user()?->role === 'parent' ? $this->parentLeaveData($student) : ['balance' => '—', 'requests' => []],
            'communication' => auth()->user()?->role === 'parent' ? $this->parentCommunicationData($student) : ['notices' => [], 'messages' => [], 'meeting' => ['date' => '—', 'time' => '—', 'teacher' => '—', 'status' => '—']],
            'marketplace' => $this->parentMarketplaceData($school, $currency),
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
            ->where('student_id', $student->getKey());

        return $this->leaveHistory($requests);
    }

    /**
     * @return array{route: string, vehicle: string, driver: string, attendant: string, pickup: string, dropoff: string, status: string, lastUpdated: string, stops: list<array{name: string, time: string, status: string}>}
     */
    private function parentTransportData(?Student $student): array
    {
        $empty = [
            'route' => '—',
            'vehicle' => '—',
            'driver' => '—',
            'attendant' => '—',
            'pickup' => '—',
            'dropoff' => '—',
            'status' => 'No route assigned',
            'lastUpdated' => '—',
            'stops' => [],
        ];

        if (! $student) {
            return $empty;
        }

        $allocation = StudentTransportAllocation::query()
            ->where('school_id', $student->school_id)
            ->where('student_id', $student->getKey())
            ->where('status', StudentTransportAllocation::STATUS_ACTIVE)
            ->with(['transportRoute.vehicle', 'transportRoute.driver', 'transportRoute.stops', 'routeStop'])
            ->latest('starts_on')
            ->latest('id')
            ->first();

        if (! $allocation?->transportRoute) {
            return $empty;
        }

        $route = $allocation->transportRoute;
        $stopTime = static function ($stop): string {
            return collect([$stop->pickup_time, $stop->drop_time])
                ->filter()
                ->map(fn ($time): string => substr((string) $time, 0, 5))
                ->implode(' / ') ?: '—';
        };

        return [
            'route' => $route->name ?: ($route->code ?: '—'),
            'vehicle' => $route->vehicle?->registration_number ?: '—',
            'driver' => $route->driver?->name ?: '—',
            'attendant' => '—',
            'pickup' => $allocation->pickup_address ?: ($allocation->routeStop?->name ?: '—'),
            'dropoff' => $allocation->drop_address ?: ($route->end_point ?: '—'),
            'status' => ucfirst(str_replace('_', ' ', (string) $allocation->status)),
            'lastUpdated' => $allocation->updated_at?->format('d M Y, h:i A') ?: '—',
            'stops' => $route->stops->map(fn ($stop): array => [
                'name' => $stop->name,
                'time' => $stopTime($stop),
                'status' => ucfirst(str_replace('_', ' ', (string) $allocation->status)),
            ])->values()->all(),
        ];
    }

    /**
     * @return array{products: list<array{name: string, detail: string, price: string, tone: string}>, cartCount: string, cartTotal: string, order: string}
     */
    private function parentMarketplaceData(School $school, string $currency): array
    {
        $user = auth()->user();
        if (! $user || $user->role !== 'parent' || ! $school->exists) {
            return ['products' => [], 'cartCount' => '0 items', 'cartTotal' => $currency.'0.00', 'order' => '—'];
        }

        $products = $this->marketplace->availableProducts($school, 8);
        $cart = $this->marketplace->cart($user, $school)->load('items');
        $latestOrder = Order::query()
            ->where('school_id', $school->getKey())
            ->where('buyer_user_id', $user->getKey())
            ->latest('id')
            ->first();

        return [
            'products' => $products->map(fn ($product): array => [
                'name' => $product->name,
                'detail' => $product->category ?: ($product->vendor?->business_name ?: 'School catalogue'),
                'price' => $currency.number_format((float) Money::fromMinor($this->marketplace->priceMinorForSchool($product, $school)), 2),
                'tone' => 'blue',
            ])->all(),
            'cartCount' => (string) $cart->items->sum('quantity').' items',
            'cartTotal' => $currency.number_format((float) Money::fromMinor((int) $cart->items->sum(fn ($item): int => $item->unit_price_minor * $item->quantity)), 2),
            'order' => $latestOrder?->order_number ?: '—',
        ];
    }

    private function leaveHistory(Builder $query): array
    {
        $requests = $query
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
                ->select(['id', 'name', 'detail', 'effective_date', 'status', 'notes', 'created_at'])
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
        $messages = $student && auth()->id()
            ? MessageDelivery::query()
                ->where('school_id', $student->school_id)
                ->where('recipient_user_id', auth()->id())
                ->select(['id', 'communication_message_id', 'status', 'sent_at', 'created_at'])
                ->with(['message:id,subject,sender_id', 'message.sender:id,name,role'])
                ->latest('sent_at')
                ->latest('id')
                ->limit(10)
                ->get()
            : collect();

        return [
            'notices' => $notices->map(fn (WorkspaceRecord $notice): array => [
                'date' => $notice->effective_date?->format('d M Y') ?: $notice->created_at?->format('d M Y'),
                'title' => $notice->name,
                'copy' => $notice->notes ?: $notice->detail ?: 'School announcement',
                'tone' => 'blue',
            ])->all(),
            'messages' => $messages->map(fn (MessageDelivery $delivery): array => [
                'from' => $delivery->message?->sender?->name ?: 'School',
                'role' => $delivery->message?->sender?->role ? Str::headline($delivery->message->sender->role) : 'School communication',
                'subject' => $delivery->message?->subject ?: 'School message',
                'time' => ($delivery->sent_at ?: $delivery->created_at)?->format('d M Y, h:i A') ?: '—',
                'unread' => $delivery->status !== MessageDelivery::STATUS_READ,
            ])->all(),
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
                ->limit(50)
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

        if ($role === 'teacher' && $screen === 'leave') {
            return $this->leaveHistory(LeaveApplication::query()
                ->where('school_id', $this->workspace->current()->getKey())
                ->where('employee_id', auth()->id()));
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
            'results' => $this->resultsData($student), 'library' => $this->studentLibraryData($student),
            'calendar' => $this->calendarData($student), 'notifications' => $this->studentNotifications(),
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

    /**
     * @return array{search: string, summary: list<array<string, mixed>>, books: list<array<string, mixed>>, issued: list<array<string, mixed>>}
     */
    private function studentLibraryData(?Student $student): array
    {
        $empty = ['search' => 'Search by title, author or ISBN', 'summary' => [], 'books' => [], 'issued' => []];

        if (! $student) {
            return $empty;
        }

        $books = Book::query()
            ->where('school_id', $student->school_id)
            ->where('is_active', true)
            ->select(['id', 'school_id', 'title', 'author', 'category', 'is_active'])
            ->withCount('availableCopies')
            ->orderBy('title')
            ->limit(100)
            ->get();
        $loans = BookLoan::query()
            ->where('school_id', $student->school_id)
            ->where('borrower_type', BookLoan::BORROWER_STUDENT)
            ->where('borrower_id', $student->getKey())
            ->whereIn('status', BookLoan::ACTIVE_STATUSES)
            ->select(['id', 'school_id', 'book_copy_id', 'borrower_type', 'borrower_id', 'issued_at', 'due_at', 'status'])
            ->with('book')
            ->latest('issued_at')
            ->limit(50)
            ->get();

        return [
            'search' => 'Search by title, author or ISBN',
            'summary' => [
                ['value' => (string) $books->count(), 'label' => 'Catalogue books'],
                ['value' => (string) $loans->count(), 'label' => 'Issued books'],
            ],
            'books' => $books->map(fn (Book $book): array => [
                'category' => $book->category ?: 'Uncategorised',
                'title' => $book->title,
                'author' => $book->author ?: 'Author not recorded',
                'availability' => $book->available_copies_count > 0 ? 'Available' : 'Checked out',
                'tone' => $book->available_copies_count > 0 ? 'green' : 'orange',
            ])->all(),
            'issued' => $loans->map(fn (BookLoan $loan): array => [
                'title' => $loan->book?->title ?: '—',
                'issued' => $loan->issued_at?->format('d M Y') ?: '—',
                'due' => $loan->due_at?->format('d M Y') ?: '—',
                'status' => Str::headline((string) $loan->status),
            ])->all(),
        ];
    }

    /**
     * @return array{filters: list<string>, notifications: list<array{title: string, copy: string, time: string, unread: bool, tone: string, icon: string}>}
     */
    private function studentNotifications(): array
    {
        $notifications = auth()->user()?->notifications()->latest()->limit(20)->get() ?? collect();

        return [
            'filters' => ['All', 'Unread', 'School', 'Learning'],
            'notifications' => $notifications->map(fn ($notification): array => [
                'title' => (string) data_get($notification->data, 'title', 'Notification'),
                'copy' => (string) data_get($notification->data, 'body', data_get($notification->data, 'message', 'School update')),
                'time' => $notification->created_at?->diffForHumans() ?: '—',
                'unread' => $notification->read_at === null,
                'tone' => (string) data_get($notification->data, 'tone', 'blue'),
                'icon' => (string) data_get($notification->data, 'icon', 'bell'),
            ])->all(),
        ];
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
            ->limit(100)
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
                ->select(['id', 'academic_class_id', 'subject_id'])
                ->with(['academicClass:id,name,academic_year_id', 'subject:id,name'])
                ->get();
            $classTeacherSections = AcademicSection::query()
                ->where('school_id', $school->getKey())
                ->where('class_teacher_id', $user->getKey())
                ->select(['id', 'academic_class_id', 'room'])
                ->with('academicClass:id,name,academic_year_id')
                ->get();
            $classIds = $allocations->pluck('academic_class_id')->merge($classTeacherSections->pluck('academic_class_id'))->unique()->values();
            $classes = AcademicClass::query()->where('school_id', $school->getKey())->whereIn('id', $classIds)->select(['id', 'name', 'academic_year_id'])->with('sections:id,academic_class_id,name')->get()->keyBy('id');
            $classNames = $classes->pluck('name')->filter()->unique()->values();
            $students = $school->students()->select(['id', 'school_id', 'class_name', 'section', 'first_name', 'last_name', 'roll_number', 'status'])->whereIn('class_name', $classNames)->orderBy('class_name')->orderBy('first_name')->get();
            $studentCounts = $students->groupBy('class_name')->map->count();
            $attendanceByStudent = StudentAttendance::query()
                ->whereIn('student_id', $students->pluck('id'))
                ->whereHas('session', fn (Builder $query) => $query->whereDate('session_date', today())->where('session_type', 'student'))
                ->select(['id', 'student_id', 'status'])
                ->latest('id')
                ->get()
                ->keyBy('student_id');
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
            $assignments = Assignment::query()->select(['id', 'school_id', 'academic_class_id', 'title', 'due_at', 'status'])->where('school_id', $school->getKey())->where(function (Builder $query) use ($user): void {
                $query->where('teacher_id', $user->getKey())->orWhere('created_by', $user->getKey());
            })->with('academicClass:id,name')->withCount('submissions')->latest('id')->limit(50)->get();
            $plans = LessonPlan::query()->select(['id', 'school_id', 'academic_class_id', 'subject_id', 'title', 'plan_date', 'status'])->where('school_id', $school->getKey())->where('teacher_id', $user->getKey())->with(['academicClass:id,name', 'subject:id,name'])->whereBetween('plan_date', [now()->startOfWeek(), now()->endOfWeek()])->orderBy('plan_date')->limit(50)->get();
            $qualifications = $user->teacherQualifications()->select(['id', 'teacher_id', 'qualification', 'institution', 'specialization', 'completed_year', 'document_name'])->latest('completed_year')->latest('id')->limit(20)->get();
            $employmentRecords = $user->employmentRecords()->select(['id', 'teacher_id', 'department_id', 'job_title', 'started_on', 'ended_on', 'status'])->with('department:id,name')->latest('started_on')->latest('id')->limit(20)->get();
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
                'attendance' => ['selectedClass' => $classNames->first() ?: '', 'date' => now()->format('d F Y'), 'summary' => $this->teacherAttendanceSummary($attendanceByStudent), 'students' => $students->map(function (Student $student) use ($attendanceByStudent): array {
                    $record = $attendanceByStudent->get($student->getKey());
                    $status = match (strtoupper((string) $record?->status)) {
                        'PRESENT' => 'Present',
                        'LATE' => 'Late',
                        'ABSENT' => 'Absent',
                        'ON_LEAVE' => 'Leave',
                        default => 'Not marked',
                    };

                    return [
                        'name' => $student->full_name,
                        'roll' => $student->roll_number ?: '—',
                        'status' => $status,
                        'tone' => match ($status) {
                            'Present' => 'green',
                            'Absent' => 'red',
                            'Late', 'Leave' => 'orange',
                            default => 'blue',
                        },
                    ];
                })->all()],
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
        } catch (Throwable $e) {
            Log::warning('workspace.teacher_profile_unavailable', ['exception' => $e::class, 'message' => substr($e->getMessage(), 0, 500)]);

            return $empty;
        }
    }

    private function studentRecord(?Student $student, $school): array
    {
        return ['name' => $student?->full_name ?: '—', 'admission' => $student?->admission_number ?: '—', 'class' => $student?->class_name ?: '—', 'section' => $student?->section ?: '—', 'roll' => $student?->roll_number ?: '—', 'academicYear' => $student?->academicYear?->name ?: '—', 'status' => $student?->status ? ucfirst($student->status) : '—', 'dateOfBirth' => optional($student?->date_of_birth)->format('d F Y') ?: '—', 'gender' => $student?->gender ?: '—', 'bloodGroup' => $student?->blood_group ?: '—', 'admissionDate' => optional($student?->admission_date)->format('d F Y') ?: '—', 'school' => $school?->name ?: '—', 'branch' => $student?->branch?->name ?: '—', 'classTeacher' => $this->classTeacherForStudent($student) ?: '—', 'guardian' => $student?->guardian_name ?: '—'];
    }

    private function classTeacherForStudent(?Student $student): ?string
    {
        if (! $student?->class_name || ! $student->section || ! $student->academic_year_id) {
            return null;
        }

        return AcademicSection::query()
            ->where('school_id', $student->school_id)
            ->where('name', $student->section)
            ->whereHas('academicClass', fn (Builder $query) => $query
                ->where('name', $student->class_name)
                ->where('academic_year_id', $student->academic_year_id))
            ->with('classTeacher:id,name')
            ->first()
            ?->classTeacher
            ?->name;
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

    private function teacherAttendanceSummary(Collection $attendance): array
    {
        return [
            ['value' => (string) $attendance->filter(fn ($record): bool => strtoupper((string) $record->status) === 'PRESENT')->count(), 'label' => 'Present', 'tone' => 'green'],
            ['value' => (string) $attendance->filter(fn ($record): bool => strtoupper((string) $record->status) === 'ABSENT')->count(), 'label' => 'Absent', 'tone' => 'danger'],
            ['value' => (string) $attendance->filter(fn ($record): bool => strtoupper((string) $record->status) === 'ON_LEAVE')->count(), 'label' => 'Leave', 'tone' => 'orange'],
        ];
    }

    private function initials(string $name): string
    {
        return Str::of($name)->trim()->explode(' ')->filter()->take(2)->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('') ?: '—';
    }
}

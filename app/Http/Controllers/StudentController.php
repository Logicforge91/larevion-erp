<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BookLoan;
use App\Models\Guardian;
use App\Models\HostelAllocation;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentResult;
use App\Models\StudentTransportAllocation;
use App\Models\SubjectAllocation;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use App\Services\StudentService;
use App\Services\TenantService;
use App\Support\CurrencySymbol;
use App\Support\Percentage;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function index(): View
    {
        return $this->render('list');
    }

    public function create(): View
    {
        return $this->render('create');
    }

    public function guardianIndex(): View
    {
        return $this->render('guardians', [
            'guardians' => $this->guardianRecords($this->workspace->current()),
        ]);
    }

    public function store(Request $request, StudentService $students, AuditService $audit, TenantService $tenantFiles): RedirectResponse
    {
        $school = $this->workspace->current();
        $actor = $request->user();
        abort_unless($school->exists && $actor instanceof User, 422, 'Select an active school workspace before registering a student.');

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'class_name' => [
                'nullable',
                'string',
                'max:50',
                Rule::exists('academic_classes', 'name')->where(fn ($query) => $query->where('school_id', $school->getKey())->where('is_active', true)),
            ],
            'section' => ['nullable', 'string', 'max:30'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_phone' => ['required', 'string', 'max:40'],
            'guardian_email' => ['nullable', 'email', 'max:150'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data['academic_year_id'] = $school->academicYears()->where('is_current', true)->value('id');
        $data['branch_id'] = $school->branches()->where('is_active', true)->value('id');
        $data['admission_date'] = today()->toDateString();
        $photoPath = null;

        try {
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store($tenantFiles->storagePathForSchool($school, 'students/photos'), 'local');
                $data['photo_path'] = $photoPath;
            }

            $student = $students->create($school, $data, $actor);
        } catch (\Throwable $exception) {
            if ($photoPath) {
                Storage::disk('local')->delete($photoPath);
            }

            throw $exception;
        }

        $audit->record($school, 'student.created', Student::class, $student->getKey(), ['admission_number' => $student->admission_number]);

        return redirect()->route('school-admin.students.index')->with('status', 'Student registered successfully.');
    }

    public function show(string $admissionNumber): View
    {
        $student = $this->profile($this->workspace->current(), $admissionNumber);

        return $this->render('profile', [
            'student' => $student,
            'studentManagementData' => $this->studentManagementData($student),
        ]);
    }

    private function render(string $screen, array $extra = []): View
    {
        $school = $this->workspace->current();

        return view('student.index', array_merge([
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'students',

            'students' => $this->students($school),
            'classOptions' => $this->classOptions($school),
            'sectionOptions' => $this->sectionOptions($school),
            'statusOptions' => $school->exists ? $school->students()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status')->map(fn (string $status): string => ucfirst($status))->all() : [],
        ], $extra));
    }

    private function students(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return $school->students()
            ->select(['id', 'admission_number', 'first_name', 'last_name', 'class_name', 'section', 'roll_number', 'status', 'updated_at'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $student): array => [
                'name' => $student->full_name,
                'initials' => $this->initials($student->full_name),
                'admission_number' => $student->admission_number,
                'class_name' => $student->class_name ?: 'Unassigned',
                'class' => trim(($student->class_name ?? '').($student->section ? '-'.$student->section : '')) ?: 'Unassigned',
                'status' => ucfirst($student->status),
                'tone' => $this->statusTone($student->status),
                'roll_number' => (string) ($student->roll_number ?? '—'),
                'updated' => $student->updated_at?->format('d M Y') ?? '—',
            ])->all();
    }

    private function classOptions(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return $school->academicClasses()->where('is_active', true)->orderBy('name')->pluck('name')->all();
    }

    private function guardianRecords(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return Guardian::query()
            ->where('school_id', $school->getKey())
            ->with(['studentLinks.student:id,first_name,last_name,class_name,section'])
            ->orderBy('name')
            ->get()
            ->map(function (Guardian $guardian): array {
                $students = $guardian->studentLinks->map(fn ($link): string => trim(($link->student?->full_name ?? '').' '.($link->relationship ? '('.ucfirst($link->relationship).')' : '')))->filter();
                $groups = $guardian->studentLinks->map(fn ($link): string => trim(($link->student?->class_name ?? '').($link->student?->section ? '-'.$link->student->section : '')))->filter()->unique();

                return [
                    'name' => $guardian->name,
                    'reference' => $guardian->email ?: ($guardian->phone ?: 'No contact recorded'),
                    'group' => $groups->implode(', ') ?: 'Current scope',
                    'students' => $students->implode(', ') ?: 'No linked students',
                    'updated' => $guardian->updated_at?->format('d M Y') ?? '—',
                    'status' => $guardian->user_id ? 'Active' : 'Pending',
                    'tone' => $guardian->user_id ? 'success' : 'warning',
                ];
            })
            ->all();
    }

    private function sectionOptions(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return $school->academicClasses()
            ->with('sections:id,academic_class_id,name')
            ->get()
            ->flatMap(fn ($class) => $class->sections->pluck('name'))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function profile(School $school, string $admissionNumber): array
    {
        $record = $school->exists ? $school->students()->where('admission_number', $admissionNumber)->with('academicYear')->first() : null;

        if (! $record) {
            return $this->emptyProfile($admissionNumber);
        }

        $attendance = $record->attendanceRecords()->select(['status', 'attendance_date'])->get();
        $present = $attendance->whereIn('status', ['present', 'late'])->count();
        $absent = $attendance->where('status', 'absent')->count();
        $late = $attendance->where('status', 'late')->count();
        $totalAttendance = $attendance->count();
        $invoices = $record->feeInvoices()->latest('due_date')->get();
        $outstanding = $invoices->sum(fn ($invoice): float => max((float) $invoice->total - (float) $invoice->amount_paid, 0));
        $allocations = SubjectAllocation::query()
            ->where('school_id', $school->getKey())
            ->whereHas('academicClass', fn ($query) => $query->where('name', $record->class_name))
            ->with(['subject:id,name,maximum_marks', 'teacher:id,name'])
            ->get();
        $publishedResults = StudentResult::query()
            ->where('school_id', $school->getKey())
            ->where('student_id', $record->getKey())
            ->where('status', 'published')
            ->with(['exam:id,name,starts_on', 'items.subject:id,name'])
            ->latest('published_at')
            ->get();
        $latestItemsBySubject = $publishedResults
            ->flatMap(fn (StudentResult $result) => $result->items)
            ->filter(fn ($item): bool => $item->subject !== null)
            ->unique('subject_id')
            ->keyBy('subject_id');
        $primaryAddress = $record->addresses()->where('is_primary', true)->latest('id')->first()
            ?? $record->addresses()->latest('id')->first();
        $documents = $record->documents()->latest('created_at')->get();
        $classHistory = $record->enrollments()->with('academicYear')->get()->map(fn ($enrollment): array => [
            'year' => $enrollment->academicYear?->name ?: '—',
            'class' => trim(($enrollment->class_name ?? '').($enrollment->section ? '-'.$enrollment->section : '')) ?: 'Unassigned',
            'status' => $enrollment->status === 'active' ? 'Current' : ucfirst(str_replace('_', ' ', (string) $enrollment->status)),
        ])->all();
        $latestResult = $publishedResults->first();

        return [
            'id' => $record->getKey(),
            'school_id' => $school->getKey(),
            'first_name' => $record->first_name,
            'last_name' => $record->last_name,
            'name' => $record->full_name,
            'initials' => $this->initials($record->full_name),
            'admission_number' => $record->admission_number,
            'class' => trim(($record->class_name ?? '').($record->section ? '-'.$record->section : '')) ?: 'Unassigned',
            'section' => $record->section ?: '—',
            'roll_number' => (string) ($record->roll_number ?? '—'),
            'academic_year' => $record->academicYear?->name ?? '—',
            'status' => ucfirst($record->status),
            'tone' => $this->statusTone($record->status),
            'date_of_birth' => $this->date($record->date_of_birth),
            'date_of_birth_value' => $record->date_of_birth?->format('Y-m-d') ?: '',
            'gender' => $record->gender ?: '—',
            'blood_group' => $record->blood_group ?: '—',
            'admission_date' => $this->date($record->admission_date),
            'phone' => $record->guardian_phone ?: '—',
            'email' => $record->guardian_email ?: '—',
            'address' => $primaryAddress
                ? collect([$primaryAddress->line_1, $primaryAddress->line_2, $primaryAddress->city, $primaryAddress->region, $primaryAddress->postal_code, $primaryAddress->country])->filter()->implode(', ')
                : data_get($record->metadata, 'address', '—'),
            'attendance' => $totalAttendance > 0 ? round(($present / $totalAttendance) * 100, 1).'%' : '—',
            'attendance_present' => $present,
            'attendance_absent' => $absent,
            'attendance_late' => $late,
            'attendance_total' => $totalAttendance,
            'monthly_attendance' => $attendance->groupBy(fn ($item): string => $item->attendance_date?->format('F') ?: 'Unknown')->map(function ($month, string $name): array {
                $monthTotal = $month->count();
                $monthPresent = $month->whereIn('status', ['present', 'late'])->count();

                return ['month' => $name, 'present' => $monthPresent, 'absent' => $month->where('status', 'absent')->count(), 'rate' => Percentage::format($monthPresent, $monthTotal)];
            })->values()->all(),
            'average' => $latestResult?->percentage !== null
                ? number_format((float) $latestResult->percentage, 1).'%'
                : data_get($record->metadata, 'academic_average', '—'),
            'outstanding' => $this->money($outstanding, $school),
            'rank' => data_get($record->metadata, 'class_rank', '—'),
            'guardians' => $this->guardians($record),
            'classHistory' => $classHistory !== [] ? $classHistory : ($record->academicYear ? [[
                'year' => $record->academicYear->name,
                'class' => trim(($record->class_name ?? '').($record->section ? '-'.$record->section : '')) ?: 'Unassigned',
                'status' => 'Current',
            ]] : []),
            'subjects' => $allocations->map(function (SubjectAllocation $allocation) use ($latestItemsBySubject): array {
                $result = $allocation->subject_id ? $latestItemsBySubject->get($allocation->subject_id) : null;

                return [
                    'name' => $allocation->subject?->name ?? 'Unknown subject',
                    'teacher' => $allocation->teacher?->name ?: '—',
                    'grade' => $result?->grade ?: '—',
                    'score' => $result?->marks !== null ? ((float) $result->marks).' / '.((float) $result->maximum_marks) : '—',
                ];
            })->all(),
            'exams' => $publishedResults->map(fn (StudentResult $result): array => [
                'name' => $result->exam?->name ?: '—',
                'date' => $this->date($result->exam?->starts_on),
                'marks' => $result->total_marks !== null && $result->maximum_marks !== null
                    ? ((float) $result->total_marks).' / '.((float) $result->maximum_marks)
                    : '—',
                'grade' => $result->grade ?: '—',
            ])->all(),
            'invoices' => $invoices->map(fn ($invoice): array => [
                'number' => $invoice->invoice_number,
                'description' => data_get($invoice->items, '0.name', 'Fee invoice'),
                'date' => $this->date($invoice->due_date),
                'amount' => $this->money($invoice->total, $school),
                'status' => ucfirst($invoice->status),
                'tone' => $this->statusTone($invoice->status),
            ])->all(),
            'total_billed' => $this->money($invoices->sum('total'), $school),
            'total_paid' => $this->money($invoices->sum('amount_paid'), $school),
            'documents' => $documents->map(fn ($document): array => [
                'name' => $document->original_name,
                'type' => $document->type,
                'updated' => $document->created_at?->format('d M Y') ?? '—',
                'status' => $document->expires_on?->isPast() ? 'Expired' : 'Uploaded',
                'tone' => $document->expires_on?->isPast() ? 'inactive' : 'information',
            ])->all(),
            'transport' => $this->transportDetails($school, $record),
            'hostel' => $this->hostelDetails($school, $record),
            'library' => $this->libraryDetails($school, $record),
            'activity' => AuditLog::query()->with('user:id,name')->where('school_id', $school->getKey())->where('entity_type', Student::class)->where('entity_id', $record->getKey())->latest()->limit(10)->get()->map(fn (AuditLog $log): array => [
                'date' => $log->created_at?->format('d M Y H:i'),
                'title' => $log->action,
                'copy' => data_get($log->metadata, 'description', 'Student record updated.'),
                'user' => $log->user?->name ?: 'System',
            ])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $student
     * @return array<string, mixed>
     */
    private function studentManagementData(array $student): array
    {
        return [
            'id' => $student['id'] ?? null,
            'schoolId' => $student['school_id'] ?? null,
            'firstName' => $student['first_name'] ?? '',
            'lastName' => $student['last_name'] ?? '',
            'dateOfBirth' => $student['date_of_birth_value'] ?? '',
            'gender' => ($student['gender'] ?? '—') !== '—' ? $student['gender'] : '',
            'bloodGroup' => ($student['blood_group'] ?? '—') !== '—' ? $student['blood_group'] : '',
            'guardianName' => $student['guardians'][0]['name'] ?? '',
            'guardianPhone' => ($student['phone'] ?? '—') !== '—' ? $student['phone'] : '',
            'guardianEmail' => ($student['email'] ?? '—') !== '—' ? $student['email'] : '',
        ];
    }

    /**
     * @return array{route: string, pickup: string, dropoff: string, vehicle: string, status: string}
     */
    private function transportDetails(School $school, Student $student): array
    {
        $allocation = StudentTransportAllocation::query()
            ->where('school_id', $school->getKey())
            ->where('student_id', $student->getKey())
            ->where('status', StudentTransportAllocation::STATUS_ACTIVE)
            ->with(['transportRoute.vehicle', 'routeStop'])
            ->latest('starts_on')
            ->latest('id')
            ->first();

        if (! $allocation) {
            return ['route' => 'Not assigned', 'pickup' => '—', 'dropoff' => '—', 'vehicle' => '—', 'status' => 'Not assigned'];
        }

        return [
            'route' => $allocation->transportRoute?->name ?: ($allocation->transportRoute?->code ?: '—'),
            'pickup' => $allocation->pickup_address ?: ($allocation->routeStop?->name ?: '—'),
            'dropoff' => $allocation->drop_address ?: ($allocation->transportRoute?->end_point ?: '—'),
            'vehicle' => $allocation->transportRoute?->vehicle?->registration_number ?: '—',
            'status' => ucfirst(str_replace('_', ' ', (string) $allocation->status)),
        ];
    }

    /**
     * @return array{status: string, hostel: string, room: string, bed: string}
     */
    private function hostelDetails(School $school, Student $student): array
    {
        $allocation = HostelAllocation::query()
            ->where('school_id', $school->getKey())
            ->where('student_id', $student->getKey())
            ->where('status', HostelAllocation::STATUS_ACTIVE)
            ->with(['hostel', 'room'])
            ->latest('allocated_on')
            ->latest('id')
            ->first();

        if (! $allocation) {
            return ['status' => 'Not allocated', 'hostel' => 'Not allocated', 'room' => '—', 'bed' => '—'];
        }

        return [
            'status' => ucfirst(str_replace('_', ' ', (string) $allocation->status)),
            'hostel' => $allocation->hostel?->name ?: '—',
            'room' => $allocation->room?->room_number ?: '—',
            'bed' => $allocation->bed_label ?: '—',
        ];
    }

    /**
     * @return array{books: list<array{title: string, issued: string, due: string, status: string}>, fines: string}
     */
    private function libraryDetails(School $school, Student $student): array
    {
        $loans = BookLoan::query()
            ->where('school_id', $school->getKey())
            ->where('borrower_type', BookLoan::BORROWER_STUDENT)
            ->where('borrower_id', $student->getKey())
            ->with('book')
            ->latest('issued_at')
            ->get();
        $activeLoans = $loans->whereIn('status', BookLoan::ACTIVE_STATUSES);
        $fine = $loans->sum(fn (BookLoan $loan): float => (float) $loan->fine_outstanding);

        return [
            'books' => $activeLoans->map(fn (BookLoan $loan): array => [
                'title' => $loan->book?->title ?: '—',
                'issued' => $loan->issued_at?->format('d M Y') ?: '—',
                'due' => $loan->due_at?->format('d M Y') ?: '—',
                'status' => ucfirst(str_replace('_', ' ', (string) $loan->status)),
            ])->values()->all(),
            'fines' => $this->money($fine, $school),
        ];
    }

    private function emptyProfile(string $admissionNumber): array
    {
        return [
            'id' => null,
            'school_id' => null,
            'first_name' => '',
            'last_name' => '',
            'name' => 'Student record', 'initials' => '—', 'admission_number' => $admissionNumber,
            'date_of_birth_value' => '',
            'class' => 'Unassigned', 'section' => '—', 'roll_number' => '—', 'academic_year' => '—',
            'status' => 'Unavailable', 'tone' => 'inactive', 'date_of_birth' => '—', 'gender' => '—',
            'blood_group' => '—', 'admission_date' => '—', 'phone' => '—', 'email' => '—', 'address' => '—',
            'attendance' => '—', 'attendance_present' => 0, 'attendance_absent' => 0, 'attendance_late' => 0, 'attendance_total' => 0, 'monthly_attendance' => [],
            'average' => '—', 'outstanding' => '—', 'total_billed' => '—', 'total_paid' => '—', 'rank' => '—', 'guardians' => [],
            'classHistory' => [], 'subjects' => [], 'exams' => [], 'invoices' => [], 'documents' => [],
            'transport' => ['route' => 'Not assigned', 'pickup' => '—', 'dropoff' => '—', 'vehicle' => '—', 'status' => 'Not assigned'],
            'hostel' => ['status' => 'Not allocated', 'hostel' => 'Not allocated', 'room' => '—', 'bed' => '—'],
            'library' => ['books' => [], 'fines' => '—'], 'activity' => [],
        ];
    }

    private function guardians(Student $student): array
    {
        $linkedGuardians = $student->guardians()
            ->with('guardian')
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get()
            ->filter(fn ($link): bool => $link->guardian !== null);

        if ($linkedGuardians->isNotEmpty()) {
            return $linkedGuardians->map(fn ($link): array => [
                'name' => $link->guardian->name,
                'initials' => $this->initials($link->guardian->name),
                'relationship' => $link->relationship ?: 'Guardian',
                'phone' => $link->guardian->phone ?: '—',
                'email' => $link->guardian->email ?: '—',
                'primary' => (bool) $link->is_primary,
            ])->values()->all();
        }

        if (! $student->guardian_name) {
            return [];
        }

        return [[
            'name' => $student->guardian_name,
            'initials' => $this->initials($student->guardian_name),
            'relationship' => 'Guardian',
            'phone' => $student->guardian_phone ?: '—',
            'email' => $student->guardian_email ?: '—',
            'primary' => true,
        ]];
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))->filter()->map(fn (string $part): string => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    }

    private function statusTone(?string $status): string
    {
        return match ($status) {
            'active', 'paid', 'approved', 'present' => 'active',
            'pending', 'partial', 'late' => 'pending',
            'inactive', 'transferred', 'overdue', 'rejected' => 'inactive',
            default => 'information',
        };
    }

    private function date($date): string
    {
        return $date?->format('d F Y') ?? '—';
    }

    private function money(float|int|string|null $amount, School $school): string
    {
        return CurrencySymbol::forSchool($school).number_format((float) $amount, 2);
    }
}

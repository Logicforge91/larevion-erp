<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\SubjectAllocation;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use App\Services\StudentService;
use App\Services\TenantService;
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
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
        return $this->render('profile', ['student' => $this->profile($this->workspace->current(), $admissionNumber)]);
    }

    private function render(string $screen, array $extra = []): View
    {
        $school = $this->workspace->current();

        return view('student.index', array_merge([
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'students',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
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
            return ['A', 'B', 'C'];
        }

        $sections = $school->academicClasses()->with('sections:id,academic_class_id,name')->get()->flatMap(fn ($class) => $class->sections->pluck('name'))->filter()->unique()->sort()->values()->all();

        return $sections ?: ['A', 'B', 'C'];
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
            ->with('subject:id,name,maximum_marks')
            ->get();

        return [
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
            'gender' => $record->gender ?: '—',
            'blood_group' => $record->blood_group ?: '—',
            'admission_date' => $this->date($record->admission_date),
            'phone' => $record->guardian_phone ?: '—',
            'email' => $record->guardian_email ?: '—',
            'address' => data_get($record->metadata, 'address', '—'),
            'attendance' => $totalAttendance > 0 ? round(($present / $totalAttendance) * 100, 1).'%' : '—',
            'attendance_present' => $present,
            'attendance_absent' => $absent,
            'attendance_late' => $late,
            'attendance_total' => $totalAttendance,
            'monthly_attendance' => $attendance->groupBy(fn ($item): string => $item->attendance_date?->format('F') ?: 'Unknown')->map(function ($month, string $name): array {
                $monthTotal = $month->count();
                $monthPresent = $month->whereIn('status', ['present', 'late'])->count();

                return ['month' => $name, 'present' => $monthPresent, 'absent' => $month->where('status', 'absent')->count(), 'rate' => $monthTotal > 0 ? round(($monthPresent / $monthTotal) * 100).'%' : '0%'];
            })->values()->all(),
            'average' => data_get($record->metadata, 'academic_average', '—'),
            'outstanding' => $this->money($outstanding, $school),
            'rank' => data_get($record->metadata, 'class_rank', '—'),
            'guardians' => $this->guardians($record),
            'classHistory' => $record->academicYear ? [[
                'year' => $record->academicYear->name,
                'class' => trim(($record->class_name ?? '').($record->section ? '-'.$record->section : '')) ?: 'Unassigned',
                'status' => 'Current',
            ]] : [],
            'subjects' => $allocations->map(fn (SubjectAllocation $allocation): array => [
                'name' => $allocation->subject?->name ?? 'Unknown subject',
                'teacher' => $allocation->teacher_id ? 'Assigned teacher' : 'Not assigned',
                'grade' => '—',
                'score' => '—',
            ])->all(),
            'exams' => [],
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
            'documents' => collect(data_get($record->metadata, 'documents', []))->map(fn (array $document): array => [
                'name' => $document['name'] ?? 'Document',
                'type' => $document['type'] ?? 'File',
                'updated' => $document['updated'] ?? '—',
                'status' => $document['status'] ?? 'Uploaded',
                'tone' => 'information',
            ])->all(),
            'transport' => ['route' => 'Not assigned', 'pickup' => '—', 'dropoff' => '—', 'vehicle' => '—', 'status' => 'Not assigned'],
            'hostel' => ['status' => 'Not allocated', 'hostel' => 'Not allocated', 'room' => '—', 'bed' => '—'],
            'library' => ['books' => [], 'fines' => $this->money(0, $school)],
            'activity' => AuditLog::query()->where('school_id', $school->getKey())->where('entity_type', Student::class)->where('entity_id', $record->getKey())->latest()->limit(10)->get()->map(fn (AuditLog $log): array => [
                'date' => $log->created_at?->format('d M Y H:i'),
                'title' => $log->action,
                'copy' => 'Record activity',
                'user' => 'System user',
            ])->all(),
        ];
    }

    private function emptyProfile(string $admissionNumber): array
    {
        return [
            'name' => 'Student record', 'initials' => '—', 'admission_number' => $admissionNumber,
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
        return ($school->currency === 'INR' || ! $school->currency ? '₹' : $school->currency.' ').number_format((float) $amount, 2);
    }
}

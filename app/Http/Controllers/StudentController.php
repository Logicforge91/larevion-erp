<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AuditLog;
use App\Models\BookLoan;
use App\Models\Guardian;
use App\Models\HostelAllocation;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\StudentResult;
use App\Models\StudentTransportAllocation;
use App\Models\SubjectAllocation;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\CustomFieldService;
use App\Services\ExaminationService;
use App\Services\GuardianService;
use App\Services\ReportCardPdfService;
use App\Services\SchoolAdmin\AuditService;
use App\Services\StudentService;
use App\Services\TenantService;
use App\Support\CurrencySymbol;
use App\Support\Percentage;
use App\Support\SchoolWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $school = $this->workspace->current();

        return $this->render('guardians', [
            'guardians' => $this->guardianRecords($school),
            'guardianStudents' => $this->guardianStudents($school),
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
            'custom_fields' => ['sometimes', 'array'],
        ] + app(CustomFieldService::class)->validationRules(app(CustomFieldService::class)->definitions($school, 'student')));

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

        $audit->record($school, 'student.created', Student::class, $student->getKey(), ['admission_number' => $student->getAttribute('admission_number')]);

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

    public function storeGuardian(Request $request, string $admissionNumber, GuardianService $guardians, AuditService $audit): RedirectResponse
    {
        $school = $this->workspace->current();
        $student = $this->studentRecord($school, $admissionNumber);
        $link = $guardians->attach($school, $student, $this->guardianData($request));
        $audit->record($school, 'student.guardian.attached', StudentGuardian::class, $link->getKey(), [
            'student_id' => $student->getKey(),
            'guardian_id' => $link->getAttribute('guardian_id'),
        ]);

        return redirect()->route('school-admin.students.show', ['admissionNumber' => $student->getAttribute('admission_number')])->with('status', 'Guardian added successfully.');
    }

    public function updateGuardian(Request $request, string $admissionNumber, int $guardian, GuardianService $guardians, AuditService $audit): RedirectResponse
    {
        $school = $this->workspace->current();
        $student = $this->studentRecord($school, $admissionNumber);
        $data = $this->guardianData($request);
        $link = $guardian > 0 ? StudentGuardian::query()
            ->where('student_id', $student->getKey())
            ->whereKey($guardian)
            ->with('guardian')
            ->firstOrFail() : null;

        if ($link instanceof StudentGuardian) {
            $link = $guardians->update($school, $student, $link, $data);
        } else {
            $link = $guardians->attach($school, $student, $data);
        }

        $audit->record($school, 'student.guardian.updated', StudentGuardian::class, $link->getKey(), [
            'student_id' => $student->getKey(),
            'guardian_id' => $link->getAttribute('guardian_id'),
        ]);

        return redirect()->route('school-admin.students.show', ['admissionNumber' => $student->getAttribute('admission_number')])->with('status', 'Guardian updated successfully.');
    }

    public function downloadReportCard(string $admissionNumber, ExaminationService $examinations, ReportCardPdfService $pdf): Response
    {
        $school = $this->workspace->current();
        $student = $this->studentRecord($school, $admissionNumber);
        $reportCard = $examinations->studentReportCards($school, $student->getKey(), false)->first();
        abort_unless($reportCard instanceof ReportCard, 404, 'No published report card is available for this student.');
        $exam = $reportCard->getRelationValue('exam');
        $filename = str($student->getAttribute('admission_number').'-'.data_get($exam, 'name'))->slug('-').'-report-card.pdf';

        return response($pdf->render($reportCard), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function showResult(string $admissionNumber, int $result): View
    {
        $school = $this->workspace->current();
        $student = $this->studentRecord($school, $admissionNumber);
        $record = StudentResult::query()
            ->where('school_id', $school->getKey())
            ->where('student_id', $student->getKey())
            ->where('status', 'published')
            ->with(['exam', 'items.subject'])
            ->findOrFail($result);

        return view('student.report', [
            'school' => $school,
            'activeSidebarKey' => 'students',
            'student' => $student,
            'result' => $record,
        ]);
    }

    public function previewDocument(string $admissionNumber, int $document): StreamedResponse
    {
        $school = $this->workspace->current();
        $student = $this->studentRecord($school, $admissionNumber);
        $record = $student->documents()->findOrFail($document);
        $disk = (string) $record->getAttribute('disk');
        $path = (string) $record->getAttribute('path');
        $originalName = (string) $record->getAttribute('original_name');
        $mimeType = $record->getAttribute('mime_type');
        abort_unless(Storage::disk($disk)->exists($path), 404, 'The document file is no longer available.');
        $stream = Storage::disk($disk)->readStream($path);
        abort_unless(is_resource($stream), 404, 'The document file could not be opened.');
        $filename = str_replace('"', '', basename($originalName));

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $mimeType ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportActivity(string $admissionNumber): StreamedResponse
    {
        $school = $this->workspace->current();
        $student = $this->studentRecord($school, $admissionNumber);
        $filename = str($student->getAttribute('admission_number').'-activity')->slug('-').'.csv';

        return response()->streamDownload(function () use ($school, $student): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, ['Date', 'Action', 'Description', 'User']);

            AuditLog::query()
                ->with('user:id,name')
                ->where('school_id', $school->getKey())
                ->where('entity_type', Student::class)
                ->where('entity_id', $student->getKey())
                ->orderBy('id')
                ->cursor()
                ->each(function (mixed $log) use ($handle): void {
                    $createdAt = data_get($log, 'created_at');
                    fputcsv($handle, [
                        $createdAt instanceof \DateTimeInterface ? $createdAt->format('Y-m-d H:i:s') : '',
                        data_get($log, 'action'),
                        data_get(data_get($log, 'metadata'), 'description', 'Student record updated.'),
                        data_get($log, 'user.name', 'System') ?: 'System',
                    ]);
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function timetable(string $admissionNumber): View
    {
        $school = $this->workspace->current();
        $student = $this->studentRecord($school, $admissionNumber);
        $year = $this->workspace->academicYear($school);
        $className = $student->getAttribute('class_name');
        $sectionName = $student->getAttribute('section');
        $class = $year ? AcademicClass::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())->where('name', $className)->first() : null;
        $section = $class && $sectionName ? AcademicSection::query()->where('school_id', $school->getKey())->where('academic_class_id', $class->getKey())->where('name', $sectionName)->first() : null;
        $branchId = $this->workspace->selectedBranchId($school);
        $selectedTimetable = $year ? Timetable::query()
            ->where('school_id', $school->getKey())
            ->where('academic_year_id', $year->getKey())
            ->where('status', 'published')
            ->where(function ($query) use ($branchId): void {
                $query->whereNull('branch_id');
                if ($branchId) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->latest('published_at')
            ->latest('id')
            ->first() : null;
        $entries = $selectedTimetable && $class ? TimetableEntry::query()
            ->where('timetable_id', $selectedTimetable->getKey())
            ->where('academic_class_id', $class->getKey())
            ->when($section, fn ($query) => $query->where('section_id', $section->getKey()))
            ->with(['period', 'subject', 'teacher:id,name', 'classroom'])
            ->get()
            ->sortBy(function (TimetableEntry $entry): string {
                $period = $entry->getRelationValue('period');

                return str_pad((string) $entry->getAttribute('day_of_week'), 2, '0', STR_PAD_LEFT).str_pad((string) data_get($period, 'period_number', 999), 3, '0', STR_PAD_LEFT);
            })
            ->values() : collect();

        return view('student.timetable', [
            'school' => $school,
            'activeSidebarKey' => 'students',
            'student' => $student,
            'academicYear' => $year,
            'timetable' => $selectedTimetable,
            'entries' => $entries,
        ]);
    }

    private function studentRecord(School $school, string $admissionNumber): Student
    {
        abort_unless($school->exists, 409, 'Select an active school workspace first.');

        return Student::query()->where('school_id', $school->getKey())->where('admission_number', $admissionNumber)->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function guardianData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'relationship' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'national_id' => ['nullable', 'string', 'max:80'],
        ]);

        return $data + [
            'is_primary' => $request->boolean('is_primary'),
            'authorized_for_portal' => false,
            'receives_academic_notices' => true,
            'receives_financial_notices' => false,
        ];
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
            'customFieldDefinitions' => $school->exists ? app(CustomFieldService::class)->definitions($school, 'student') : collect(),
            'statusOptions' => $school->exists ? $school->students()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status')->map(fn (string $status): string => ucfirst($status))->all() : [],
        ], $extra));
    }

    private function students(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return Student::query()
            ->where('school_id', $school->getKey())
            ->select(['id', 'admission_number', 'first_name', 'last_name', 'class_name', 'section', 'roll_number', 'status', 'updated_at'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $student): array => [
                'name' => $student->full_name,
                'initials' => $this->initials($student->full_name),
                'admission_number' => $student->getAttribute('admission_number'),
                'class_name' => $student->getAttribute('class_name') ?: 'Unassigned',
                'class' => trim(($student->getAttribute('class_name') ?? '').($student->getAttribute('section') ? '-'.$student->getAttribute('section') : '')) ?: 'Unassigned',
                'status' => ucfirst((string) $student->getAttribute('status')),
                'tone' => $this->statusTone((string) $student->getAttribute('status')),
                'roll_number' => (string) ($student->getAttribute('roll_number') ?? '—'),
                'updated' => $student->getAttribute('updated_at')?->format('d M Y') ?? '—',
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
                    'id' => $guardian->getKey(),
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

    private function guardianStudents(School $school): Collection
    {
        if (! $school->exists) {
            return collect();
        }

        return Student::query()
            ->where('school_id', $school->getKey())
            ->select(['id', 'admission_number', 'first_name', 'last_name', 'class_name', 'section'])
            ->whereIn('status', ['active', 'pending'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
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
                'id' => $result->getKey(),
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
                'id' => $document->getKey(),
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
            'admissionNumber' => $student['admission_number'] ?? '',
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
            ->with(['book', 'copy'])
            ->latest('issued_at')
            ->get();
        $activeLoans = $loans->whereIn('status', BookLoan::ACTIVE_STATUSES);
        $fine = $loans->sum(fn (BookLoan $loan): float => (float) $loan->fine_outstanding);

        return [
            'books' => $activeLoans->map(fn (BookLoan $loan): array => [
                'id' => $loan->getKey(),
                'title' => $loan->book?->title ?: '—',
                'accession' => $loan->copy?->accession_number ?: '—',
                'issued' => $loan->issued_at?->format('d M Y') ?: '—',
                'due' => $loan->due_at?->format('d M Y') ?: '—',
                'status' => ucfirst(str_replace('_', ' ', (string) $loan->status)),
                'fine' => $this->money((float) $loan->fine_outstanding, $school),
                'notes' => $loan->notes ?: 'No loan notes recorded.',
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
        $linkedGuardians = StudentGuardian::query()
            ->where('student_id', $student->getKey())
            ->with('guardian')
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get()
            ->filter(fn (mixed $link): bool => data_get($link, 'guardian') instanceof Guardian);

        if ($linkedGuardians->isNotEmpty()) {
            return $linkedGuardians->map(function (mixed $link): array {
                $guardian = data_get($link, 'guardian');
                abort_unless($guardian instanceof Guardian, 404, 'Guardian record not found.');

                return [
                    'id' => data_get($link, 'id'),
                    'name' => $guardian->getAttribute('name'),
                    'initials' => $this->initials((string) $guardian->getAttribute('name')),
                    'relationship' => data_get($link, 'relationship') ?: 'Guardian',
                    'phone' => $guardian->getAttribute('phone') ?: '—',
                    'email' => $guardian->getAttribute('email') ?: '—',
                    'primary' => (bool) data_get($link, 'is_primary'),
                ];
            })->values()->all();
        }

        if (! $student->guardian_name) {
            return [];
        }

        return [[
            'id' => null,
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

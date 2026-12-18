<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SchoolAdmin\StudentManagementRequest;
use App\Http\Resources\StudentResource;
use App\Jobs\ExportStudentsJob;
use App\Jobs\ImportStudentsJob;
use App\Models\FileAccessLog;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Services\BackgroundTaskService;
use App\Services\CertificateService;
use App\Services\FileStorageService;
use App\Services\GuardianService;
use App\Services\IdCardService;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use App\Services\StudentEnrollmentService;
use App\Services\StudentImportService;
use App\Services\StudentPromotionService;
use App\Services\StudentService;
use App\Services\StudentTransferService;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StudentManagementController extends Controller
{
    use RespondsWithApi;

    public function index(Request $request, TenantContext $context, PermissionService $permissions, GuardianService $guardians): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = $school->students()->with(['profile', 'guardians.guardian'])->withCount('enrollments');
        if ($request->user()->role === 'parent') {
            $query = $guardians->accessibleStudents($school, $request->user())->with(['profile', 'guardians.guardian'])->withCount('enrollments');
        } elseif ($request->user()->role === 'student' || $request->user()->role === 'teacher') {
            $permissions->restrictStudentQuery($query, $request->user(), $school->id);
        } else {
            $branchIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::index / students view', 'branch');
            if ($branchIds !== null) {
                $query->whereIn('branch_id', $branchIds);
            }
            $resourceIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::index / students view', 'resource');
            if ($resourceIds !== null) {
                $query->whereIn('id', $resourceIds);
            }
            $classIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::index / students view', 'class');
            if ($classIds !== null) {
                $classNames = DB::table('academic_classes')->where('school_id', $school->id)->whereIn('id', $classIds)->pluck('name');
                $query->whereIn('class_name', $classNames);
            }
        }
        foreach (['branch_id', 'academic_year_id', 'class_name', 'section', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        if ($search = $request->string('search')->trim()->value()) {
            $query->where(fn ($studentQuery) => $studentQuery->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%")->orWhere('admission_number', 'like', "%{$search}%"));
        }

        return response()->json(StudentResource::collection($query->orderBy('last_name')->orderBy('first_name')->paginate($this->perPage($request))));
    }

    public function store(StudentManagementRequest $request, TenantContext $context, StudentService $students, PermissionService $permissions, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $candidate = new Student($request->validated() + ['school_id' => $school->id]);
        Gate::authorize('create', $candidate);
        $student = $students->create($school, $request->validated(), $request->user());
        $audit->record($school, 'student.created', Student::class, $student->id, ['admission_number' => $student->admission_number]);

        return response()->json(['data' => new StudentResource($student)], 201);
    }

    public function show(Request $request, string $id, TenantContext $context): StudentResource
    {
        $school = $this->school($request, $context);
        $student = $school->students()->with(['profile', 'guardians.guardian', 'enrollments', 'promotions', 'addresses'])->findOrFail($id);
        Gate::authorize('view', $student);

        return new StudentResource($student);
    }

    public function update(StudentManagementRequest $request, string $id, TenantContext $context, StudentService $students, PermissionService $permissions, AuditService $audit): StudentResource
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        Gate::authorize('update', $student);
        $updated = $students->update($school, $student, $request->validated(), $request->user());
        $audit->record($school, 'student.updated', Student::class, $updated->id, ['changed' => array_keys($updated->getChanges())]);

        return new StudentResource($updated);
    }

    public function guardians(Request $request, string $id, TenantContext $context, GuardianService $guardians): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $this->authorizedStudent($request, $school, $id);

        return response()->json(['data' => ['guardians' => $guardians->forStudent($school, $student), 'siblings' => $guardians->siblings($school, $student, $request->user())]]);
    }

    public function attachGuardian(Request $request, string $id, TenantContext $context, GuardianService $guardians, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::attachGuardian / students update', $student, 'branch'), 403);
        $data = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)->where('role', 'parent')],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'national_id' => ['nullable', 'string', 'max:80'],
            'relationship' => ['nullable', 'string', 'max:80'],
            'is_primary' => ['sometimes', 'boolean'],
            'authorized_for_portal' => ['sometimes', 'boolean'],
            'receives_academic_notices' => ['sometimes', 'boolean'],
            'receives_financial_notices' => ['sometimes', 'boolean'],
        ]);
        $link = $guardians->attach($school, $student, $data);

        return response()->json(['data' => $link], 201);
    }

    public function enrollments(Request $request, string $id, TenantContext $context, StudentEnrollmentService $enrollments): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $this->authorizedStudent($request, $school, $id);

        return response()->json(['data' => $enrollments->history($school, $student)]);
    }

    public function createEnrollment(Request $request, string $id, TenantContext $context, StudentEnrollmentService $enrollments, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::createEnrollment / students update', $student, 'branch'), 403);
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'class_name' => ['required', 'string', 'max:80'],
            'section' => ['nullable', 'string', 'max:30'],
        ]);
        $enrollment = $enrollments->changePlacement($school, $student, $data, $request->user());

        return response()->json(['data' => $enrollment], 201);
    }

    public function documents(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $this->authorizedStudent($request, $school, $id);

        return response()->json(['data' => $student->documents()->get(['id', 'type', 'original_name', 'mime_type', 'size', 'expires_on', 'created_at'])]);
    }

    public function uploadDocuments(Request $request, string $id, TenantContext $context, PermissionService $permissions, FileStorageService $files): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::uploadDocuments / students update', $student, 'branch'), 403);
        $data = $request->validate([
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*.type' => ['required', 'string', 'max:80', 'alpha_dash'],
            'documents.*.file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.*.expires_on' => ['nullable', 'date'],
        ]);
        $records = [];
        foreach ($data['documents'] as $item) {
            $records[] = $files->storeLegacyStudentDocument($school, $student, $item['file'], $item, $request->user());
        }

        return response()->json(['data' => collect($records)->map(fn (StudentDocument $document) => $document->only(['id', 'type', 'original_name', 'mime_type', 'size', 'expires_on']))], 201);
    }

    public function downloadDocument(Request $request, string $id, string $document, TenantContext $context): StreamedResponse
    {
        $school = $this->school($request, $context);
        $student = $this->authorizedStudent($request, $school, $id);
        $record = $student->documents()->findOrFail($document);
        abort_unless(Storage::disk($record->disk)->exists($record->path), 404);
        DB::table('file_access_logs')->insert([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->id,
            'document_id' => DB::table('documents')->where('legacy_student_document_id', $record->id)->value('id'),
            'actor_id' => $request->user()->id,
            'action' => 'download',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);

        return Storage::disk($record->disk)->download($record->path, $record->original_name);
    }

    public function idCard(Request $request, string $id, TenantContext $context, IdCardService $idCards): StreamedResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        Gate::authorize('view', $student);
        $path = $idCards->generate($school, [$student], $request->user());
        FileAccessLog::query()->create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->id,
            'actor_id' => $request->user()->id,
            'action' => 'id_card_download',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);

        return response()->stream(static function () use ($path): void {
            $stream = Storage::disk('local')->readStream($path);
            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="student-'.$student->admission_number.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function transfer(Request $request, string $id, TenantContext $context, StudentTransferService $transfers, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::transfer / students update', $student, 'branch'), 403);
        $data = $request->validate([
            'to_school_id' => ['nullable', 'integer', Rule::exists('schools', 'id')->where('tenant_id', $school->tenant_id)],
            'to_branch_id' => ['nullable', 'integer'],
            'to_academic_year_id' => ['nullable', 'integer'],
            'to_class_name' => ['nullable', 'string', 'max:80'],
            'to_section' => ['nullable', 'string', 'max:30'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $transfer = $transfers->request($school, $student, $data, $request->user());

        return response()->json(['data' => $transfer], 201);
    }

    public function approveTransfer(Request $request, string $id, TenantContext $context, StudentTransferService $transfers, PermissionService $permissions): StudentResource
    {
        $school = $this->school($request, $context);
        $transfer = $school->students()->findOrFail($id)->transfers()->findOrFail($request->route('transfer'));
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::approveTransfer / students update', $student, 'branch'), 403);

        return new StudentResource($transfers->approve($school, $transfer, $request->user()));
    }

    public function transferCertificate(Request $request, string $id, string $transfer, TenantContext $context, StudentTransferService $transfers, CertificateService $certificates, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::transferCertificate / certificates generate', $student, 'branch'), 403);
        $transferRecord = $student->transfers()->findOrFail($transfer);
        $data = $request->validate([
            'template_id' => ['nullable', 'integer', Rule::exists('document_templates', 'id')->where('school_id', $school->id)->where('type', 'certificate')->where('status', 'active')],
        ]);
        $certificate = $transfers->generateTransferCertificate($school, $transferRecord, $request->user(), $certificates, $data['template_id'] ?? null);
        $result = $certificate->only(['id', 'certificate_type', 'certificate_number', 'status', 'issued_on']);
        if ($certificate->wasRecentlyCreated) {
            $result['verification_code'] = $certificate->getAttribute('verification_code');
            $result['verification_url'] = route('api.certificates.verify', ['code' => $result['verification_code']]);
        }

        return response()->json(['data' => $result], $certificate->wasRecentlyCreated ? 201 : 200);
    }

    public function withdraw(Request $request, string $id, TenantContext $context, StudentService $students, PermissionService $permissions, AuditService $audit): StudentResource
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::withdraw / students archive', $student, 'branch'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $withdrawn = $students->archive($school, $student, $request->user(), $data['reason']);
        $audit->record($school, 'student.withdrawn', Student::class, $student->id, ['reason' => $data['reason']]);

        return new StudentResource($withdrawn);
    }

    public function previewPromotion(Request $request, TenantContext $context, StudentPromotionService $promotions, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['from_academic_year_id' => ['required', 'integer'], 'to_academic_year_id' => ['required', 'integer', 'different:from_academic_year_id']]);

        $preview = $promotions->preview($school, $data['from_academic_year_id'], $data['to_academic_year_id']);
        $branchIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::previewPromotion / students update', 'branch');
        if ($branchIds !== null) {
            $preview = array_values(array_filter($preview, fn (array $student): bool => in_array($student['branch_id'], $branchIds, true)));
        }

        return response()->json(['data' => $preview]);
    }

    public function executePromotion(Request $request, TenantContext $context, StudentPromotionService $promotions, AuditService $audit, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'to_academic_year_id' => ['required', 'integer'],
            'students' => ['required', 'array', 'min:1', 'max:500'],
            'students.*.student_id' => ['required', 'integer'],
            'students.*.decision' => ['required', Rule::in(['promote', 'detain', 'alumni'])],
            'students.*.to_class' => ['nullable', 'string', 'max:80'],
            'students.*.to_section' => ['nullable', 'string', 'max:30'],
        ]);
        foreach ($data['students'] as $item) {
            $student = $school->students()->findOrFail($item['student_id']);
            abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::executePromotion / students update', $student, 'branch'), 403, 'Permission denied for one or more students in this promotion.');
        }
        $results = $promotions->execute($school, $data['students'], $data['to_academic_year_id'], $request->user());
        $audit->record($school, 'students.promotion.executed', null, null, ['count' => count($results)]);

        return response()->json(['data' => StudentResource::collection($results)]);
    }

    public function import(Request $request, TenantContext $context, StudentService $students, StudentImportService $imports, PermissionService $permissions, SubscriptionService $subscriptions): JsonResponse
    {
        $school = $this->school($request, $context);
        abort_unless($permissions->allowsForAction($request->user(), __CLASS__.'::import / students create'), 403);
        $data = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'extensions:csv,txt,xlsx', 'max:10240']]);
        try {
            $import = $imports->read($data['file']);
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }
        $headers = $import['headers'];
        $requiredHeaders = ['first_name', 'last_name', 'date_of_birth', 'class_name', 'academic_year_id', 'branch_id'];
        $allowedHeaders = ['first_name', 'last_name', 'date_of_birth', 'gender', 'blood_group', 'admission_date', 'class_name', 'section', 'academic_year_id', 'branch_id', 'guardian_name', 'guardian_phone', 'guardian_email'];
        if (array_diff($requiredHeaders, $headers) !== [] || array_diff($headers, $allowedHeaders) !== []) {
            throw ValidationException::withMessages([
                'file' => 'The import columns must include: '.implode(', ', $requiredHeaders).'. Optional columns are: '.implode(', ', array_diff($allowedHeaders, $requiredHeaders)).'.',
            ]);
        }
        if (! app()->environment('testing') && config('queue.default') !== 'sync') {
            $task = app(BackgroundTaskService::class)->create('students_import', $request->user(), $school->tenant_id, $school->getKey(), count($import['rows']));
            ImportStudentsJob::dispatch($school->getKey(), $import['rows'], $request->user()->getKey(), $task->getKey(), $school->tenant_id)->afterCommit();

            return response()->json(['data' => ['task_id' => $task->getKey(), 'status_url' => route('api.v1.background-tasks.show', ['task' => $task->getKey()])]], 202);
        }

        $created = 0;
        $errors = [];
        foreach ($import['rows'] as $index => $item) {
            $rowNumber = $index + 2;
            try {
                $validated = validator($item, [
                    'first_name' => ['required', 'string', 'max:100'],
                    'last_name' => ['required', 'string', 'max:100'],
                    'date_of_birth' => ['nullable', 'date', 'before:today'],
                    'gender' => ['nullable', 'string', 'max:30'],
                    'blood_group' => ['nullable', 'string', 'max:10'],
                    'admission_date' => ['nullable', 'date'],
                    'class_name' => ['required', 'string', 'max:80'],
                    'section' => ['nullable', 'string', 'max:30'],
                    'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
                    'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
                    'guardian_name' => ['nullable', 'string', 'max:150'],
                    'guardian_phone' => ['nullable', 'string', 'max:40'],
                    'guardian_email' => ['nullable', 'email', 'max:150'],
                ])->validate();
                $candidate = new Student($validated + ['school_id' => $school->id]);
                abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::import / students create', $candidate, 'branch'), 403, 'Import contains a branch outside your permitted scope.');
                $tenant = $context->get();
                $subscriptions->assertWithinLimit($tenant, 'students', DB::table('students')->whereIn('school_id', $tenant->schools()->pluck('id'))->count());
                $students->create($school, $validated, $request->user());
                $created++;
            } catch (Throwable $exception) {
                $errors[] = ['row' => $rowNumber, 'message' => $exception instanceof ValidationException ? $exception->getMessage() : 'Row could not be imported.'];
            }
        }

        return response()->json(['data' => ['created' => $created, 'errors' => $errors]], $errors === [] ? 201 : 207);
    }

    public function export(Request $request, TenantContext $context, GuardianService $guardians): JsonResponse|StreamedResponse
    {
        $school = $this->school($request, $context);
        $query = $school->students()->orderBy('id');
        if ($request->user()->role === 'parent') {
            $query = $guardians->accessibleStudents($school, $request->user())->orderBy('id');
        } else {
            $permissions = app(PermissionService::class);
            $branchIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::export / students export', 'branch');
            if ($branchIds !== null) {
                $query->whereIn('branch_id', $branchIds);
            }
            $resourceIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::export / students export', 'resource');
            if ($resourceIds !== null) {
                $query->whereIn('id', $resourceIds);
            }
            $classIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::export / students export', 'class');
            if ($classIds !== null) {
                $query->whereIn('class_name', DB::table('academic_classes')->where('school_id', $school->id)->whereIn('id', $classIds)->pluck('name'));
            }
        }
        if (! app()->environment('testing') && config('queue.default') !== 'sync') {
            $task = app(BackgroundTaskService::class)->create('students_export', $request->user(), $school->tenant_id, $school->getKey(), $query->count());
            $branchIds = $request->user()->role === 'parent' ? null : app(PermissionService::class)->scopeIdsForAction($request->user(), __CLASS__.'::export / students export', 'branch');
            $resourceIds = $request->user()->role === 'parent'
                ? $query->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all()
                : app(PermissionService::class)->scopeIdsForAction($request->user(), __CLASS__.'::export / students export', 'resource');
            $classIds = $request->user()->role === 'parent' ? null : app(PermissionService::class)->scopeIdsForAction($request->user(), __CLASS__.'::export / students export', 'class');
            ExportStudentsJob::dispatch($school->getKey(), $branchIds, $resourceIds, $classIds, $request->user()->getKey(), $task->getKey(), $school->tenant_id)->afterCommit();

            return response()->json(['data' => ['task_id' => $task->getKey(), 'status_url' => route('api.v1.background-tasks.show', ['task' => $task->getKey()])]], 202);
        }

        $filename = 'students-'.$school->id.'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['admission_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'class_name', 'section', 'roll_number', 'status']);
            foreach ($query->lazyById(500) as $student) {
                fputcsv($output, [$student->admission_number, $student->first_name, $student->last_name, $student->date_of_birth?->toDateString(), $student->gender, $student->class_name, $student->section, $student->roll_number, $student->status]);
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function medical(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        Gate::authorize('viewMedical', $student);
        $record = $student->medicalRecords()->latest()->first();

        return response()->json(['data' => $record]);
    }

    public function updateMedical(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        Gate::authorize('manageMedical', $student);
        $data = $request->validate([
            'conditions' => ['nullable', 'string', 'max:5000'],
            'allergies' => ['nullable', 'string', 'max:5000'],
            'medications' => ['nullable', 'string', 'max:5000'],
            'emergency_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $record = $student->medicalRecords()->create($data + ['school_id' => $school->id, 'recorded_by' => $request->user()->id]);

        return response()->json(['data' => $record], 201);
    }

    private function authorizedStudent(Request $request, School $school, string $id): Student
    {
        $student = $school->students()->findOrFail($id);
        Gate::authorize('view', $student);

        return $student;
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        $user = $request->user();
        if ($user->school_id) {
            return $tenant->schools()->whereKey($user->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage students.');

        return $tenant->schools()->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request, 25, 100, 10);
    }
}

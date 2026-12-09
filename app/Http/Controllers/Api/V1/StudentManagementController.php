<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SchoolAdmin\StudentManagementRequest;
use App\Http\Resources\StudentResource;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Services\GuardianService;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use App\Services\StudentEnrollmentService;
use App\Services\StudentPromotionService;
use App\Services\StudentService;
use App\Services\StudentTransferService;
use App\Services\SubscriptionService;
use App\Services\TenantService;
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
    public function index(Request $request, TenantContext $context, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = $school->students()->with(['profile', 'guardians.guardian'])->withCount('enrollments');
        if ($request->user()->role === 'parent') {
            $query->whereHas('guardians', fn ($guardianQuery) => $guardianQuery->where('authorized_for_portal', true)->whereHas('guardian', fn ($userQuery) => $userQuery->where('user_id', $request->user()->id)));
        } else {
            $branchIds = $permissions->scopeIds($request->user(), 'students.view', 'branch');
            if ($branchIds !== null) {
                $query->whereIn('branch_id', $branchIds);
            }
            $resourceIds = $permissions->scopeIds($request->user(), 'students.view', 'resource');
            if ($resourceIds !== null) {
                $query->whereIn('id', $resourceIds);
            }
            $classIds = $permissions->scopeIds($request->user(), 'students.view', 'class');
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
        $student = $school->students()->with(['profile', 'guardians.guardian', 'enrollments', 'addresses'])->findOrFail($id);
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
        abort_unless($permissions->allowsResource($request->user(), 'students.update', $student, 'branch'), 403);
        $data = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)],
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
        abort_unless($permissions->allowsResource($request->user(), 'students.update', $student, 'branch'), 403);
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

    public function uploadDocuments(Request $request, string $id, TenantContext $context, PermissionService $permissions, TenantService $tenantFiles): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResource($request->user(), 'students.update', $student, 'branch'), 403);
        $data = $request->validate([
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*.type' => ['required', 'string', 'max:80', 'alpha_dash'],
            'documents.*.file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.*.expires_on' => ['nullable', 'date'],
        ]);
        $storedPaths = [];
        try {
            $records = DB::transaction(function () use ($data, $school, $student, $request, $tenantFiles, &$storedPaths): array {
                $records = [];
                foreach ($data['documents'] as $item) {
                    $file = $item['file'];
                    $path = $file->store($tenantFiles->storagePathForSchool($school, 'students/'.$student->id), 'local');
                    $storedPaths[] = $path;
                    $records[] = $student->documents()->create([
                        'school_id' => $school->id,
                        'uploaded_by' => $request->user()->id,
                        'type' => $item['type'],
                        'disk' => 'local',
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize(),
                        'expires_on' => $item['expires_on'] ?? null,
                    ]);
                }

                return $records;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return response()->json(['data' => collect($records)->map(fn (StudentDocument $document) => $document->only(['id', 'type', 'original_name', 'mime_type', 'size', 'expires_on']))], 201);
    }

    public function downloadDocument(Request $request, string $id, string $document, TenantContext $context): StreamedResponse
    {
        $school = $this->school($request, $context);
        $student = $this->authorizedStudent($request, $school, $id);
        $record = $student->documents()->findOrFail($document);
        abort_unless(Storage::disk($record->disk)->exists($record->path), 404);

        return Storage::disk($record->disk)->download($record->path, $record->original_name);
    }

    public function idCard(Request $request, string $id, TenantContext $context): StreamedResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        Gate::authorize('view', $student);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="400" viewBox="0 0 640 400"><rect width="640" height="400" rx="24" fill="#fff"/><rect width="640" height="100" rx="24" fill="#142d4e"/><text x="32" y="62" fill="#fff" font-size="28" font-family="Arial">'.e($school->name).'</text><text x="32" y="165" fill="#142d4e" font-size="34" font-family="Arial">'.e($student->full_name).'</text><text x="32" y="225" fill="#334155" font-size="22" font-family="Arial">Admission: '.e($student->admission_number).'</text><text x="32" y="270" fill="#334155" font-size="22" font-family="Arial">Class: '.e(trim(($student->class_name ?? '').' '.($student->section ?? ''))).'</text><text x="32" y="330" fill="#64748b" font-size="18" font-family="Arial">Student identification card</text></svg>';

        return response()->streamDownload(static function () use ($svg): void {
            echo $svg;
        }, 'student-'.$student->admission_number.'.svg', ['Content-Type' => 'image/svg+xml']);
    }

    public function transfer(Request $request, string $id, TenantContext $context, StudentTransferService $transfers, PermissionService $permissions): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResource($request->user(), 'students.update', $student, 'branch'), 403);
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
        abort_unless($permissions->allowsResource($request->user(), 'students.update', $student, 'branch'), 403);

        return new StudentResource($transfers->approve($school, $transfer, $request->user()));
    }

    public function withdraw(Request $request, string $id, TenantContext $context, StudentService $students, PermissionService $permissions, AuditService $audit): StudentResource
    {
        $school = $this->school($request, $context);
        $student = $school->students()->findOrFail($id);
        abort_unless($permissions->allowsResource($request->user(), 'students.archive', $student, 'branch'), 403);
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
        $branchIds = $permissions->scopeIds($request->user(), 'students.update', 'branch');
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
            abort_unless($permissions->allowsResource($request->user(), 'students.update', $student, 'branch'), 403, 'Permission denied for one or more students in this promotion.');
        }
        $results = $promotions->execute($school, $data['students'], $data['to_academic_year_id'], $request->user());
        $audit->record($school, 'students.promotion.executed', null, null, ['count' => count($results)]);

        return response()->json(['data' => StudentResource::collection($results)]);
    }

    public function import(Request $request, TenantContext $context, StudentService $students, PermissionService $permissions, SubscriptionService $subscriptions): JsonResponse
    {
        $school = $this->school($request, $context);
        abort_unless($permissions->allows($request->user(), 'students.create'), 403);
        $data = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:10240']]);
        $stream = fopen($data['file']->getRealPath(), 'rb');
        abort_unless($stream !== false, 422, 'The import file could not be read.');
        $headers = fgetcsv($stream);
        if (is_array($headers) && isset($headers[0])) {
            $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
        }
        $requiredHeaders = ['first_name', 'last_name', 'date_of_birth', 'class_name', 'academic_year_id', 'branch_id'];
        abort_unless(is_array($headers) && array_diff($requiredHeaders, $headers) === [] && array_diff($headers, $requiredHeaders) === [], 422, 'The CSV columns must be: '.implode(', ', $requiredHeaders).'.');
        $created = 0;
        $errors = [];
        $processed = 0;
        while (($row = fgetcsv($stream)) !== false && $created + count($errors) < 1000) {
            $processed++;
            if (count($row) > count($headers)) {
                $errors[] = ['row' => $processed + 1, 'message' => 'Row has more values than the header.'];

                continue;
            }
            $item = array_combine($headers, array_pad($row, count($headers), null));
            try {
                validator($item, [
                    'first_name' => ['required', 'string', 'max:100'],
                    'last_name' => ['nullable', 'string', 'max:100'],
                    'date_of_birth' => ['nullable', 'date', 'before:today'],
                    'class_name' => ['required', 'string', 'max:80'],
                    'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
                    'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
                ])->validate();
                $candidate = new Student($item + ['school_id' => $school->id]);
                abort_unless($permissions->allowsResource($request->user(), 'students.create', $candidate, 'branch'), 403, 'Import contains a branch outside your permitted scope.');
                $tenant = $context->get();
                $subscriptions->assertWithinLimit($tenant, 'students', DB::table('students')->whereIn('school_id', $tenant->schools()->pluck('id'))->count());
                $students->create($school, $item, $request->user());
                $created++;
            } catch (Throwable $exception) {
                $errors[] = ['row' => $processed + 1, 'message' => $exception instanceof ValidationException ? $exception->getMessage() : 'Row could not be imported.'];
            }
        }
        fclose($stream);

        return response()->json(['data' => ['created' => $created, 'errors' => $errors]], $errors === [] ? 201 : 207);
    }

    public function export(Request $request, TenantContext $context): StreamedResponse
    {
        $school = $this->school($request, $context);
        $query = $school->students()->orderBy('id');
        if ($request->user()->role === 'parent') {
            $query->whereHas('guardians', fn ($guardianQuery) => $guardianQuery->where('authorized_for_portal', true)->whereHas('guardian', fn ($userQuery) => $userQuery->where('user_id', $request->user()->id)));
        } else {
            $permissions = app(PermissionService::class);
            $branchIds = $permissions->scopeIds($request->user(), 'students.export', 'branch');
            if ($branchIds !== null) {
                $query->whereIn('branch_id', $branchIds);
            }
            $resourceIds = $permissions->scopeIds($request->user(), 'students.export', 'resource');
            if ($resourceIds !== null) {
                $query->whereIn('id', $resourceIds);
            }
            $classIds = $permissions->scopeIds($request->user(), 'students.export', 'class');
            if ($classIds !== null) {
                $query->whereIn('class_name', DB::table('academic_classes')->where('school_id', $school->id)->whereIn('id', $classIds)->pluck('name'));
            }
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
        return min(max($request->integer('per_page', 25), 10), 100);
    }
}

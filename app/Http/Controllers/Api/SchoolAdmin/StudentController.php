<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\StudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\AcademicClass;
use App\Models\School;
use App\Models\Student;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends ApiController
{
    public function index(Request $request, School $school, PermissionService $permissions)
    {
        $query = $school->students()->select(['id', 'school_id', 'branch_id', 'academic_year_id', 'admission_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'class_name', 'section', 'roll_number', 'status', 'guardian_name', 'guardian_phone', 'guardian_email', 'created_at']);
        $branchIds = $permissions->scopeIds($request->user(), 'students.view', 'branch');
        if ($branchIds !== null) {
            $query->whereIn('branch_id', $branchIds);
        }
        $classIds = $permissions->scopeIds($request->user(), 'students.view', 'class');
        if ($classIds !== null) {
            $classNames = AcademicClass::query()->where('school_id', $school->id)->whereIn('id', $classIds)->pluck('name');
            $query->whereIn('class_name', $classNames);
        }
        $resourceIds = $permissions->scopeIds($request->user(), 'students.view', 'resource');
        if ($resourceIds !== null) {
            $query->whereIn('id', $resourceIds);
        }
        $this->applyFilters($query, $request);

        return StudentResource::collection($query->orderBy('last_name')->orderBy('first_name')->paginate($this->perPage($request)));
    }

    public function store(StudentRequest $request, School $school, AuditService $audit, PermissionService $permissions): JsonResponse
    {
        $candidate = new Student($request->validated() + ['school_id' => $school->id]);
        abort_unless($permissions->allowsResource($request->user(), 'students.create', $candidate, 'branch'), 403, 'Permission denied for this student scope.');
        $student = DB::transaction(fn (): Student => $school->students()->create($request->validated() + ['status' => $request->input('status', 'active')]));
        $audit->record($school, 'student.created', Student::class, $student->getKey(), ['admission_number' => $student->admission_number]);

        return (new StudentResource($student))->response()->setStatusCode(201);
    }

    public function show(Request $request, School $school, int $student, PermissionService $permissions): StudentResource
    {
        $record = $this->student($school, $student);
        abort_unless($permissions->allowsResource($request->user(), 'students.view', $record, 'branch'), 403, 'Permission denied for this student.');

        return new StudentResource($record);
    }

    public function update(StudentRequest $request, School $school, int $student, AuditService $audit, PermissionService $permissions): StudentResource
    {
        $record = $this->student($school, $student);
        abort_unless($permissions->allowsResource($request->user(), 'students.update', $record, 'branch'), 403, 'Permission denied for this student.');
        $record->update($request->validated());
        $audit->record($school, 'student.updated', Student::class, $record->getKey(), ['changed' => array_keys($record->getChanges())]);

        return new StudentResource($record->refresh());
    }

    public function destroy(Request $request, School $school, int $student, AuditService $audit, PermissionService $permissions): JsonResponse
    {
        $record = $this->student($school, $student);
        abort_unless($permissions->allowsResource($request->user(), 'students.archive', $record, 'branch'), 403, 'Permission denied for this student.');
        $record->update(['status' => 'inactive']);
        $audit->record($school, 'student.archived', Student::class, $record->getKey());

        return $this->message('Student archived.');
    }

    private function student(School $school, int $student): Student
    {
        return $school->students()->findOrFail($student);
    }

    private function applyFilters($query, Request $request): void
    {
        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($studentQuery) use ($search): void {
                $studentQuery->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%");
            });
        }
        foreach (['branch_id', 'academic_year_id', 'class_name', 'section', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 25), 10), 100);
    }
}

<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\StudentFilterRequest;
use App\Http\Requests\Api\SchoolAdmin\StudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\AcademicClass;
use App\Models\School;
use App\Models\Student;
use App\Services\GuardianService;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use App\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends ApiController
{
    public function index(StudentFilterRequest $request, School $school, PermissionService $permissions, GuardianService $guardians)
    {
        $query = $school->students()->select(['id', 'school_id', 'branch_id', 'academic_year_id', 'admission_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'class_name', 'section', 'roll_number', 'status', 'guardian_name', 'guardian_phone', 'guardian_email', 'created_at']);
        if ($request->user()->role === 'parent') {
            $query = $guardians->accessibleStudents($school, $request->user())
                ->select(['id', 'school_id', 'branch_id', 'academic_year_id', 'admission_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'class_name', 'section', 'roll_number', 'status', 'guardian_name', 'guardian_phone', 'guardian_email', 'created_at']);
        }
        $branchIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::index / students view', 'branch');
        if ($branchIds !== null) {
            $query->whereIn('branch_id', $branchIds);
        }
        $classIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::index / students view', 'class');
        if ($classIds !== null) {
            $classNames = AcademicClass::query()->where('school_id', $school->id)->whereIn('id', $classIds)->pluck('name');
            $query->whereIn('class_name', $classNames);
        }
        $resourceIds = $permissions->scopeIdsForAction($request->user(), __CLASS__.'::index / students view', 'resource');
        if ($resourceIds !== null) {
            $query->whereIn('id', $resourceIds);
        }
        $this->applyFilters($query, $request);

        return StudentResource::collection($query->orderBy('last_name')->orderBy('first_name')->paginate($this->perPage($request)));
    }

    public function store(StudentRequest $request, School $school, AuditService $audit, PermissionService $permissions, StudentService $students): JsonResponse
    {
        $candidate = new Student($request->validated() + ['school_id' => $school->id]);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::store / students create', $candidate, 'branch'), 403, 'Permission denied for this student scope.');
        $student = $students->create($school, $request->validated(), $request->user());
        $audit->record($school, 'student.created', Student::class, $student->getKey(), ['admission_number' => $student->admission_number]);

        return (new StudentResource($student))
            ->additional(['success' => true, 'message' => 'Student created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, School $school, int $student, PermissionService $permissions, GuardianService $guardians): StudentResource
    {
        $record = $this->student($school, $student);
        $authorized = $request->user()->role === 'parent'
            ? $guardians->canAccess($request->user(), $record)
            : $permissions->allowsResourceForAction($request->user(), __CLASS__.'::show / students view', $record, 'branch');
        abort_unless($authorized, 403, 'Permission denied for this student.');

        return new StudentResource($record);
    }

    public function update(StudentRequest $request, School $school, int $student, AuditService $audit, PermissionService $permissions, StudentService $students): StudentResource
    {
        $record = $this->student($school, $student);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::update / students update', $record, 'branch'), 403, 'Permission denied for this student.');
        $record = $students->update($school, $record, $request->validated(), $request->user());
        $audit->record($school, 'student.updated', Student::class, $record->getKey(), ['changed' => array_keys($record->getChanges())]);

        return new StudentResource($record->refresh());
    }

    public function destroy(Request $request, School $school, int $student, AuditService $audit, PermissionService $permissions, StudentService $students): JsonResponse
    {
        $record = $this->student($school, $student);
        abort_unless($permissions->allowsResourceForAction($request->user(), __CLASS__.'::destroy / students archive', $record, 'branch'), 403, 'Permission denied for this student.');
        $students->archive($school, $record, $request->user(), 'Archived through student API.');
        $audit->record($school, 'student.archived', Student::class, $record->getKey());

        return $this->message('Student archived.');
    }

    private function student(School $school, int $student): Student
    {
        return $school->students()->findOrFail($student);
    }

    private function applyFilters($query, StudentFilterRequest $request): void
    {
        $validated = $request->validated();

        if ($search = data_get($validated, 'search')) {
            $query->where(function ($studentQuery) use ($search): void {
                $studentQuery->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%");
            });
        }
        foreach (['branch_id', 'academic_year_id', 'class_name', 'section', 'status'] as $filter) {
            if (data_get($validated, $filter) !== null) {
                $query->where($filter, data_get($validated, $filter));
            }
        }
    }

    private function perPage(StudentFilterRequest $request): int
    {
        return $this->apiPerPage($request, 25, 100, 10);
    }
}

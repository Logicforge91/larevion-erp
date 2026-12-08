<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\StudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\School;
use App\Models\Student;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends ApiController
{
    public function index(Request $request, School $school)
    {
        $query = $school->students()->select(['id', 'school_id', 'branch_id', 'academic_year_id', 'admission_number', 'first_name', 'last_name', 'date_of_birth', 'gender', 'class_name', 'section', 'roll_number', 'status', 'guardian_name', 'guardian_phone', 'guardian_email', 'created_at']);
        $this->applyFilters($query, $request);

        return StudentResource::collection($query->orderBy('last_name')->orderBy('first_name')->paginate($this->perPage($request)));
    }

    public function store(StudentRequest $request, School $school, AuditService $audit): JsonResponse
    {
        $this->ensureRole('school_admin', 'principal', 'super_admin');
        $student = DB::transaction(fn (): Student => $school->students()->create($request->validated() + ['status' => $request->input('status', 'active')]));
        $audit->record($school, 'student.created', Student::class, $student->getKey(), ['admission_number' => $student->admission_number]);

        return (new StudentResource($student))->response()->setStatusCode(201);
    }

    public function show(School $school, int $student): StudentResource
    {
        return new StudentResource($this->student($school, $student));
    }

    public function update(StudentRequest $request, School $school, int $student, AuditService $audit): StudentResource
    {
        $this->ensureRole('school_admin', 'principal', 'super_admin');
        $record = $this->student($school, $student);
        $record->update($request->validated());
        $audit->record($school, 'student.updated', Student::class, $record->getKey(), ['changed' => array_keys($record->getChanges())]);

        return new StudentResource($record->refresh());
    }

    public function destroy(School $school, int $student, AuditService $audit): JsonResponse
    {
        $this->ensureRole('school_admin', 'principal', 'super_admin');
        $record = $this->student($school, $student);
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
            if ($request->filled($filter)) $query->where($filter, $request->input($filter));
        }
    }

    private function perPage(Request $request): int
    {
        return min(max($request->integer('per_page', 25), 10), 100);
    }
}

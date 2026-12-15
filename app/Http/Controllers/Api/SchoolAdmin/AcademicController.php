<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicTerm;
use App\Models\School;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicController extends ApiController
{
    public function years(Request $request, School $school): JsonResponse
    {
        $query = $school->academicYears()->with('terms:id,academic_year_id,name,starts_on,ends_on,status');
        if (! $request->filled('sort')) {
            $query->orderByDesc('is_current')->orderByDesc('starts_on');
        }

        return $this->paginatedQuery($query, $request, [
            'search' => ['name'],
            'sortable' => ['name', 'starts_on', 'ends_on'],
        ], null, $this->lookupPerPage($request));
    }

    public function terms(Request $request, School $school): JsonResponse
    {
        return $this->paginatedQuery(
            AcademicTerm::query()->where('school_id', $school->getKey()),
            $request,
            [
                'exact' => ['academic_year_id', 'status'],
                'search' => ['name'],
                'sortable' => ['name', 'starts_on', 'ends_on'],
                'default_sort' => 'starts_on',
            ],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function classes(Request $request, School $school): JsonResponse
    {
        return $this->paginatedQuery(
            $school->academicClasses()->withCount('sections')->with('sections:id,academic_class_id,name,room,class_teacher_id'),
            $request,
            [
                'exact' => ['academic_year_id'],
                'search' => ['name', 'code'],
                'sortable' => ['name', 'code', 'capacity'],
                'default_sort' => 'name',
            ],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function sections(Request $request, School $school): JsonResponse
    {
        return $this->paginatedQuery(
            AcademicSection::query()->where('school_id', $school->getKey()),
            $request,
            [
                'exact' => ['academic_class_id'],
                'search' => ['name', 'room'],
                'sortable' => ['name', 'capacity'],
                'default_sort' => 'name',
            ],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function subjects(Request $request, School $school): JsonResponse
    {
        return $this->paginatedQuery(
            $school->subjects()->where('is_active', true),
            $request,
            [
                'exact' => ['type'],
                'search' => ['name', 'code'],
                'sortable' => ['name', 'code', 'maximum_marks'],
                'default_sort' => 'name',
            ],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function allocations(Request $request, School $school): JsonResponse
    {
        return $this->paginatedQuery(
            SubjectAllocation::query()->where('school_id', $school->getKey())->with(['academicClass:id,name,code', 'subject:id,name,code', 'academicClass.sections:id,academic_class_id,name']),
            $request,
            [
                'exact' => ['academic_class_id', 'subject_id'],
                'sortable' => ['academic_class_id', 'subject_id', 'periods_per_week'],
                'default_sort' => 'academic_class_id',
            ],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeClass(Request $request, School $school, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:80'], 'code' => ['required', 'string', 'max:30'], 'capacity' => ['required', 'integer', 'min:0'],
        ]);
        $record = $school->academicClasses()->create($data);
        $audit->record($school, 'academic_class.created', AcademicClass::class, $record->getKey());

        return response()->json(['data' => $record], 201);
    }

    public function storeSubject(Request $request, School $school, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30'], 'name' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'in:core,elective,optional'], 'maximum_marks' => ['required', 'integer', 'min:1'],
        ]);
        $record = $school->subjects()->create($data + ['type' => $data['type'] ?? 'core']);
        $audit->record($school, 'subject.created', Subject::class, $record->getKey());

        return response()->json(['data' => $record], 201);
    }

    public function storeAllocation(Request $request, School $school, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'], 'periods_per_week' => ['required', 'integer', 'min:1', 'max:20'],
        ]);
        $record = SubjectAllocation::updateOrCreate(['school_id' => $school->getKey(), 'academic_class_id' => $data['academic_class_id'], 'subject_id' => $data['subject_id']], $data + ['school_id' => $school->getKey()]);
        $audit->record($school, 'subject_allocation.saved', SubjectAllocation::class, $record->getKey());

        return response()->json(['data' => $record->load(['academicClass', 'subject'])], 201);
    }
}

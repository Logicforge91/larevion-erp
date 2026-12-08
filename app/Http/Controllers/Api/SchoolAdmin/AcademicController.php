<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Models\AcademicClass;
use App\Models\School;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicController extends ApiController
{
    public function years(School $school): JsonResponse
    {
        return response()->json(['data' => $school->academicYears()->with('terms:id,academic_year_id,name,starts_on,ends_on,status')->orderByDesc('is_current')->orderByDesc('starts_on')->get()]);
    }

    public function terms(Request $request, School $school): JsonResponse
    {
        $query = $school->academicYears()->with('terms')->get()->pluck('terms')->flatten();
        if ($request->filled('academic_year_id')) $query = $query->where('academic_year_id', (int) $request->input('academic_year_id'))->values();
        return response()->json(['data' => $query]);
    }

    public function classes(Request $request, School $school): JsonResponse
    {
        $query = $school->academicClasses()->withCount('sections')->with('sections:id,academic_class_id,name,room,class_teacher_id');
        if ($request->filled('academic_year_id')) $query->where('academic_year_id', $request->input('academic_year_id'));
        return response()->json(['data' => $query->orderBy('name')->get()]);
    }

    public function sections(Request $request, School $school): JsonResponse
    {
        $query = $school->academicClasses()->with('sections')->get()->pluck('sections')->flatten();
        if ($request->filled('academic_class_id')) $query = $query->where('academic_class_id', (int) $request->input('academic_class_id'))->values();
        return response()->json(['data' => $query]);
    }

    public function subjects(School $school): JsonResponse
    {
        return response()->json(['data' => $school->subjects()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function allocations(Request $request, School $school): JsonResponse
    {
        $query = SubjectAllocation::query()->where('school_id', $school->getKey())->with(['academicClass:id,name,code', 'subject:id,name,code', 'academicClass.sections:id,academic_class_id,name']);
        if ($request->filled('academic_class_id')) $query->where('academic_class_id', $request->input('academic_class_id'));
        if ($request->filled('subject_id')) $query->where('subject_id', $request->input('subject_id'));
        return response()->json(['data' => $query->orderBy('academic_class_id')->get()]);
    }

    public function storeClass(Request $request, School $school, AuditService $audit): JsonResponse
    {
        $this->ensureRole('school_admin', 'principal', 'super_admin');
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
        $this->ensureRole('school_admin', 'principal', 'super_admin');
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
        $this->ensureRole('school_admin', 'principal', 'super_admin');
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

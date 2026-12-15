<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicHoliday;
use App\Models\AcademicSection;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Curriculum;
use App\Models\School;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Models\SyllabusTopic;
use App\Services\AcademicManagementService;
use App\Services\SchoolAdmin\AuditService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicManagementController extends Controller
{
    use RespondsWithApi;

    public function years(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = $school->academicYears()->with('terms');
        if (! $request->filled('sort')) {
            $query->orderByDesc('is_current')->orderByDesc('starts_on');
        }

        return $this->paginatedQuery($query, $request, [
            'exact' => ['status'],
            'search' => ['name'],
            'sortable' => ['name', 'starts_on', 'ends_on'],
        ], null, $this->lookupPerPage($request));
    }

    public function storeYear(Request $request, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('academic_years')->where('school_id', $school->id)],
            'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after:starts_on'], 'is_current' => ['sometimes', 'boolean'],
        ]);
        abort_if($school->academicYears()->where('starts_on', '<=', $data['ends_on'])->where('ends_on', '>=', $data['starts_on'])->exists(), 422, 'Academic year dates cannot overlap another year for this school.');
        $year = $service->createYear($school, $data);
        $audit->record($school, 'academic_year.created', AcademicYear::class, $year->id);

        return response()->json(['data' => $year], 201);
    }

    public function updateYear(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $year = $school->academicYears()->findOrFail($id);
        abort_if($year->status === 'closed', 409, 'A closed academic year cannot be edited.');
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:30', Rule::unique('academic_years')->where('school_id', $school->id)->ignore($year->id)],
            'starts_on' => ['sometimes', 'date'],
            'ends_on' => ['sometimes', 'date', Rule::when($request->filled('starts_on'), ['after:starts_on'])],
            'is_current' => ['sometimes', 'boolean'],
        ]);
        $startsOn = $data['starts_on'] ?? $year->starts_on->toDateString();
        $endsOn = $data['ends_on'] ?? $year->ends_on->toDateString();
        abort_unless($endsOn > $startsOn, 422, 'Academic year end date must be after its start date.');
        abort_if($school->academicYears()->whereKeyNot($year->id)->where('starts_on', '<=', $endsOn)->where('ends_on', '>=', $startsOn)->exists(), 422, 'Academic year dates cannot overlap another year for this school.');

        DB::transaction(function () use ($school, $year, $data): void {
            if ($data['is_current'] ?? false) {
                $school->academicYears()->whereKeyNot($year->id)->update(['is_current' => false]);
            }
            $year->update($data);
        });
        $audit->record($school, 'academic_year.updated', AcademicYear::class, $year->id);

        return response()->json(['data' => $year->refresh()]);
    }

    public function activateYear(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $year = $service->activateYear($school, $school->academicYears()->findOrFail($id));
        $audit->record($school, 'academic_year.activated', AcademicYear::class, $year->id);

        return response()->json(['data' => $year]);
    }

    public function closeYear(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $year = $service->closeYear($school, $school->academicYears()->findOrFail($id));
        $audit->record($school, 'academic_year.closed', AcademicYear::class, $year->id);

        return response()->json(['data' => $year]);
    }

    public function prepareNextYear(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $year = $school->academicYears()->findOrFail($id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30'],
            'starts_on' => ['required', 'date', 'after:'.$year->ends_on->toDateString()],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_current' => ['sometimes', 'boolean'],
            'clone_structure' => ['sometimes', 'boolean'],
        ]);
        $nextYear = $service->prepareNextYear($school, $year, $data);
        $audit->record($school, 'academic_year.prepared', AcademicYear::class, $nextYear->id, ['source_academic_year_id' => $year->id]);

        return response()->json(['data' => $nextYear], 201);
    }

    public function terms(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return $this->paginatedQuery(
            AcademicTerm::query()->where('school_id', $school->id),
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

    public function storeTerm(Request $request, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:50'], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after:starts_on'],
        ]);
        $service->assertYearOpen($school, (int) $data['academic_year_id']);
        $year = $school->academicYears()->findOrFail($data['academic_year_id']);
        abort_unless($data['starts_on'] >= $year->starts_on->toDateString() && $data['ends_on'] <= $year->ends_on->toDateString(), 422, 'Term dates must fall within the selected academic year.');
        abort_if($year->terms()->where('starts_on', '<=', $data['ends_on'])->where('ends_on', '>=', $data['starts_on'])->exists(), 422, 'Term dates cannot overlap another term in this academic year.');
        $term = DB::transaction(function () use ($school, $year, $data): AcademicTerm {
            $lockedYear = $school->academicYears()->lockForUpdate()->findOrFail($year->id);
            abort_unless($lockedYear->status !== 'closed', 409, 'The academic year is closed.');

            return $lockedYear->terms()->create($data + ['school_id' => $school->id]);
        });
        $audit->record($school, 'academic_term.created', AcademicTerm::class, $term->id);

        return response()->json(['data' => $term], 201);
    }

    public function updateTerm(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $term = AcademicTerm::query()->where('school_id', $school->id)->findOrFail($id);
        $data = $request->validate([
            'academic_year_id' => ['sometimes', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'name' => ['sometimes', 'string', 'max:50'],
            'starts_on' => ['sometimes', 'date'],
            'ends_on' => ['sometimes', 'date', Rule::when($request->filled('starts_on'), ['after:starts_on'])],
            'status' => ['sometimes', Rule::in(['planned', 'active', 'completed', 'closed'])],
        ]);
        $yearId = (int) ($data['academic_year_id'] ?? $term->academic_year_id);
        $service->assertYearOpen($school, $yearId);
        $year = $school->academicYears()->findOrFail($yearId);
        $startsOn = $data['starts_on'] ?? $term->starts_on->toDateString();
        $endsOn = $data['ends_on'] ?? $term->ends_on->toDateString();
        abort_unless($endsOn > $startsOn, 422, 'Term end date must be after its start date.');
        abort_unless($startsOn >= $year->starts_on->toDateString() && $endsOn <= $year->ends_on->toDateString(), 422, 'Term dates must fall within the selected academic year.');
        abort_if($year->terms()->whereKeyNot($term->id)->where('starts_on', '<=', $endsOn)->where('ends_on', '>=', $startsOn)->exists(), 422, 'Term dates cannot overlap another term in this academic year.');
        $term->update($data);
        $audit->record($school, 'academic_term.updated', AcademicTerm::class, $term->id);

        return response()->json(['data' => $term->refresh()]);
    }

    public function classes(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return $this->paginatedQuery(
            $school->academicClasses()->with('sections')->withCount('sections'),
            $request,
            [
                'exact' => ['academic_year_id'],
                'boolean' => ['is_active'],
                'search' => ['name', 'code'],
                'sortable' => ['name', 'code', 'capacity'],
                'default_sort' => 'name',
            ],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeClass(Request $request, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:80'], 'code' => ['required', 'string', 'max:30', Rule::unique('academic_classes')->where('school_id', $school->id)->where('academic_year_id', $request->input('academic_year_id'))], 'capacity' => ['sometimes', 'integer', 'min:0'],
        ]);
        $service->assertYearOpen($school, isset($data['academic_year_id']) ? (int) $data['academic_year_id'] : null);
        $class = $school->academicClasses()->create($data + ['capacity' => 0]);
        $audit->record($school, 'academic_class.created', AcademicClass::class, $class->id);

        return response()->json(['data' => $class], 201);
    }

    public function updateClass(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $class = $school->academicClasses()->findOrFail($id);
        $yearId = $request->input('academic_year_id', $class->academic_year_id);
        $yearIdForRule = $yearId === null || $yearId === '' ? null : (int) $yearId;
        $data = $request->validate([
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'code' => ['sometimes', 'string', 'max:30', Rule::unique('academic_classes')->where('school_id', $school->id)->where('academic_year_id', $yearIdForRule)->ignore($class->id)],
            'name' => ['sometimes', 'string', 'max:80'],
            'capacity' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $yearId = array_key_exists('academic_year_id', $data)
            ? ($data['academic_year_id'] === null ? null : (int) $data['academic_year_id'])
            : (int) $class->academic_year_id;
        $service->assertYearOpen($school, $yearId);
        $class->update($data);
        $audit->record($school, 'academic_class.updated', AcademicClass::class, $class->id);

        return response()->json(['data' => $class->refresh()]);
    }

    public function destroyClass(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $class = $school->academicClasses()->findOrFail($id);
        abort_if($class->sections()->exists() || $class->subjectAllocations()->exists(), 422, 'Remove the class sections and subject allocations before deleting this class.');
        $class->delete();
        $audit->record($school, 'academic_class.deleted', AcademicClass::class, (int) $id);

        return response()->json(['message' => 'Class deleted.']);
    }

    public function sections(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $class = $this->school($request, $context)->academicClasses()->findOrFail($id);

        return $this->paginatedQuery($class->sections(), $request, [
            'search' => ['name', 'room'],
            'sortable' => ['name', 'capacity'],
            'default_sort' => 'name',
        ], null, $this->lookupPerPage($request));
    }

    public function storeSection(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $class = $school->academicClasses()->findOrFail($id);
        $service->assertYearOpen($school, $class->academic_year_id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('academic_sections')->where('academic_class_id', $class->id)],
            'room' => ['nullable', 'string', 'max:50'], 'capacity' => ['sometimes', 'integer', 'min:0'],
            'class_teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)->where('role', 'teacher')->where('is_active', true)],
        ]);
        $section = $class->sections()->create($data + ['school_id' => $school->id, 'capacity' => 0]);
        $audit->record($school, 'academic_section.created', AcademicSection::class, $section->id);

        return response()->json(['data' => $section], 201);
    }

    public function updateSection(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $section = AcademicSection::query()->where('school_id', $school->id)->with('academicClass')->findOrFail($id);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:30', Rule::unique('academic_sections')->where('academic_class_id', $section->academic_class_id)->ignore($section->id)],
            'room' => ['nullable', 'string', 'max:50'],
            'capacity' => ['sometimes', 'integer', 'min:0'],
            'class_teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)->where('role', 'teacher')->where('is_active', true)],
        ]);
        $service->assertYearOpen($school, $section->academicClass?->academic_year_id);
        $section->update($data);
        $audit->record($school, 'academic_section.updated', $section::class, $section->id);

        return response()->json(['data' => $section->refresh()]);
    }

    public function destroySection(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $section = AcademicSection::query()->where('school_id', $school->id)->findOrFail($id);
        abort_if($section->timetableEntries()->exists(), 422, 'Remove timetable entries before deleting this section.');
        $section->delete();
        $audit->record($school, 'academic_section.deleted', $section::class, (int) $id);

        return response()->json(['message' => 'Section deleted.']);
    }

    public function subjects(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return $this->paginatedQuery($school->subjects(), $request, [
            'exact' => ['type'],
            'boolean' => ['is_active'],
            'search' => ['name', 'code'],
            'sortable' => ['name', 'code', 'maximum_marks'],
            'default_sort' => 'name',
        ], null, $this->lookupPerPage($request));
    }

    public function storeSubject(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['code' => ['required', 'string', 'max:30', Rule::unique('subjects')->where('school_id', $school->id)], 'name' => ['required', 'string', 'max:100'], 'type' => ['sometimes', Rule::in(['core', 'elective', 'optional'])], 'maximum_marks' => ['sometimes', 'integer', 'min:1']]);
        $subject = $school->subjects()->create($data + ['type' => 'core', 'maximum_marks' => 100]);
        $audit->record($school, 'subject.created', Subject::class, $subject->id);

        return response()->json(['data' => $subject], 201);
    }

    public function updateSubject(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $subject = $school->subjects()->findOrFail($id);
        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:30', Rule::unique('subjects')->where('school_id', $school->id)->ignore($subject->id)],
            'name' => ['sometimes', 'string', 'max:100'],
            'type' => ['sometimes', Rule::in(['core', 'elective', 'optional'])],
            'maximum_marks' => ['sometimes', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $subject->update($data);
        $audit->record($school, 'subject.updated', Subject::class, $subject->id);

        return response()->json(['data' => $subject->refresh()]);
    }

    public function destroySubject(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $subject = $school->subjects()->findOrFail($id);
        abort_if($subject->allocations()->exists(), 422, 'Remove subject allocations before deleting this subject.');
        $subject->delete();
        $audit->record($school, 'subject.deleted', Subject::class, (int) $id);

        return response()->json(['message' => 'Subject deleted.']);
    }

    public function mapSubjects(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $class = $school->academicClasses()->findOrFail($id);
        $service->assertYearOpen($school, $class->academic_year_id);
        $data = $request->validate(['subjects' => ['required', 'array', 'max:100'], 'subjects.*.subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->id)], 'subjects.*.teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)->where('role', 'teacher')->where('is_active', true)], 'subjects.*.periods_per_week' => ['required', 'integer', 'min:1', 'max:20']]);
        abort_if(collect($data['subjects'])->pluck('subject_id')->duplicates()->isNotEmpty(), 422, 'A subject may only be mapped once per class.');
        $allocations = DB::transaction(function () use ($school, $class, $data) {
            foreach ($data['subjects'] as $item) {
                SubjectAllocation::updateOrCreate(['school_id' => $school->id, 'academic_class_id' => $class->id, 'subject_id' => $item['subject_id']], $item);
            }

            return SubjectAllocation::query()->where('school_id', $school->id)->where('academic_class_id', $class->id)->with('subject')->get();
        });
        $audit->record($school, 'class_subjects.updated', AcademicClass::class, $class->id);

        return response()->json(['data' => $allocations]);
    }

    public function allocations(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return $this->paginatedQuery(
            SubjectAllocation::query()->where('school_id', $school->id)->with(['academicClass', 'subject']),
            $request,
            [
                'exact' => ['academic_class_id', 'subject_id', 'teacher_id'],
                'sortable' => ['academic_class_id', 'subject_id', 'periods_per_week'],
                'default_sort' => 'academic_class_id',
            ],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function allocateTeacher(Request $request, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->id)], 'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->id)], 'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)->where('role', 'teacher')->where('is_active', true)], 'periods_per_week' => ['required', 'integer', 'min:1', 'max:20']]);
        $class = $school->academicClasses()->findOrFail($data['academic_class_id']);
        $service->assertYearOpen($school, $class->academic_year_id);
        $allocation = SubjectAllocation::updateOrCreate(['school_id' => $school->id, 'academic_class_id' => $class->id, 'subject_id' => $data['subject_id']], $data);
        $audit->record($school, 'teacher_subject.allocated', SubjectAllocation::class, $allocation->id);

        return response()->json(['data' => $allocation], 201);
    }

    public function updateAllocation(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $allocation = SubjectAllocation::query()->where('school_id', $school->id)->findOrFail($id);
        $data = $request->validate([
            'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)->where('role', 'teacher')->where('is_active', true)],
            'periods_per_week' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);
        $class = $school->academicClasses()->findOrFail($allocation->academic_class_id);
        $service->assertYearOpen($school, $class->academic_year_id);
        $allocation->update($data);
        $audit->record($school, 'teacher_subject.updated', SubjectAllocation::class, $allocation->id);

        return response()->json(['data' => $allocation->refresh()->load(['academicClass', 'subject', 'teacher'])]);
    }

    public function destroyAllocation(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $allocation = SubjectAllocation::query()->where('school_id', $school->id)->findOrFail($id);
        $allocation->delete();
        $audit->record($school, 'teacher_subject.deleted', SubjectAllocation::class, (int) $id);

        return response()->json(['message' => 'Subject allocation deleted.']);
    }

    public function curriculums(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return $this->paginatedQuery(
            Curriculum::query()->where('school_id', $school->id)->with(['academicYear', 'academicClass', 'subject', 'topics']),
            $request,
            [
                'exact' => ['academic_year_id', 'academic_class_id', 'subject_id'],
                'search' => ['name'],
                'sortable' => ['name'],
                'default_sort' => 'name',
            ],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeCurriculum(Request $request, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)], 'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->id)], 'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->id)], 'name' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:5000'], 'topics' => ['sometimes', 'array', 'max:200'], 'topics.*.title' => ['required', 'string', 'max:180'], 'topics.*.description' => ['nullable', 'string', 'max:5000'], 'topics.*.sequence' => ['sometimes', 'integer', 'min:0'], 'topics.*.target_date' => ['nullable', 'date']]);
        $service->assertYearOpen($school, (int) $data['academic_year_id']);
        abort_unless((int) $school->academicClasses()->findOrFail($data['academic_class_id'])->academic_year_id === (int) $data['academic_year_id'], 422, 'Curriculum class must belong to the selected academic year.');
        $curriculum = DB::transaction(function () use ($school, $data): Curriculum {
            $topics = $data['topics'] ?? [];
            unset($data['topics']);
            $curriculum = Curriculum::create($data + ['school_id' => $school->id]);
            $curriculum->topics()->createMany($topics);

            return $curriculum->load('topics');
        });
        $audit->record($school, 'curriculum.created', Curriculum::class, $curriculum->id);

        return response()->json(['data' => $curriculum], 201);
    }

    public function storeSyllabusTopic(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $curriculum = Curriculum::query()->where('school_id', $school->id)->findOrFail($id);
        $service->assertYearOpen($school, (int) $curriculum->academic_year_id);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'sequence' => ['sometimes', 'integer', 'min:0'],
            'target_date' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(['pending', 'in_progress', 'completed'])],
        ]);
        $topic = $curriculum->topics()->create($data + ['school_id' => $school->id]);
        $audit->record($school, 'syllabus_topic.created', SyllabusTopic::class, $topic->id);

        return response()->json(['data' => $topic->refresh()], 201);
    }

    public function updateSyllabusTopic(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $topic = SyllabusTopic::query()->where('school_id', $school->id)->findOrFail($id);
        $curriculum = $topic->curriculum()->where('school_id', $school->id)->firstOrFail();
        $service->assertYearOpen($school, (int) $curriculum->academic_year_id);
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'sequence' => ['sometimes', 'integer', 'min:0'],
            'target_date' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(['pending', 'in_progress', 'completed'])],
        ]);
        $topic->update($data);
        $audit->record($school, 'syllabus_topic.updated', SyllabusTopic::class, $topic->id);

        return response()->json(['data' => $topic->refresh()]);
    }

    public function destroySyllabusTopic(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $topic = SyllabusTopic::query()->where('school_id', $school->id)->findOrFail($id);
        $curriculum = $topic->curriculum()->where('school_id', $school->id)->firstOrFail();
        $service->assertYearOpen($school, (int) $curriculum->academic_year_id);
        $topic->delete();
        $audit->record($school, 'syllabus_topic.deleted', SyllabusTopic::class, (int) $id);

        return response()->json(['message' => 'Syllabus topic deleted.']);
    }

    public function holidays(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = DB::table('academic_holidays')->where('school_id', $school->id)->orderBy('starts_on');
        if ($request->filled('from')) {
            $query->where('ends_on', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->where('starts_on', '<=', $request->date('to'));
        }

        return $this->paginatedResponse($query->paginate($this->lookupPerPage($request)));
    }

    public function storeHoliday(Request $request, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)], 'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)], 'name' => ['required', 'string', 'max:150'], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'], 'type' => ['sometimes', Rule::in(['holiday', 'event', 'exam', 'working_day'])], 'description' => ['nullable', 'string', 'max:5000']]);
        $service->assertYearOpen($school, isset($data['academic_year_id']) ? (int) $data['academic_year_id'] : null);
        $id = DB::table('academic_holidays')->insertGetId($data + ['school_id' => $school->id, 'type' => 'holiday', 'created_at' => now(), 'updated_at' => now()]);
        $audit->record($school, 'academic_holiday.created', AcademicHoliday::class, $id);

        return response()->json(['data' => DB::table('academic_holidays')->find($id)], 201);
    }

    public function updateHoliday(Request $request, string $id, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $holiday = AcademicHoliday::query()->where('school_id', $school->id)->findOrFail($id);
        $data = $request->validate([
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
            'name' => ['sometimes', 'string', 'max:150'],
            'starts_on' => ['sometimes', 'date'],
            'ends_on' => ['sometimes', 'date', Rule::when($request->filled('starts_on'), ['after_or_equal:starts_on'])],
            'type' => ['sometimes', Rule::in(['holiday', 'event', 'exam', 'working_day'])],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
        $service->assertYearOpen($school, isset($data['academic_year_id']) ? (int) $data['academic_year_id'] : $holiday->academic_year_id);
        $startsOn = $data['starts_on'] ?? $holiday->starts_on->toDateString();
        $endsOn = $data['ends_on'] ?? $holiday->ends_on->toDateString();
        abort_unless($endsOn >= $startsOn, 422, 'Calendar event end date must be on or after its start date.');
        $holiday->update($data);
        $audit->record($school, 'academic_holiday.updated', $holiday::class, $holiday->id);

        return response()->json(['data' => $holiday->refresh()]);
    }

    public function destroyHoliday(Request $request, string $id, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $holiday = AcademicHoliday::query()->where('school_id', $school->id)->findOrFail($id);
        $holiday->delete();
        $audit->record($school, 'academic_holiday.deleted', $holiday::class, (int) $id);

        return response()->json(['message' => 'Calendar event deleted.']);
    }

    public function calendar(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $years = $school->academicYears()->with('terms')->get();
        $holidays = DB::table('academic_holidays')->where('school_id', $school->id)->when($request->filled('from'), fn ($query) => $query->where('ends_on', '>=', $request->date('from')))->when($request->filled('to'), fn ($query) => $query->where('starts_on', '<=', $request->date('to')))->orderBy('starts_on')->get();

        return response()->json(['data' => ['years' => $years, 'holidays' => $holidays]]);
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        if ($request->user()->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage academic records.');

        return $tenant->schools()->firstOrFail();
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Curriculum;
use App\Models\School;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Services\AcademicManagementService;
use App\Services\SchoolAdmin\AuditService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicManagementController extends Controller
{
    public function years(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $school->academicYears()->with('terms')->orderByDesc('is_current')->orderByDesc('starts_on')->get()]);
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

    public function terms(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = $school->academicYears()->with('terms')->get()->pluck('terms')->flatten();
        if ($request->filled('academic_year_id')) {
            $query = $query->where('academic_year_id', (int) $request->input('academic_year_id'))->values();
        }

        return response()->json(['data' => $query]);
    }

    public function storeTerm(Request $request, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:50'], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after:starts_on'],
        ]);
        $service->assertYearOpen($school, $data['academic_year_id']);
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

    public function classes(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = $school->academicClasses()->with('sections')->withCount('sections');
        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->integer('academic_year_id'));
        }

        return response()->json(['data' => $query->orderBy('name')->get()]);
    }

    public function storeClass(Request $request, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:80'], 'code' => ['required', 'string', 'max:30'], 'capacity' => ['sometimes', 'integer', 'min:0'],
        ]);
        $service->assertYearOpen($school, $data['academic_year_id'] ?? null);
        $class = $school->academicClasses()->create($data + ['capacity' => 0]);
        $audit->record($school, 'academic_class.created', AcademicClass::class, $class->id);

        return response()->json(['data' => $class], 201);
    }

    public function sections(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $class = $this->school($request, $context)->academicClasses()->with('sections')->findOrFail($id);

        return response()->json(['data' => $class->sections]);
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
        $audit->record($school, 'academic_section.created', $class::class, $class->id, ['section_id' => $section->id]);

        return response()->json(['data' => $section], 201);
    }

    public function subjects(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $school->subjects()->orderBy('name')->get()]);
    }

    public function storeSubject(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['code' => ['required', 'string', 'max:30', Rule::unique('subjects')->where('school_id', $school->id)], 'name' => ['required', 'string', 'max:100'], 'type' => ['sometimes', Rule::in(['core', 'elective', 'optional'])], 'maximum_marks' => ['sometimes', 'integer', 'min:1']]);
        $subject = $school->subjects()->create($data + ['type' => 'core', 'maximum_marks' => 100]);
        $audit->record($school, 'subject.created', Subject::class, $subject->id);

        return response()->json(['data' => $subject], 201);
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

        return response()->json(['data' => SubjectAllocation::query()->where('school_id', $school->id)->with(['academicClass', 'subject'])->get()]);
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

    public function curriculums(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => Curriculum::query()->where('school_id', $school->id)->with(['academicYear', 'academicClass', 'subject', 'topics'])->orderBy('name')->get()]);
    }

    public function storeCurriculum(Request $request, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)], 'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->id)], 'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->id)], 'name' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:5000'], 'topics' => ['sometimes', 'array', 'max:200'], 'topics.*.title' => ['required', 'string', 'max:180'], 'topics.*.description' => ['nullable', 'string', 'max:5000'], 'topics.*.sequence' => ['sometimes', 'integer', 'min:0'], 'topics.*.target_date' => ['nullable', 'date']]);
        $service->assertYearOpen($school, $data['academic_year_id']);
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

        return response()->json(['data' => $query->get()]);
    }

    public function storeHoliday(Request $request, TenantContext $context, AcademicManagementService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)], 'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)], 'name' => ['required', 'string', 'max:150'], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'], 'type' => ['sometimes', Rule::in(['holiday', 'event', 'exam', 'working_day'])], 'description' => ['nullable', 'string', 'max:5000']]);
        $service->assertYearOpen($school, $data['academic_year_id'] ?? null);
        $id = DB::table('academic_holidays')->insertGetId($data + ['school_id' => $school->id, 'type' => 'holiday', 'created_at' => now(), 'updated_at' => now()]);
        $audit->record($school, 'academic_holiday.created', null, $id);

        return response()->json(['data' => DB::table('academic_holidays')->find($id)], 201);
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

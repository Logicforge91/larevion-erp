<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Period;
use App\Models\School;
use App\Models\TeacherAvailability;
use App\Models\TeacherSubstitution;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\TimetableTemplate;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use App\Services\TimetableService;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimetableManagementController extends Controller
{
    use RespondsWithApi;

    public function periods(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $branchId = $this->requestedBranchId($request, $school);

        return $this->paginatedQuery(
            $this->branchScope(Period::query()->where('school_id', $school->id), $branchId),
            $request,
            ['boolean' => ['is_break'], 'search' => ['name'], 'sortable' => ['period_number', 'name', 'starts_at'], 'default_sort' => 'period_number'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storePeriod(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:50'],
            'period_number' => ['required', 'integer', 'min:1', 'max:30'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'is_break' => ['sometimes', 'boolean'],
        ]);
        $branchId = $data['branch_id'] ?? null;
        $periodNumberExists = $this->branchScope(Period::query()->where('school_id', $school->id)->where('period_number', $data['period_number']), $branchId)->exists();
        abort_if($periodNumberExists, 422, 'The period number is already configured for this school or branch.');
        $overlap = $this->branchScope(Period::query()->where('school_id', $school->id)->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at']), $branchId)->exists();
        abort_if($overlap, 422, 'Period times cannot overlap existing periods.');
        $period = Period::create($data + ['school_id' => $school->id]);
        $audit->record($school, 'period.created', Period::class, $period->id);

        return response()->json(['data' => $period], 201);
    }

    public function classrooms(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $branchId = $this->requestedBranchId($request, $school);

        return $this->paginatedQuery(
            $this->branchScope(Classroom::query()->where('school_id', $school->id), $branchId),
            $request,
            ['search' => ['name', 'code', 'building'], 'sortable' => ['name', 'code', 'capacity'], 'default_sort' => 'name'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeClassroom(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30'],
            'capacity' => ['sometimes', 'integer', 'min:0'],
            'building' => ['nullable', 'string', 'max:100'],
        ]);
        $duplicateCode = $this->branchScope(Classroom::query()->where('school_id', $school->id)->where('code', $data['code']), $data['branch_id'] ?? null)->exists();
        abort_if($duplicateCode, 422, 'The classroom code is already configured for this school or branch.');
        $classroom = Classroom::create($data + ['school_id' => $school->id]);
        $audit->record($school, 'classroom.created', Classroom::class, $classroom->id);

        return response()->json(['data' => $classroom], 201);
    }

    public function availability(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $branchId = $this->requestedBranchId($request, $school);
        $query = $this->branchScope(TeacherAvailability::query()->where('school_id', $school->id), $branchId)->with(['teacher:id,name', 'period:id,name,period_number']);

        return $this->paginatedQuery($query, $request, [
            'exact' => ['teacher_id', 'period_id', 'day_of_week'],
            'boolean' => ['is_available'],
            'sortable' => ['teacher_id', 'day_of_week'],
            'default_sort' => 'teacher_id',
        ], null, $this->lookupPerPage($request));
    }

    public function storeAvailability(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
            'teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)->where('role', 'teacher')],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'period_id' => ['nullable', 'integer', Rule::exists('periods', 'id')->where('school_id', $school->id)],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'ends_at' => ['nullable', 'date_format:H:i', 'after:starts_at'],
            'is_available' => ['required', 'boolean'],
        ]);
        abort_unless(isset($data['period_id']) || (isset($data['starts_at']) && isset($data['ends_at'])), 422, 'Availability requires a period or start and end times.');
        if (isset($data['period_id'])) {
            abort_unless($this->branchScope(Period::query()->where('school_id', $school->id), $data['branch_id'] ?? null)->whereKey($data['period_id'])->exists(), 422, 'Period must belong to the selected school and branch.');
        }
        $availability = TeacherAvailability::updateOrCreate([
            'school_id' => $school->id,
            'branch_id' => $data['branch_id'] ?? null,
            'teacher_id' => $data['teacher_id'],
            'day_of_week' => $data['day_of_week'],
            'period_id' => $data['period_id'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ], ['is_available' => $data['is_available']]);
        $audit->record($school, 'teacher_availability.updated', TeacherAvailability::class, $availability->id);

        return response()->json(['data' => $availability], 201);
    }

    public function timetables(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $branchId = $this->requestedBranchId($request, $school);

        return $this->paginatedQuery(
            $this->branchScope(Timetable::query()->where('school_id', $school->id), $branchId)->with(['academicYear:id,name', 'template:id,name'])->withCount('entries'),
            $request,
            ['exact' => ['status', 'academic_year_id', 'template_id'], 'sortable' => ['created_at', 'version'], 'default_sort' => '-created_at'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function templates(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $branchId = $this->requestedBranchId($request, $school);

        return $this->paginatedQuery(
            $this->branchScope(TimetableTemplate::query()->where('school_id', $school->id), $branchId)->with('academicYear:id,name'),
            $request,
            ['exact' => ['academic_year_id'], 'search' => ['name'], 'sortable' => ['name', 'created_at'], 'default_sort' => 'name'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeTemplate(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'configuration' => ['required', 'array'],
            'status' => ['sometimes', 'in:draft,active,archived'],
        ]);
        $template = TimetableTemplate::create($data + ['school_id' => $school->id, 'created_by' => $request->user()->getAuthIdentifier()]);
        $audit->record($school, 'timetable_template.created', TimetableTemplate::class, $template->id);

        return response()->json(['data' => $template], 201);
    }

    public function storeTimetable(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'timetable_template_id' => ['nullable', 'integer', Rule::exists('timetable_templates', 'id')->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:120'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'metadata' => ['nullable', 'array'],
        ]);
        abort_unless($school->academicYears()->findOrFail($data['academic_year_id'])->status !== 'closed', 409, 'Cannot create a timetable for a closed year.');
        if (isset($data['timetable_template_id'])) {
            $this->ensureTemplateBelongsToScope($school, $data['timetable_template_id'], $data['academic_year_id'], $data['branch_id'] ?? null);
        }
        $timetable = Timetable::create($data + ['school_id' => $school->id, 'created_by' => $request->user()->getAuthIdentifier()]);
        $audit->record($school, 'timetable.created', Timetable::class, $timetable->id);

        return response()->json(['data' => $timetable], 201);
    }

    public function classTimetable(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $branchId = $this->requestedBranchId($request, $school);
        $class = $school->academicClasses()->findOrFail($id);
        $this->ensureClassTimetableAccess($request->user(), $school, (int) $class->id);
        $entries = $this->branchScope(TimetableEntry::query()->where('school_id', $school->id)->where('academic_class_id', $class->id)->whereHas('timetable', fn ($query) => $query->where('status', 'published')), $branchId)->with(['timetable:id,name,version,status', 'section', 'subject', 'teacher:id,name', 'classroom', 'period'])->orderBy('day_of_week')->orderBy('period_id')->get();

        return response()->json(['data' => ['class' => $class, 'entries' => $entries]]);
    }

    public function teacherTimetable(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $branchId = $this->requestedBranchId($request, $school);
        $teacher = User::query()->where('school_id', $school->id)->where('role', 'teacher')->findOrFail($id);
        if ($request->user()->role === 'teacher') {
            abort_unless((int) $request->user()->id === (int) $teacher->id, 403, 'Teachers can only view their own timetable.');
        } else {
            $this->ensureTimetableManager($request->user());
        }
        $entries = $this->branchScope(TimetableEntry::query()->where('school_id', $school->id)->where('teacher_id', $teacher->id)->whereHas('timetable', fn ($query) => $query->where('status', 'published')), $branchId)->with(['timetable:id,name,version,status', 'academicClass', 'section', 'subject', 'classroom', 'period'])->orderBy('day_of_week')->orderBy('period_id')->get();

        return response()->json(['data' => ['teacher' => $teacher->only(['id', 'name']), 'entries' => $entries]]);
    }

    public function generate(Request $request, TenantContext $context, TimetableService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->id)],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)],
            'timetable_template_id' => ['nullable', 'integer', Rule::exists('timetable_templates', 'id')->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:120'],
            'class_ids' => ['required', 'array', 'min:1', 'max:100'],
            'class_ids.*' => ['required', 'integer', 'distinct'],
        ]);
        if (isset($data['timetable_template_id'])) {
            $this->ensureTemplateBelongsToScope($school, $data['timetable_template_id'], $data['academic_year_id'], $data['branch_id'] ?? null);
        }
        $timetable = $service->generate($school, $data['academic_year_id'], $data['name'], $data['class_ids'], $data['branch_id'] ?? null, $data['timetable_template_id'] ?? null, $request->user());
        $audit->record($school, 'timetable.generated', Timetable::class, $timetable->id);

        return response()->json(['data' => $timetable], 201);
    }

    public function updateEntries(Request $request, string $id, TenantContext $context, TimetableService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $timetable = Timetable::query()->where('school_id', $school->id)->findOrFail($id);
        $data = $request->validate([
            'entries' => ['required', 'array', 'max:1000'],
            'entries.*.academic_class_id' => ['required', 'integer'],
            'entries.*.section_id' => ['nullable', 'integer'],
            'entries.*.subject_id' => ['required', 'integer'],
            'entries.*.teacher_id' => ['required', 'integer'],
            'entries.*.classroom_id' => ['nullable', 'integer'],
            'entries.*.period_id' => ['required', 'integer'],
            'entries.*.day_of_week' => ['required', 'integer', 'between:1,7'],
            'entries.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $entries = $service->replaceEntries($timetable, $data['entries'], $request->user());
        $audit->record($school, 'timetable.entries.updated', Timetable::class, $timetable->id, ['entry_count' => $entries->count()]);

        return response()->json(['data' => $entries]);
    }

    public function validateTimetable(Request $request, string $id, TenantContext $context, TimetableService $service): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $timetable = Timetable::query()->where('school_id', $school->id)->findOrFail($id);
        $conflicts = $service->validate($timetable);

        return response()->json(['data' => ['valid' => $conflicts === [], 'conflicts' => $conflicts]]);
    }

    public function versions(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $timetable = Timetable::query()->where('school_id', $school->id)->findOrFail($id);

        return $this->paginatedQuery(
            $timetable->versions(),
            $request,
            ['sortable' => ['version', 'created_at'], 'default_sort' => '-version'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function publish(Request $request, string $id, TenantContext $context, TimetableService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $timetable = Timetable::query()->where('school_id', $school->id)->findOrFail($id);
        $published = $service->publish($timetable, $request->user());
        $audit->record($school, 'timetable.published', Timetable::class, $published->id, ['version' => $published->version]);

        return response()->json(['data' => $published]);
    }

    public function substitutions(Request $request, TenantContext $context, TimetableService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->ensureTimetableManager($request->user());
        $data = $request->validate([
            'timetable_entry_id' => ['required', 'integer', Rule::exists('timetable_entries', 'id')->where('school_id', $school->id)],
            'substitute_teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)->where('role', 'teacher')->where('is_active', true)],
            'substitution_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);
        $entry = TimetableEntry::query()->where('school_id', $school->id)->with('timetable')->findOrFail($data['timetable_entry_id']);
        $substituteTeacher = User::query()
            ->where('school_id', $school->id)
            ->where('role', 'teacher')
            ->where('is_active', true)
            ->findOrFail($data['substitute_teacher_id']);
        $service->assertSubstituteCanCover($entry, $substituteTeacher, Carbon::parse($data['substitution_date']));
        $substitution = TeacherSubstitution::updateOrCreate([
            'school_id' => $school->id,
            'branch_id' => $entry->branch_id,
            'timetable_entry_id' => $entry->id,
            'substitution_date' => $data['substitution_date'],
        ], [
            'original_teacher_id' => $entry->teacher_id,
            'substitute_teacher_id' => $data['substitute_teacher_id'],
            'reason' => $data['reason'] ?? null,
            'status' => 'assigned',
            'assigned_by' => $request->user()->id,
        ]);
        $audit->record($school, 'teacher_substitution.assigned', TeacherSubstitution::class, $substitution->id);

        return response()->json(['data' => $substitution->load(['entry', 'substituteTeacher'])], 201);
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        if ($request->user()->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage timetables.');

        return $tenant->schools()->firstOrFail();
    }

    private function requestedBranchId(Request $request, School $school): ?int
    {
        if (! $request->filled('branch_id')) {
            return null;
        }

        $branchId = $request->integer('branch_id');
        abort_unless($school->branches()->whereKey($branchId)->exists(), 422, 'Branch does not belong to the selected school.');

        return $branchId;
    }

    private function ensureTemplateBelongsToScope(School $school, int $templateId, int $academicYearId, ?int $branchId): void
    {
        abort_unless(TimetableTemplate::query()
            ->where('school_id', $school->id)
            ->whereKey($templateId)
            ->where(function ($query) use ($branchId): void {
                $query->whereNull('branch_id');
                if ($branchId !== null) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->where(function ($query) use ($academicYearId): void {
                $query->whereNull('academic_year_id')->orWhere('academic_year_id', $academicYearId);
            })
            ->exists(), 422, 'Template must belong to the selected school, branch, and academic year.');
    }

    private function branchScope(Builder $query, ?int $branchId): Builder
    {
        return $query->where(function ($branchQuery) use ($branchId): void {
            if ($branchId === null) {
                $branchQuery->whereNull('branch_id');

                return;
            }

            $branchQuery->whereNull('branch_id')->orWhere('branch_id', $branchId);
        });
    }

    private function ensureTimetableManager(User $user): void
    {
        abort_unless(in_array($user->role, ['super_admin', 'school_admin', 'principal'], true), 403, 'Only authorised school managers can manage timetables.');
    }

    private function ensureClassTimetableAccess(User $user, School $school, int $classId): void
    {
        if (in_array($user->role, ['super_admin', 'school_admin', 'principal'], true)) {
            return;
        }

        abort_unless(
            $user->role === 'teacher'
            && ($school->academicClasses()->whereKey($classId)->whereHas('subjectAllocations', fn ($query) => $query->where('teacher_id', $user->id))->exists()
                || $school->academicClasses()->whereKey($classId)->whereHas('sections', fn ($query) => $query->where('class_teacher_id', $user->id))->exists()
                || TimetableEntry::query()->where('school_id', $school->id)->where('academic_class_id', $classId)->where('teacher_id', $user->id)->exists()),
            403,
            'Teachers can only view timetables for assigned classes.',
        );
    }
}

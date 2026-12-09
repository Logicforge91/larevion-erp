<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Period;
use App\Models\School;
use App\Models\TeacherAvailability;
use App\Models\TeacherSubstitution;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use App\Services\TimetableService;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimetableManagementController extends Controller
{
    public function periods(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => Period::query()->where('school_id', $school->id)->orderBy('period_number')->get()]);
    }

    public function storePeriod(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['name' => ['required', 'string', 'max:50'], 'period_number' => ['required', 'integer', 'min:1', 'max:30', Rule::unique('periods')->where('school_id', $school->id)], 'starts_at' => ['required', 'date_format:H:i'], 'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'], 'is_break' => ['sometimes', 'boolean']]);
        $overlap = Period::query()->where('school_id', $school->id)->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->exists();
        abort_if($overlap, 422, 'Period times cannot overlap existing periods.');
        $period = Period::create($data + ['school_id' => $school->id]);
        $audit->record($school, 'period.created', Period::class, $period->id);

        return response()->json(['data' => $period], 201);
    }

    public function classrooms(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => Classroom::query()->where('school_id', $school->id)->orderBy('name')->get()]);
    }

    public function storeClassroom(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'code' => ['required', 'string', 'max:30', Rule::unique('classrooms')->where('school_id', $school->id)], 'capacity' => ['sometimes', 'integer', 'min:0'], 'building' => ['nullable', 'string', 'max:100']]);
        $classroom = Classroom::create($data + ['school_id' => $school->id]);
        $audit->record($school, 'classroom.created', Classroom::class, $classroom->id);

        return response()->json(['data' => $classroom], 201);
    }

    public function availability(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $query = TeacherAvailability::query()->where('school_id', $school->id)->with(['teacher:id,name', 'period:id,name,period_number']);
        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->integer('teacher_id'));
        }

        return response()->json(['data' => $query->orderBy('teacher_id')->orderBy('day_of_week')->get()]);
    }

    public function storeAvailability(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)->where('role', 'teacher')], 'day_of_week' => ['required', 'integer', 'between:1,7'], 'period_id' => ['nullable', 'integer', Rule::exists('periods', 'id')->where('school_id', $school->id)], 'starts_at' => ['nullable', 'date_format:H:i'], 'ends_at' => ['nullable', 'date_format:H:i', 'after:starts_at'], 'is_available' => ['required', 'boolean']]);
        abort_unless(isset($data['period_id']) || (isset($data['starts_at']) && isset($data['ends_at'])), 422, 'Availability requires a period or start and end times.');
        $availability = TeacherAvailability::create($data + ['school_id' => $school->id]);
        $audit->record($school, 'teacher_availability.updated', TeacherAvailability::class, $availability->id);

        return response()->json(['data' => $availability], 201);
    }

    public function timetables(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $school->academicYears()->exists() ? Timetable::query()->where('school_id', $school->id)->with('academicYear:id,name')->withCount('entries')->orderByDesc('created_at')->get() : []]);
    }

    public function storeTimetable(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)], 'name' => ['required', 'string', 'max:120']]);
        abort_unless($school->academicYears()->findOrFail($data['academic_year_id'])->status !== 'closed', 409, 'Cannot create a timetable for a closed year.');
        $timetable = Timetable::create($data + ['school_id' => $school->id]);
        $audit->record($school, 'timetable.created', Timetable::class, $timetable->id);

        return response()->json(['data' => $timetable], 201);
    }

    public function classTimetable(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $class = $school->academicClasses()->findOrFail($id);
        $entries = TimetableEntry::query()->where('school_id', $school->id)->where('academic_class_id', $class->id)->whereHas('timetable', fn ($query) => $query->where('status', 'published'))->with(['timetable:id,name,version,status', 'section', 'subject', 'teacher:id,name', 'classroom', 'period'])->orderBy('day_of_week')->orderBy('period_id')->get();

        return response()->json(['data' => ['class' => $class, 'entries' => $entries]]);
    }

    public function teacherTimetable(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $teacher = User::query()->where('school_id', $school->id)->where('role', 'teacher')->findOrFail($id);
        $entries = TimetableEntry::query()->where('school_id', $school->id)->where('teacher_id', $teacher->id)->whereHas('timetable', fn ($query) => $query->where('status', 'published'))->with(['timetable:id,name,version,status', 'academicClass', 'section', 'subject', 'classroom', 'period'])->orderBy('day_of_week')->orderBy('period_id')->get();

        return response()->json(['data' => ['teacher' => $teacher->only(['id', 'name']), 'entries' => $entries]]);
    }

    public function generate(Request $request, TenantContext $context, TimetableService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->id)], 'name' => ['required', 'string', 'max:120'], 'class_ids' => ['required', 'array', 'min:1', 'max:100'], 'class_ids.*' => ['required', 'integer', 'distinct']]);
        $timetable = $service->generate($school, $data['academic_year_id'], $data['name'], $data['class_ids']);
        $audit->record($school, 'timetable.generated', Timetable::class, $timetable->id);

        return response()->json(['data' => $timetable], 201);
    }

    public function updateEntries(Request $request, string $id, TenantContext $context, TimetableService $service): JsonResponse
    {
        $school = $this->school($request, $context);
        $timetable = Timetable::query()->where('school_id', $school->id)->findOrFail($id);
        $data = $request->validate(['entries' => ['required', 'array', 'max:1000'], 'entries.*.academic_class_id' => ['required', 'integer'], 'entries.*.section_id' => ['nullable', 'integer'], 'entries.*.subject_id' => ['required', 'integer'], 'entries.*.teacher_id' => ['required', 'integer'], 'entries.*.classroom_id' => ['nullable', 'integer'], 'entries.*.period_id' => ['required', 'integer'], 'entries.*.day_of_week' => ['required', 'integer', 'between:1,7']]);

        return response()->json(['data' => $service->replaceEntries($timetable, $data['entries'])]);
    }

    public function validateTimetable(Request $request, string $id, TenantContext $context, TimetableService $service): JsonResponse
    {
        $school = $this->school($request, $context);
        $timetable = Timetable::query()->where('school_id', $school->id)->findOrFail($id);
        $conflicts = $service->validate($timetable);

        return response()->json(['data' => ['valid' => $conflicts === [], 'conflicts' => $conflicts]]);
    }

    public function versions(Request $request, string $id, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $timetable = Timetable::query()->where('school_id', $school->id)->findOrFail($id);

        return response()->json(['data' => $timetable->versions()->orderByDesc('version')->get()]);
    }

    public function publish(Request $request, string $id, TenantContext $context, TimetableService $service, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $timetable = Timetable::query()->where('school_id', $school->id)->findOrFail($id);
        $published = $service->publish($timetable, $request->user());
        $audit->record($school, 'timetable.published', Timetable::class, $published->id, ['version' => $published->version]);

        return response()->json(['data' => $published]);
    }

    public function substitutions(Request $request, TenantContext $context, AuditService $audit): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['timetable_entry_id' => ['required', 'integer', Rule::exists('timetable_entries', 'id')->where('school_id', $school->id)], 'substitute_teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->id)->where('role', 'teacher')], 'substitution_date' => ['required', 'date'], 'reason' => ['nullable', 'string', 'max:1000']]);
        $entry = TimetableEntry::query()->where('school_id', $school->id)->with('timetable')->findOrFail($data['timetable_entry_id']);
        abort_unless($entry->timetable->status === 'published', 409, 'Substitutions require a published timetable.');
        abort_unless(Carbon::parse($data['substitution_date'])->dayOfWeekIso === (int) $entry->day_of_week, 422, 'Substitution date must match the timetable day.');
        abort_unless((int) $entry->teacher_id !== (int) $data['substitute_teacher_id'], 422, 'Substitute must differ from the scheduled teacher.');
        $collision = TimetableEntry::query()->where('school_id', $school->id)->where('teacher_id', $data['substitute_teacher_id'])->where('day_of_week', $entry->day_of_week)->where('period_id', $entry->period_id)->whereHas('timetable', fn ($query) => $query->where('academic_year_id', $entry->timetable->academic_year_id)->where('status', 'published'))->exists();
        $collision = $collision || TeacherSubstitution::query()->where('school_id', $school->id)->where('substitute_teacher_id', $data['substitute_teacher_id'])->whereDate('substitution_date', $data['substitution_date'])->whereHas('entry', fn ($query) => $query->where('period_id', $entry->period_id))->exists();
        abort_if($collision, 409, 'Substitute teacher already has a class at this time.');
        $substitution = TeacherSubstitution::create(['school_id' => $school->id, 'timetable_entry_id' => $entry->id, 'original_teacher_id' => $entry->teacher_id, 'substitute_teacher_id' => $data['substitute_teacher_id'], 'substitution_date' => $data['substitution_date'], 'reason' => $data['reason'] ?? null, 'assigned_by' => $request->user()->id]);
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
}

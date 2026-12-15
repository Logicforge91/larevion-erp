<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\AcademicHoliday;
use App\Models\EventParticipant;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Services\EventsService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventsManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(private readonly EventsService $events) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->events->dashboardStats($school)]);
    }

    public function events(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = SchoolEvent::query()->where('school_id', $school->getKey())->with(['organizer', 'creator'])->withCount('participants')->orderBy('event_date')->latest('id');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }
        if ($request->filled('from')) {
            $query->whereDate('event_date', '>=', $request->string('from')->toString());
        }
        if ($request->filled('to')) {
            $query->whereDate('event_date', '<=', $request->string('to')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function showEvent(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $event = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($id)
            ->with(['organizer', 'creator', 'participants.student', 'participants.user'])->firstOrFail();

        return response()->json(['data' => $event]);
    }

    public function storeEvent(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->eventRules($school));

        return response()->json(['data' => $this->events->createEvent($school, $data, $request->user())->load(['organizer', 'creator'])], 201);
    }

    public function updateEvent(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $event = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->eventRules($school, updating: true));

        return response()->json(['data' => $this->events->updateEvent($school, $event, $data)->load(['organizer', 'creator'])]);
    }

    public function publishEvent(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $event = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->events->publishEvent($school, $event)->load(['organizer', 'creator'])]);
    }

    public function cancelEvent(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $event = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->events->cancelEvent($school, $event)->load(['organizer', 'creator'])]);
    }

    public function completeEvent(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $event = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->events->completeEvent($school, $event)->load(['organizer', 'creator'])]);
    }

    public function participants(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = EventParticipant::query()->where('school_id', $school->getKey())->with(['event', 'student', 'user'])->latest();
        if ($request->filled('event_id')) {
            $query->where('school_event_id', $request->integer('event_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('type')) {
            $query->where('participant_type', $request->string('type')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function addParticipant(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->participantRules($school));
        $event = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->events->addParticipant($school, $event, $data, $request->user())->load(['event', 'student', 'user'])], 201);
    }

    public function updateParticipantStatus(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['status' => ['required', Rule::in(EventParticipant::STATUSES)]]);
        $participant = EventParticipant::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->events->updateParticipantStatus($school, $participant, $data['status'])->load(['event', 'student', 'user'])]);
    }

    public function markAttendance(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['present' => ['required', 'boolean']]);
        $participant = EventParticipant::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->events->markAttendance($school, $participant, (bool) $data['present'])->load(['event', 'student', 'user'])]);
    }

    public function holidays(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = AcademicHoliday::query()->where('school_id', $school->getKey())->with(['branch', 'academicYear'])->orderBy('starts_on');
        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }
        if ($request->filled('upcoming')) {
            $query->whereDate('ends_on', '>=', now()->toDateString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeHoliday(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->holidayRules($school));

        return response()->json(['data' => $this->events->createHoliday($school, $data)->load(['branch', 'academicYear'])], 201);
    }

    public function updateHoliday(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $holiday = AcademicHoliday::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->holidayRules($school, updating: true));

        return response()->json(['data' => $this->events->updateHoliday($school, $holiday, $data)->load(['branch', 'academicYear'])]);
    }

    public function destroyHoliday(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $holiday = AcademicHoliday::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $this->events->deleteHoliday($school, $holiday);

        return response()->json(['data' => ['deleted' => true]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function eventRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'title' => [$required, 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category' => ['sometimes', Rule::in(SchoolEvent::CATEGORIES)],
            'event_date' => [$required, 'date'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'location' => ['nullable', 'string', 'max:180'],
            'audience' => ['sometimes', Rule::in(SchoolEvent::AUDIENCES)],
            'organizer_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function participantRules(School $school): array
    {
        return [
            'participant_type' => ['sometimes', Rule::in(EventParticipant::TYPES)],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'role' => ['sometimes', Rule::in(EventParticipant::ROLES)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function holidayRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'name' => [$required, 'string', 'max:150'],
            'starts_on' => [$required, 'date'],
            'ends_on' => [$required, 'date', 'after_or_equal:starts_on'],
            'type' => ['sometimes', Rule::in(AcademicHoliday::TYPES)],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage events.');

        return $tenant->schools()->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request);
    }
}

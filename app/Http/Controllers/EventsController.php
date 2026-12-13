<?php

namespace App\Http\Controllers;

use App\Models\AcademicHoliday;
use App\Models\EventParticipant;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Services\EventsService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventsController extends Controller
{
    public function __construct(
        private readonly EventsService $events,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeEvent(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->eventRules($school));
        $this->events->createEvent($school, $data, $request->user());

        return back()->with('status', 'Event created.');
    }

    public function updateEvent(Request $request, int $event): RedirectResponse
    {
        $school = $this->school();
        $model = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($event)->firstOrFail();
        $data = $request->validate($this->eventRules($school, updating: true));
        $this->events->updateEvent($school, $model, $data);

        return back()->with('status', 'Event updated.');
    }

    public function publishEvent(Request $request, int $event): RedirectResponse
    {
        $school = $this->school();
        $model = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($event)->firstOrFail();
        $this->events->publishEvent($school, $model);

        return back()->with('status', 'Event published.');
    }

    public function cancelEvent(Request $request, int $event): RedirectResponse
    {
        $school = $this->school();
        $model = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($event)->firstOrFail();
        $this->events->cancelEvent($school, $model);

        return back()->with('status', 'Event cancelled.');
    }

    public function completeEvent(Request $request, int $event): RedirectResponse
    {
        $school = $this->school();
        $model = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($event)->firstOrFail();
        $this->events->completeEvent($school, $model);

        return back()->with('status', 'Event completed.');
    }

    public function addParticipant(Request $request, int $event): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->participantRules($school));
        $model = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($event)->firstOrFail();
        $this->events->addParticipant($school, $model, $data, $request->user());

        return back()->with('status', 'Participant added.');
    }

    public function storeParticipant(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->participantRules($school) + [
            'school_event_id' => ['required', 'integer', Rule::exists('school_events', 'id')->where('school_id', $school->getKey())],
        ]);
        $model = SchoolEvent::query()->where('school_id', $school->getKey())->whereKey($data['school_event_id'])->firstOrFail();
        $this->events->addParticipant($school, $model, $data, $request->user());

        return back()->with('status', 'Participant added.');
    }

    public function updateParticipantStatus(Request $request, int $participant): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['status' => ['required', Rule::in(EventParticipant::STATUSES)]]);
        $model = EventParticipant::query()->where('school_id', $school->getKey())->whereKey($participant)->firstOrFail();
        $this->events->updateParticipantStatus($school, $model, $data['status']);

        return back()->with('status', 'Participant status updated.');
    }

    public function markAttendance(Request $request, int $participant): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['present' => ['required', 'boolean']]);
        $model = EventParticipant::query()->where('school_id', $school->getKey())->whereKey($participant)->firstOrFail();
        $this->events->markAttendance($school, $model, (bool) $data['present']);

        return back()->with('status', 'Attendance recorded.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->holidayRules($school));
        $this->events->createHoliday($school, $data);

        return back()->with('status', 'Holiday recorded.');
    }

    public function updateHoliday(Request $request, int $holiday): RedirectResponse
    {
        $school = $this->school();
        $model = AcademicHoliday::query()->where('school_id', $school->getKey())->whereKey($holiday)->firstOrFail();
        $data = $request->validate($this->holidayRules($school, updating: true));
        $this->events->updateHoliday($school, $model, $data);

        return back()->with('status', 'Holiday updated.');
    }

    public function destroyHoliday(Request $request, int $holiday): RedirectResponse
    {
        $school = $this->school();
        $model = AcademicHoliday::query()->where('school_id', $school->getKey())->whereKey($holiday)->firstOrFail();
        $this->events->deleteHoliday($school, $model);

        return back()->with('status', 'Holiday deleted.');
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

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using event management.');

        return $school;
    }
}

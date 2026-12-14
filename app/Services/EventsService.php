<?php

namespace App\Services;

use App\Models\AcademicHoliday;
use App\Models\EventParticipant;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;

class EventsService
{
    /** @var array<string, list<string>> */
    private const EVENT_TRANSITIONS = [
        SchoolEvent::STATUS_DRAFT => [SchoolEvent::STATUS_PUBLISHED, SchoolEvent::STATUS_CANCELLED],
        SchoolEvent::STATUS_PUBLISHED => [SchoolEvent::STATUS_COMPLETED, SchoolEvent::STATUS_CANCELLED],
        SchoolEvent::STATUS_COMPLETED => [],
        SchoolEvent::STATUS_CANCELLED => [],
    ];

    /** @var array<string, list<string>> */
    private const PARTICIPANT_TRANSITIONS = [
        EventParticipant::STATUS_INVITED => [EventParticipant::STATUS_CONFIRMED, EventParticipant::STATUS_CANCELLED],
        EventParticipant::STATUS_CONFIRMED => [EventParticipant::STATUS_ATTENDED, EventParticipant::STATUS_ABSENT, EventParticipant::STATUS_CANCELLED],
        EventParticipant::STATUS_ATTENDED => [EventParticipant::STATUS_ABSENT],
        EventParticipant::STATUS_ABSENT => [EventParticipant::STATUS_ATTENDED],
        EventParticipant::STATUS_CANCELLED => [],
    ];

    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEvent(School $school, array $data, ?User $createdBy = null): SchoolEvent
    {
        $this->assertUserBelongs($school, $data['organizer_user_id'] ?? null);
        $this->assertTimeRange($data['starts_at'] ?? null, $data['ends_at'] ?? null);

        $event = SchoolEvent::create([
            'school_id' => $school->getKey(),
            'title' => trim((string) $data['title']),
            'description' => $data['description'] ?? null,
            'category' => $data['category'] ?? 'academic',
            'event_date' => $data['event_date'],
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'location' => $data['location'] ?? null,
            'audience' => $data['audience'] ?? 'all',
            'status' => SchoolEvent::STATUS_DRAFT,
            'organizer_user_id' => $data['organizer_user_id'] ?? null,
            'created_by' => $createdBy?->getKey(),
        ]);
        $this->audit->record($school, 'events.event.created', SchoolEvent::class, $event->getKey());

        return $event;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEvent(School $school, SchoolEvent $event, array $data): SchoolEvent
    {
        $this->assertSchool($school, $event);
        abort_unless($event->status !== SchoolEvent::STATUS_CANCELLED, 422, 'A cancelled event cannot be updated.');
        if (array_key_exists('organizer_user_id', $data)) {
            $this->assertUserBelongs($school, $data['organizer_user_id']);
        }
        $startsAt = $data['starts_at'] ?? optional($event->starts_at)->toDateTimeString();
        $endsAt = $data['ends_at'] ?? optional($event->ends_at)->toDateTimeString();
        $this->assertTimeRange($startsAt, $endsAt);
        unset($data['status']);
        $event->update($data);
        $this->audit->record($school, 'events.event.updated', SchoolEvent::class, $event->getKey());

        return $event->refresh();
    }

    public function publishEvent(School $school, SchoolEvent $event): SchoolEvent
    {
        return $this->transitionEvent($school, $event, SchoolEvent::STATUS_PUBLISHED);
    }

    public function cancelEvent(School $school, SchoolEvent $event): SchoolEvent
    {
        return $this->transitionEvent($school, $event, SchoolEvent::STATUS_CANCELLED);
    }

    public function completeEvent(School $school, SchoolEvent $event): SchoolEvent
    {
        return $this->transitionEvent($school, $event, SchoolEvent::STATUS_COMPLETED);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addParticipant(School $school, SchoolEvent $event, array $data, ?User $createdBy = null): EventParticipant
    {
        $this->assertSchool($school, $event);
        abort_unless($event->status !== SchoolEvent::STATUS_CANCELLED, 422, 'Participants cannot be added to a cancelled event.');

        $type = $data['participant_type'] ?? EventParticipant::TYPE_STUDENT;
        abort_unless(in_array($type, EventParticipant::TYPES, true), 422, 'Unknown participant type.');

        $studentId = $type === EventParticipant::TYPE_STUDENT ? ($data['student_id'] ?? null) : null;
        $userId = $type === EventParticipant::TYPE_USER ? ($data['user_id'] ?? null) : null;
        abort_unless($studentId !== null || $userId !== null, 422, 'A student or user participant is required for this participant type.');

        if ($studentId !== null) {
            $this->assertStudentBelongs($school, $studentId);
        }
        if ($userId !== null) {
            $this->assertUserBelongs($school, $userId);
        }

        $existing = EventParticipant::query()->where('school_event_id', $event->getKey())
            ->when($studentId !== null, fn ($query) => $query->where('student_id', $studentId))
            ->when($userId !== null, fn ($query) => $query->where('user_id', $userId))
            ->first();

        if ($existing !== null) {
            abort_unless($existing->status === EventParticipant::STATUS_CANCELLED, 422, 'That participant is already registered for this event.');
            $existing->update([
                'participant_type' => $type,
                'role' => $data['role'] ?? 'attendee',
                'status' => EventParticipant::STATUS_INVITED,
                'notes' => $data['notes'] ?? null,
            ]);
            $participant = $existing->refresh();
        } else {
            $participant = EventParticipant::create([
                'school_id' => $school->getKey(),
                'school_event_id' => $event->getKey(),
                'participant_type' => $type,
                'student_id' => $studentId,
                'user_id' => $userId,
                'role' => $data['role'] ?? 'attendee',
                'status' => EventParticipant::STATUS_INVITED,
                'notes' => $data['notes'] ?? null,
                'created_by' => $createdBy?->getKey(),
            ]);
        }
        $this->audit->record($school, 'events.participant.added', EventParticipant::class, $participant->getKey(), [
            'school_event_id' => $event->getKey(),
        ]);

        return $participant;
    }

    public function updateParticipantStatus(School $school, EventParticipant $participant, string $status): EventParticipant
    {
        $this->assertSchool($school, $participant);
        abort_unless(in_array($status, EventParticipant::STATUSES, true), 422, 'Unknown participant status.');
        $allowed = self::PARTICIPANT_TRANSITIONS[$participant->status] ?? [];
        abort_unless(in_array($status, $allowed, true), 422, "A participant cannot move from {$participant->status} to {$status}.");

        $participant->update(['status' => $status]);
        $this->audit->record($school, 'events.participant.status_updated', EventParticipant::class, $participant->getKey(), [
            'status' => $status,
        ]);

        return $participant->refresh();
    }

    public function markAttendance(School $school, EventParticipant $participant, bool $present): EventParticipant
    {
        return $this->updateParticipantStatus($school, $participant, $present ? EventParticipant::STATUS_ATTENDED : EventParticipant::STATUS_ABSENT);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createHoliday(School $school, array $data): AcademicHoliday
    {
        $this->assertBranchBelongs($school, $data['branch_id'] ?? null);
        $this->assertAcademicYearBelongs($school, $data['academic_year_id'] ?? null);
        abort_if(strtotime((string) $data['ends_on']) < strtotime((string) $data['starts_on']), 422, 'Holiday end cannot be before its start.');

        $holiday = AcademicHoliday::create([
            'school_id' => $school->getKey(),
            'academic_year_id' => $data['academic_year_id'] ?? null,
            'branch_id' => $data['branch_id'] ?? null,
            'name' => trim((string) $data['name']),
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'type' => $data['type'] ?? 'holiday',
            'description' => $data['description'] ?? null,
        ]);
        $this->audit->record($school, 'events.holiday.created', AcademicHoliday::class, $holiday->getKey());

        return $holiday;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateHoliday(School $school, AcademicHoliday $holiday, array $data): AcademicHoliday
    {
        $this->assertSchool($school, $holiday);
        if (array_key_exists('branch_id', $data)) {
            $this->assertBranchBelongs($school, $data['branch_id']);
        }
        if (array_key_exists('academic_year_id', $data)) {
            $this->assertAcademicYearBelongs($school, $data['academic_year_id']);
        }
        $startsOn = $data['starts_on'] ?? $holiday->starts_on?->toDateString();
        $endsOn = $data['ends_on'] ?? $holiday->ends_on?->toDateString();
        abort_if(strtotime((string) $endsOn) < strtotime((string) $startsOn), 422, 'Holiday end cannot be before its start.');

        $holiday->update($data);
        $this->audit->record($school, 'events.holiday.updated', AcademicHoliday::class, $holiday->getKey());

        return $holiday->refresh();
    }

    public function deleteHoliday(School $school, AcademicHoliday $holiday): void
    {
        $this->assertSchool($school, $holiday);
        $holiday->delete();
        $this->audit->record($school, 'events.holiday.deleted', AcademicHoliday::class, $holiday->getKey());
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(School $school): array
    {
        $attended = EventParticipant::query()->where('school_id', $school->getKey())->where('status', EventParticipant::STATUS_ATTENDED)->count();
        $absent = EventParticipant::query()->where('school_id', $school->getKey())->where('status', EventParticipant::STATUS_ABSENT)->count();
        $marked = $attended + $absent;

        return [
            'events_upcoming' => SchoolEvent::query()->where('school_id', $school->getKey())->where('status', SchoolEvent::STATUS_PUBLISHED)->whereDate('event_date', '>=', now()->toDateString())->count(),
            'events_published' => SchoolEvent::query()->where('school_id', $school->getKey())->where('status', SchoolEvent::STATUS_PUBLISHED)->count(),
            'events_draft' => SchoolEvent::query()->where('school_id', $school->getKey())->where('status', SchoolEvent::STATUS_DRAFT)->count(),
            'participants_total' => EventParticipant::query()->where('school_id', $school->getKey())->where('status', '!=', EventParticipant::STATUS_CANCELLED)->count(),
            'holidays_upcoming' => AcademicHoliday::query()->where('school_id', $school->getKey())->whereDate('ends_on', '>=', now()->toDateString())->count(),
            'attendance_rate' => $marked > 0 ? round($attended * 100 / $marked, 1) : null,
        ];
    }

    private function transitionEvent(School $school, SchoolEvent $event, string $status): SchoolEvent
    {
        $this->assertSchool($school, $event);
        $allowed = self::EVENT_TRANSITIONS[$event->status] ?? [];
        abort_unless(in_array($status, $allowed, true), 422, "An event cannot move from {$event->status} to {$status}.");

        $event->update(['status' => $status]);
        $this->audit->record($school, 'events.event.'.$status, SchoolEvent::class, $event->getKey());

        return $event->refresh();
    }

    private function assertTimeRange(mixed $startsAt, mixed $endsAt): void
    {
        abort_if(
            $startsAt !== null && $startsAt !== '' && $endsAt !== null && $endsAt !== ''
            && strtotime((string) $endsAt) < strtotime((string) $startsAt),
            422,
            'Event end cannot be before its start.'
        );
    }

    private function assertUserBelongs(School $school, mixed $userId): void
    {
        if ($userId === null || $userId === '') {
            return;
        }
        abort_unless(User::query()->where('school_id', $school->getKey())->whereKey($userId)->exists(), 422, 'The user does not belong to this school.');
    }

    private function assertStudentBelongs(School $school, mixed $studentId): void
    {
        if ($studentId === null || $studentId === '') {
            return;
        }
        abort_unless(Student::query()->where('school_id', $school->getKey())->whereKey($studentId)->exists(), 422, 'The student does not belong to this school.');
    }

    private function assertBranchBelongs(School $school, mixed $branchId): void
    {
        if ($branchId === null || $branchId === '') {
            return;
        }
        abort_unless($school->branches()->whereKey($branchId)->exists(), 422, 'The branch does not belong to this school.');
    }

    private function assertAcademicYearBelongs(School $school, mixed $yearId): void
    {
        if ($yearId === null || $yearId === '') {
            return;
        }
        abort_unless($school->academicYears()->whereKey($yearId)->exists(), 422, 'The academic year does not belong to this school.');
    }

    private function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }
}

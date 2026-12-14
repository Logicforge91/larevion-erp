<?php

namespace App\Services;

use App\Models\ClinicVisit;
use App\Models\EmergencyContact;
use App\Models\HealthIncident;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentMedicalRecord;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;

class HealthService
{
    /** @var array<string, list<string>> */
    private const VISIT_TRANSITIONS = [
        ClinicVisit::STATUS_OPEN => [ClinicVisit::STATUS_DISCHARGED, ClinicVisit::STATUS_REFERRED],
        ClinicVisit::STATUS_DISCHARGED => [],
        ClinicVisit::STATUS_REFERRED => [],
    ];

    /** @var array<string, list<string>> */
    private const INCIDENT_TRANSITIONS = [
        HealthIncident::STATUS_OPEN => [HealthIncident::STATUS_INVESTIGATING, HealthIncident::STATUS_RESOLVED],
        HealthIncident::STATUS_INVESTIGATING => [HealthIncident::STATUS_RESOLVED],
        HealthIncident::STATUS_RESOLVED => [HealthIncident::STATUS_CLOSED],
        HealthIncident::STATUS_CLOSED => [],
    ];

    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordMedical(School $school, Student $student, array $data, ?User $recordedBy = null): StudentMedicalRecord
    {
        $this->assertStudentBelongs($school, $student);

        $record = StudentMedicalRecord::create([
            'school_id' => $school->getKey(),
            'student_id' => $student->getKey(),
            'recorded_by' => $recordedBy?->getKey(),
            'conditions' => $data['conditions'] ?? null,
            'allergies' => $data['allergies'] ?? null,
            'medications' => $data['medications'] ?? null,
            'emergency_notes' => $data['emergency_notes'] ?? null,
        ]);
        $this->audit->record($school, 'health.medical_recorded', StudentMedicalRecord::class, $record->getKey(), [
            'student_id' => $student->getKey(),
        ]);

        return $record;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEmergencyContact(School $school, array $data, ?User $createdBy = null): EmergencyContact
    {
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
        $isPrimary = (bool) ($data['is_primary'] ?? false);

        if ($isPrimary) {
            $this->demotePrimaryContacts($school, $student);
        }

        $contact = EmergencyContact::create([
            'school_id' => $school->getKey(),
            'student_id' => $student->getKey(),
            'name' => trim((string) $data['name']),
            'relationship' => $data['relationship'] ?? null,
            'phone' => trim((string) $data['phone']),
            'alternate_phone' => $data['alternate_phone'] ?? null,
            'email' => $data['email'] ?? null,
            'is_primary' => $isPrimary,
            'notes' => $data['notes'] ?? null,
            'created_by' => $createdBy?->getKey(),
        ]);
        $this->audit->record($school, 'health.emergency_contact.created', EmergencyContact::class, $contact->getKey(), [
            'student_id' => $student->getKey(),
        ]);

        return $contact;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEmergencyContact(School $school, EmergencyContact $contact, array $data): EmergencyContact
    {
        $this->assertSchool($school, $contact);
        if (array_key_exists('student_id', $data) && (int) $data['student_id'] !== (int) $contact->student_id) {
            Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
        }
        if (! empty($data['is_primary'])) {
            $this->demotePrimaryContacts($school, $contact->student, $contact->getKey());
        }
        unset($data['created_by']);
        $contact->update($data);
        $this->audit->record($school, 'health.emergency_contact.updated', EmergencyContact::class, $contact->getKey(), [
            'student_id' => $contact->student_id,
        ]);

        return $contact->refresh();
    }

    public function deleteEmergencyContact(School $school, EmergencyContact $contact): void
    {
        $this->assertSchool($school, $contact);
        $contact->delete();
        $this->audit->record($school, 'health.emergency_contact.deleted', EmergencyContact::class, $contact->getKey(), [
            'student_id' => $contact->student_id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createClinicVisit(School $school, array $data, ?User $recordedBy = null): ClinicVisit
    {
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
        $this->assertUserBelongs($school, $data['attending_user_id'] ?? null);

        $visit = ClinicVisit::create([
            'school_id' => $school->getKey(),
            'student_id' => $student->getKey(),
            'visited_at' => $data['visited_at'],
            'reason' => trim((string) $data['reason']),
            'symptoms' => $data['symptoms'] ?? null,
            'diagnosis' => $data['diagnosis'] ?? null,
            'treatment' => $data['treatment'] ?? null,
            'status' => ClinicVisit::STATUS_OPEN,
            'refer_to' => $data['refer_to'] ?? null,
            'notes' => $data['notes'] ?? null,
            'attending_user_id' => $data['attending_user_id'] ?? null,
            'recorded_by' => $recordedBy?->getKey(),
        ]);
        $this->audit->record($school, 'health.clinic_visit.created', ClinicVisit::class, $visit->getKey(), [
            'student_id' => $student->getKey(),
        ]);

        return $visit;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateClinicVisit(School $school, ClinicVisit $visit, array $data): ClinicVisit
    {
        $this->assertSchool($school, $visit);
        abort_unless($visit->status === ClinicVisit::STATUS_OPEN, 422, 'A closed clinic visit cannot be updated.');
        if (array_key_exists('attending_user_id', $data)) {
            $this->assertUserBelongs($school, $data['attending_user_id']);
        }
        if (array_key_exists('student_id', $data)) {
            Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
        }
        unset($data['status'], $data['closed_at']);
        $visit->update($data);
        $this->audit->record($school, 'health.clinic_visit.updated', ClinicVisit::class, $visit->getKey(), [
            'student_id' => $visit->student_id,
        ]);

        return $visit->refresh();
    }

    public function dischargeVisit(School $school, ClinicVisit $visit): ClinicVisit
    {
        return $this->closeVisit($school, $visit, ClinicVisit::STATUS_DISCHARGED, null);
    }

    public function referVisit(School $school, ClinicVisit $visit, ?string $referTo = null): ClinicVisit
    {
        $referTo = trim((string) ($referTo ?? $visit->refer_to ?? ''));
        abort_if($referTo === '', 422, 'A referral destination is required to refer a clinic visit.');

        return $this->closeVisit($school, $visit, ClinicVisit::STATUS_REFERRED, $referTo);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createIncident(School $school, array $data, ?User $reportedBy = null): HealthIncident
    {
        $type = $data['subject_type'] ?? HealthIncident::TYPE_STUDENT;
        abort_unless(in_array($type, HealthIncident::TYPES, true), 422, 'Unknown incident subject type.');

        $studentId = $type === HealthIncident::TYPE_STUDENT ? ($data['student_id'] ?? null) : null;
        $userId = $type === HealthIncident::TYPE_USER ? ($data['user_id'] ?? null) : null;
        abort_unless($studentId !== null || $userId !== null, 422, 'An incident subject (student or staff member) is required.');

        if ($studentId !== null) {
            Student::query()->where('school_id', $school->getKey())->whereKey($studentId)->firstOrFail();
        }
        if ($userId !== null) {
            $this->assertUserBelongs($school, $userId);
        }

        $incident = HealthIncident::create([
            'school_id' => $school->getKey(),
            'subject_type' => $type,
            'student_id' => $studentId,
            'user_id' => $userId,
            'incident_at' => $data['incident_at'],
            'location' => $data['location'] ?? null,
            'description' => trim((string) $data['description']),
            'severity' => $data['severity'] ?? 'low',
            'action_taken' => $data['action_taken'] ?? null,
            'status' => HealthIncident::STATUS_OPEN,
            'reported_by' => $reportedBy?->getKey(),
            'created_by' => $reportedBy?->getKey(),
        ]);
        $this->audit->record($school, 'health.incident.created', HealthIncident::class, $incident->getKey(), [
            'subject_type' => $type,
            'severity' => $incident->severity,
        ]);

        return $incident;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateIncident(School $school, HealthIncident $incident, array $data): HealthIncident
    {
        $this->assertSchool($school, $incident);
        abort_unless($incident->status !== HealthIncident::STATUS_CLOSED, 422, 'A closed incident cannot be updated.');
        unset($data['status'], $data['resolved_at']);
        $incident->update($data);
        $this->audit->record($school, 'health.incident.updated', HealthIncident::class, $incident->getKey());

        return $incident->refresh();
    }

    public function transitionIncident(School $school, HealthIncident $incident, string $status, ?string $resolutionNotes = null): HealthIncident
    {
        $this->assertSchool($school, $incident);
        abort_unless(in_array($status, HealthIncident::STATUSES, true), 422, 'Unknown incident status.');
        $allowed = self::INCIDENT_TRANSITIONS[$incident->status] ?? [];
        abort_unless(in_array($status, $allowed, true), 422, "An incident cannot move from {$incident->status} to {$status}.");

        if ($status === HealthIncident::STATUS_RESOLVED) {
            abort_if(trim((string) ($resolutionNotes ?? $incident->resolution_notes ?? '')) === '', 422, 'Resolution notes are required to resolve an incident.');
        }

        $updates = ['status' => $status];
        if ($resolutionNotes !== null && $resolutionNotes !== '') {
            $updates['resolution_notes'] = $resolutionNotes;
        }
        if ($status === HealthIncident::STATUS_RESOLVED) {
            $updates['resolved_at'] = now();
        }
        $incident->update($updates);
        $this->audit->record($school, 'health.incident.'.$status, HealthIncident::class, $incident->getKey());

        return $incident->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(School $school): array
    {
        return [
            'clinic_visits_today' => ClinicVisit::query()->where('school_id', $school->getKey())->whereDate('visited_at', now()->toDateString())->count(),
            'clinic_visits_open' => ClinicVisit::query()->where('school_id', $school->getKey())->where('status', ClinicVisit::STATUS_OPEN)->count(),
            'clinic_visits_referred' => ClinicVisit::query()->where('school_id', $school->getKey())->where('status', ClinicVisit::STATUS_REFERRED)->count(),
            'incidents_open' => HealthIncident::query()->where('school_id', $school->getKey())->whereIn('status', [HealthIncident::STATUS_OPEN, HealthIncident::STATUS_INVESTIGATING])->count(),
            'incidents_critical' => HealthIncident::query()->where('school_id', $school->getKey())->where('severity', 'critical')->where('status', '!=', HealthIncident::STATUS_CLOSED)->count(),
            'emergency_contacts_total' => EmergencyContact::query()->where('school_id', $school->getKey())->count(),
            'students_with_medical_records' => StudentMedicalRecord::query()->where('school_id', $school->getKey())->distinct()->count('student_id'),
        ];
    }

    private function closeVisit(School $school, ClinicVisit $visit, string $status, ?string $referTo): ClinicVisit
    {
        $this->assertSchool($school, $visit);
        $allowed = self::VISIT_TRANSITIONS[$visit->status] ?? [];
        abort_unless(in_array($status, $allowed, true), 422, "A clinic visit cannot move from {$visit->status} to {$status}.");

        $visit->update([
            'status' => $status,
            'refer_to' => $referTo ?? $visit->refer_to,
            'closed_at' => now(),
        ]);
        $this->audit->record($school, 'health.clinic_visit.'.$status, ClinicVisit::class, $visit->getKey(), [
            'student_id' => $visit->student_id,
        ]);

        return $visit->refresh();
    }

    private function demotePrimaryContacts(School $school, Student $student, ?int $exceptId = null): void
    {
        EmergencyContact::query()
            ->where('school_id', $school->getKey())
            ->where('student_id', $student->getKey())
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->update(['is_primary' => false]);
    }

    private function assertStudentBelongs(School $school, Student $student): void
    {
        abort_unless((int) $student->school_id === (int) $school->getKey(), 404);
    }

    private function assertUserBelongs(School $school, mixed $userId): void
    {
        if ($userId === null || $userId === '') {
            return;
        }
        abort_unless(User::query()->where('school_id', $school->getKey())->whereKey($userId)->exists(), 422, 'The user does not belong to this school.');
    }

    private function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }
}

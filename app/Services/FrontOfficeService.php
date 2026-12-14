<?php

namespace App\Services;

use App\Models\AdmissionEnquiry;
use App\Models\CorrespondenceRecord;
use App\Models\FrontOfficeAppointment;
use App\Models\FrontOfficeComplaint;
use App\Models\PickupChangeRequest;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Models\VisitorPass;
use App\Services\SchoolAdmin\AuditService;

class FrontOfficeService
{
    /** @var array<string, list<string>> */
    private const ENQUIRY_TRANSITIONS = [
        AdmissionEnquiry::STATUS_NEW => [AdmissionEnquiry::STATUS_CONTACTED, AdmissionEnquiry::STATUS_LOST, AdmissionEnquiry::STATUS_CLOSED],
        AdmissionEnquiry::STATUS_CONTACTED => [AdmissionEnquiry::STATUS_VISITED, AdmissionEnquiry::STATUS_APPLIED, AdmissionEnquiry::STATUS_LOST, AdmissionEnquiry::STATUS_CLOSED],
        AdmissionEnquiry::STATUS_VISITED => [AdmissionEnquiry::STATUS_APPLIED, AdmissionEnquiry::STATUS_CONVERTED, AdmissionEnquiry::STATUS_LOST, AdmissionEnquiry::STATUS_CLOSED],
        AdmissionEnquiry::STATUS_APPLIED => [AdmissionEnquiry::STATUS_CONVERTED, AdmissionEnquiry::STATUS_LOST],
        AdmissionEnquiry::STATUS_CONVERTED => [],
        AdmissionEnquiry::STATUS_LOST => [],
        AdmissionEnquiry::STATUS_CLOSED => [],
    ];

    /** @var array<string, list<string>> */
    private const APPOINTMENT_TRANSITIONS = [
        FrontOfficeAppointment::STATUS_REQUESTED => [FrontOfficeAppointment::STATUS_CONFIRMED, FrontOfficeAppointment::STATUS_CANCELLED],
        FrontOfficeAppointment::STATUS_CONFIRMED => [FrontOfficeAppointment::STATUS_COMPLETED, FrontOfficeAppointment::STATUS_CANCELLED, FrontOfficeAppointment::STATUS_NO_SHOW],
        FrontOfficeAppointment::STATUS_COMPLETED => [],
        FrontOfficeAppointment::STATUS_CANCELLED => [],
        FrontOfficeAppointment::STATUS_NO_SHOW => [],
    ];

    /** @var array<string, list<string>> */
    private const COMPLAINT_TRANSITIONS = [
        FrontOfficeComplaint::STATUS_OPEN => [FrontOfficeComplaint::STATUS_IN_PROGRESS, FrontOfficeComplaint::STATUS_REJECTED],
        FrontOfficeComplaint::STATUS_IN_PROGRESS => [FrontOfficeComplaint::STATUS_RESOLVED, FrontOfficeComplaint::STATUS_REJECTED],
        FrontOfficeComplaint::STATUS_RESOLVED => [FrontOfficeComplaint::STATUS_CLOSED],
        FrontOfficeComplaint::STATUS_CLOSED => [],
        FrontOfficeComplaint::STATUS_REJECTED => [],
    ];

    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEnquiry(School $school, array $data): AdmissionEnquiry
    {
        $this->assertBranchBelongs($school, $data['branch_id'] ?? null);

        $enquiry = AdmissionEnquiry::create([
            'school_id' => $school->getKey(),
            'branch_id' => $data['branch_id'] ?? null,
            'name' => trim((string) $data['name']),
            'guardian_name' => $data['guardian_name'] ?? null,
            'contact' => $data['contact'] ?? null,
            'class_name' => $data['class_name'] ?? null,
            'source' => $data['source'] ?? null,
            'follow_up_at' => $data['follow_up_at'] ?? null,
            'status' => AdmissionEnquiry::STATUS_NEW,
            'notes' => $data['notes'] ?? null,
        ]);
        $this->audit->record($school, 'front_office.enquiry.created', AdmissionEnquiry::class, $enquiry->getKey());

        return $enquiry;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEnquiry(School $school, AdmissionEnquiry $enquiry, array $data): AdmissionEnquiry
    {
        $this->assertSchool($school, $enquiry);
        if (array_key_exists('branch_id', $data)) {
            $this->assertBranchBelongs($school, $data['branch_id']);
        }
        unset($data['status']);
        $enquiry->update($data);
        $this->audit->record($school, 'front_office.enquiry.updated', AdmissionEnquiry::class, $enquiry->getKey());

        return $enquiry->refresh();
    }

    public function updateEnquiryStatus(School $school, AdmissionEnquiry $enquiry, string $status): AdmissionEnquiry
    {
        $this->assertSchool($school, $enquiry);
        abort_unless(in_array($status, AdmissionEnquiry::STATUSES, true), 422, 'Unknown enquiry status.');
        $allowed = self::ENQUIRY_TRANSITIONS[$enquiry->status] ?? [];
        abort_unless(in_array($status, $allowed, true), 422, "An enquiry cannot move from {$enquiry->status} to {$status}.");

        $enquiry->update(['status' => $status]);
        $this->audit->record($school, 'front_office.enquiry.status_updated', AdmissionEnquiry::class, $enquiry->getKey(), [
            'status' => $status,
        ]);

        return $enquiry->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createVisitorPass(School $school, array $data, ?User $createdBy = null): VisitorPass
    {
        $this->assertUserBelongs($school, $data['host_user_id'] ?? null);
        $this->assertStudentBelongs($school, $data['student_id'] ?? null);

        $pass = VisitorPass::create([
            'school_id' => $school->getKey(),
            'pass_number' => $data['pass_number'] ?? $this->nextNumber($school, VisitorPass::class, 'pass_number', 'VP'),
            'visitor_name' => trim((string) $data['visitor_name']),
            'contact' => $data['contact'] ?? null,
            'purpose' => $data['purpose'] ?? null,
            'host_user_id' => $data['host_user_id'] ?? null,
            'student_id' => $data['student_id'] ?? null,
            'expected_at' => $data['expected_at'] ?? null,
            'status' => VisitorPass::STATUS_EXPECTED,
            'notes' => $data['notes'] ?? null,
            'created_by' => $createdBy?->getKey(),
        ]);
        $this->audit->record($school, 'front_office.visitor_pass.created', VisitorPass::class, $pass->getKey());

        return $pass;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateVisitorPass(School $school, VisitorPass $pass, array $data): VisitorPass
    {
        $this->assertSchool($school, $pass);
        abort_if(in_array($pass->status, [VisitorPass::STATUS_CHECKED_OUT, VisitorPass::STATUS_CANCELLED], true), 422, 'A checked-out or cancelled pass cannot be updated.');
        if (array_key_exists('host_user_id', $data)) {
            $this->assertUserBelongs($school, $data['host_user_id']);
        }
        if (array_key_exists('student_id', $data)) {
            $this->assertStudentBelongs($school, $data['student_id']);
        }
        unset($data['status'], $data['checked_in_at'], $data['checked_out_at']);
        $pass->update($data);
        $this->audit->record($school, 'front_office.visitor_pass.updated', VisitorPass::class, $pass->getKey());

        return $pass->refresh();
    }

    public function checkInVisitor(School $school, VisitorPass $pass): VisitorPass
    {
        $this->assertSchool($school, $pass);
        abort_unless($pass->status === VisitorPass::STATUS_EXPECTED, 422, 'Only an expected visitor pass can be checked in.');

        $pass->update([
            'status' => VisitorPass::STATUS_CHECKED_IN,
            'checked_in_at' => now(),
        ]);
        $this->audit->record($school, 'front_office.visitor_pass.checked_in', VisitorPass::class, $pass->getKey());

        return $pass->refresh();
    }

    public function checkOutVisitor(School $school, VisitorPass $pass): VisitorPass
    {
        $this->assertSchool($school, $pass);
        abort_unless($pass->status === VisitorPass::STATUS_CHECKED_IN, 422, 'Only a checked-in visitor can be checked out.');

        $pass->update([
            'status' => VisitorPass::STATUS_CHECKED_OUT,
            'checked_out_at' => now(),
        ]);
        $this->audit->record($school, 'front_office.visitor_pass.checked_out', VisitorPass::class, $pass->getKey());

        return $pass->refresh();
    }

    public function cancelVisitorPass(School $school, VisitorPass $pass): VisitorPass
    {
        $this->assertSchool($school, $pass);
        abort_unless($pass->status === VisitorPass::STATUS_EXPECTED, 422, 'Only an expected visitor pass can be cancelled.');

        $pass->update(['status' => VisitorPass::STATUS_CANCELLED]);
        $this->audit->record($school, 'front_office.visitor_pass.cancelled', VisitorPass::class, $pass->getKey());

        return $pass->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createAppointment(School $school, array $data, ?User $createdBy = null): FrontOfficeAppointment
    {
        $this->assertStudentBelongs($school, $data['student_id'] ?? null);
        $this->assertUserBelongs($school, $data['host_user_id'] ?? null);
        abort_if(
            ! empty($data['ends_at']) && ! empty($data['scheduled_at'])
            && strtotime((string) $data['ends_at']) < strtotime((string) $data['scheduled_at']),
            422,
            'Appointment end cannot be before its start.'
        );

        $appointment = FrontOfficeAppointment::create([
            'school_id' => $school->getKey(),
            'title' => trim((string) $data['title']),
            'requester_name' => trim((string) $data['requester_name']),
            'requester_contact' => $data['requester_contact'] ?? null,
            'requester_type' => $data['requester_type'] ?? 'parent',
            'student_id' => $data['student_id'] ?? null,
            'host_user_id' => $data['host_user_id'] ?? null,
            'scheduled_at' => $data['scheduled_at'],
            'ends_at' => $data['ends_at'] ?? null,
            'status' => FrontOfficeAppointment::STATUS_REQUESTED,
            'purpose' => $data['purpose'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => $createdBy?->getKey(),
        ]);
        $this->audit->record($school, 'front_office.appointment.created', FrontOfficeAppointment::class, $appointment->getKey());

        return $appointment;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAppointment(School $school, FrontOfficeAppointment $appointment, array $data): FrontOfficeAppointment
    {
        $this->assertSchool($school, $appointment);
        if (array_key_exists('student_id', $data)) {
            $this->assertStudentBelongs($school, $data['student_id']);
        }
        if (array_key_exists('host_user_id', $data)) {
            $this->assertUserBelongs($school, $data['host_user_id']);
        }
        $startsAt = $data['scheduled_at'] ?? $appointment->scheduled_at;
        $endsAt = $data['ends_at'] ?? optional($appointment->ends_at)->toDateTimeString();
        abort_if(
            $endsAt !== null && $startsAt !== null && strtotime((string) $endsAt) < strtotime((string) $startsAt),
            422,
            'Appointment end cannot be before its start.'
        );
        unset($data['status']);
        $appointment->update($data);
        $this->audit->record($school, 'front_office.appointment.updated', FrontOfficeAppointment::class, $appointment->getKey());

        return $appointment->refresh();
    }

    public function updateAppointmentStatus(School $school, FrontOfficeAppointment $appointment, string $status): FrontOfficeAppointment
    {
        $this->assertSchool($school, $appointment);
        abort_unless(in_array($status, FrontOfficeAppointment::STATUSES, true), 422, 'Unknown appointment status.');
        $allowed = self::APPOINTMENT_TRANSITIONS[$appointment->status] ?? [];
        abort_unless(in_array($status, $allowed, true), 422, "An appointment cannot move from {$appointment->status} to {$status}.");

        $appointment->update(['status' => $status]);
        $this->audit->record($school, 'front_office.appointment.status_updated', FrontOfficeAppointment::class, $appointment->getKey(), [
            'status' => $status,
        ]);

        return $appointment->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createComplaint(School $school, array $data, ?User $createdBy = null): FrontOfficeComplaint
    {
        $this->assertStudentBelongs($school, $data['student_id'] ?? null);
        $this->assertUserBelongs($school, $data['assigned_to'] ?? null);

        $complaint = FrontOfficeComplaint::create([
            'school_id' => $school->getKey(),
            'complaint_number' => $data['complaint_number'] ?? $this->nextNumber($school, FrontOfficeComplaint::class, 'complaint_number', 'CMP'),
            'complainant_name' => trim((string) $data['complainant_name']),
            'contact' => $data['contact'] ?? null,
            'category' => $data['category'] ?? 'general',
            'subject' => trim((string) $data['subject']),
            'description' => trim((string) $data['description']),
            'student_id' => $data['student_id'] ?? null,
            'assigned_to' => $data['assigned_to'] ?? null,
            'status' => FrontOfficeComplaint::STATUS_OPEN,
            'created_by' => $createdBy?->getKey(),
        ]);
        $this->audit->record($school, 'front_office.complaint.created', FrontOfficeComplaint::class, $complaint->getKey());

        return $complaint;
    }

    public function assignComplaint(School $school, FrontOfficeComplaint $complaint, User $assignee): FrontOfficeComplaint
    {
        $this->assertSchool($school, $complaint);
        $this->assertUserBelongs($school, $assignee->getKey());
        abort_if(in_array($complaint->status, [FrontOfficeComplaint::STATUS_CLOSED, FrontOfficeComplaint::STATUS_REJECTED], true), 422, 'A closed or rejected complaint cannot be assigned.');

        $complaint->update([
            'assigned_to' => $assignee->getKey(),
            'status' => $complaint->status === FrontOfficeComplaint::STATUS_OPEN ? FrontOfficeComplaint::STATUS_IN_PROGRESS : $complaint->status,
        ]);
        $this->audit->record($school, 'front_office.complaint.assigned', FrontOfficeComplaint::class, $complaint->getKey(), [
            'assigned_to' => $assignee->getKey(),
        ]);

        return $complaint->refresh();
    }

    public function updateComplaintStatus(School $school, FrontOfficeComplaint $complaint, string $status): FrontOfficeComplaint
    {
        $this->assertSchool($school, $complaint);
        abort_unless(in_array($status, FrontOfficeComplaint::STATUSES, true), 422, 'Unknown complaint status.');
        abort_if($status === FrontOfficeComplaint::STATUS_RESOLVED, 422, 'Use the resolve action with a resolution note.');
        $allowed = self::COMPLAINT_TRANSITIONS[$complaint->status] ?? [];
        abort_unless(in_array($status, $allowed, true), 422, "A complaint cannot move from {$complaint->status} to {$status}.");

        $complaint->update(['status' => $status]);
        $this->audit->record($school, 'front_office.complaint.status_updated', FrontOfficeComplaint::class, $complaint->getKey(), [
            'status' => $status,
        ]);

        return $complaint->refresh();
    }

    public function resolveComplaint(School $school, FrontOfficeComplaint $complaint, string $resolution, ?User $resolver = null): FrontOfficeComplaint
    {
        $this->assertSchool($school, $complaint);
        abort_unless($complaint->status === FrontOfficeComplaint::STATUS_IN_PROGRESS, 422, 'Only an in-progress complaint can be resolved.');

        $complaint->update([
            'status' => FrontOfficeComplaint::STATUS_RESOLVED,
            'resolution' => trim($resolution),
            'resolved_by' => $resolver?->getKey(),
            'resolved_at' => now(),
        ]);
        $this->audit->record($school, 'front_office.complaint.resolved', FrontOfficeComplaint::class, $complaint->getKey());

        return $complaint->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCorrespondence(School $school, array $data, ?User $filedBy = null): CorrespondenceRecord
    {
        $record = CorrespondenceRecord::create([
            'school_id' => $school->getKey(),
            'reference_number' => $data['reference_number'] ?? $this->nextNumber($school, CorrespondenceRecord::class, 'reference_number', 'COR'),
            'direction' => $data['direction'] ?? CorrespondenceRecord::DIRECTION_INBOUND,
            'subject' => trim((string) $data['subject']),
            'summary' => $data['summary'] ?? null,
            'correspondent_name' => trim((string) $data['correspondent_name']),
            'contact' => $data['contact'] ?? null,
            'channel' => $data['channel'] ?? 'letter',
            'correspondent_date' => $data['correspondent_date'] ?? now()->toDateString(),
            'status' => $data['status'] ?? CorrespondenceRecord::STATUS_FILED,
            'notes' => $data['notes'] ?? null,
            'filed_by' => $filedBy?->getKey(),
        ]);
        $this->audit->record($school, 'front_office.correspondence.created', CorrespondenceRecord::class, $record->getKey());

        return $record;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCorrespondence(School $school, CorrespondenceRecord $record, array $data): CorrespondenceRecord
    {
        $this->assertSchool($school, $record);
        $record->update($data);
        $this->audit->record($school, 'front_office.correspondence.updated', CorrespondenceRecord::class, $record->getKey());

        return $record->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPickupRequest(School $school, Student $student, array $data, ?User $createdBy = null): PickupChangeRequest
    {
        $this->assertStudentBelongs($school, $student->getKey());

        $request = PickupChangeRequest::create([
            'school_id' => $school->getKey(),
            'student_id' => $student->getKey(),
            'requested_by_name' => trim((string) $data['requested_by_name']),
            'contact' => $data['contact'] ?? null,
            'authorized_person_name' => trim((string) $data['authorized_person_name']),
            'relationship' => $data['relationship'] ?? null,
            'reason' => $data['reason'] ?? null,
            'requested_date' => $data['requested_date'] ?? now()->toDateString(),
            'status' => PickupChangeRequest::STATUS_PENDING,
            'created_by' => $createdBy?->getKey(),
        ]);
        $this->audit->record($school, 'front_office.pickup_request.created', PickupChangeRequest::class, $request->getKey(), [
            'student_id' => $student->getKey(),
        ]);

        return $request;
    }

    public function reviewPickupRequest(School $school, PickupChangeRequest $request, string $decision, ?string $reviewNotes = null, ?User $reviewer = null): PickupChangeRequest
    {
        $this->assertSchool($school, $request);
        abort_unless(in_array($decision, [PickupChangeRequest::STATUS_APPROVED, PickupChangeRequest::STATUS_REJECTED], true), 422, 'Decision must be approved or rejected.');
        abort_unless($request->status === PickupChangeRequest::STATUS_PENDING, 422, 'This pickup request has already been reviewed.');

        $request->update([
            'status' => $decision,
            'reviewed_by' => $reviewer?->getKey(),
            'reviewed_at' => now(),
            'review_notes' => $reviewNotes,
        ]);
        $this->audit->record($school, 'front_office.pickup_request_'.$decision, PickupChangeRequest::class, $request->getKey());

        return $request->refresh();
    }

    public function completePickupRequest(School $school, PickupChangeRequest $request): PickupChangeRequest
    {
        $this->assertSchool($school, $request);
        abort_unless($request->status === PickupChangeRequest::STATUS_APPROVED, 422, 'Only an approved pickup request can be completed.');

        $request->update(['status' => PickupChangeRequest::STATUS_COMPLETED]);
        $this->audit->record($school, 'front_office.pickup_request.completed', PickupChangeRequest::class, $request->getKey());

        return $request->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(School $school): array
    {
        return [
            'enquiries_new' => AdmissionEnquiry::query()->where('school_id', $school->getKey())->where('status', AdmissionEnquiry::STATUS_NEW)->count(),
            'enquiries_open' => AdmissionEnquiry::query()->where('school_id', $school->getKey())->whereIn('status', [AdmissionEnquiry::STATUS_NEW, AdmissionEnquiry::STATUS_CONTACTED, AdmissionEnquiry::STATUS_VISITED])->count(),
            'visitors_expected' => VisitorPass::query()->where('school_id', $school->getKey())->where('status', VisitorPass::STATUS_EXPECTED)->count(),
            'visitors_checked_in' => VisitorPass::query()->where('school_id', $school->getKey())->where('status', VisitorPass::STATUS_CHECKED_IN)->count(),
            'appointments_today' => FrontOfficeAppointment::query()->where('school_id', $school->getKey())->whereDate('scheduled_at', now()->toDateString())->whereIn('status', [FrontOfficeAppointment::STATUS_REQUESTED, FrontOfficeAppointment::STATUS_CONFIRMED])->count(),
            'appointments_pending' => FrontOfficeAppointment::query()->where('school_id', $school->getKey())->where('status', FrontOfficeAppointment::STATUS_REQUESTED)->count(),
            'complaints_open' => FrontOfficeComplaint::query()->where('school_id', $school->getKey())->where('status', FrontOfficeComplaint::STATUS_OPEN)->count(),
            'complaints_in_progress' => FrontOfficeComplaint::query()->where('school_id', $school->getKey())->where('status', FrontOfficeComplaint::STATUS_IN_PROGRESS)->count(),
            'correspondence_action_required' => CorrespondenceRecord::query()->where('school_id', $school->getKey())->where('status', CorrespondenceRecord::STATUS_ACTION_REQUIRED)->count(),
            'pickup_pending' => PickupChangeRequest::query()->where('school_id', $school->getKey())->where('status', PickupChangeRequest::STATUS_PENDING)->count(),
        ];
    }

    private function nextNumber(School $school, string $model, string $column, string $prefix): string
    {
        $yearPrefix = $prefix.'-'.now()->format('Y').'-';
        $count = $model::query()->where('school_id', $school->getKey())->where($column, 'like', $yearPrefix.'%')->count();

        return $yearPrefix.str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
    }

    private function assertBranchBelongs(School $school, mixed $branchId): void
    {
        if ($branchId === null || $branchId === '') {
            return;
        }
        abort_unless($school->branches()->whereKey($branchId)->exists(), 422, 'The branch does not belong to this school.');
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

    private function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }
}

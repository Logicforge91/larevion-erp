<?php

namespace App\Http\Controllers;

use App\Models\AdmissionEnquiry;
use App\Models\CorrespondenceRecord;
use App\Models\FrontOfficeAppointment;
use App\Models\FrontOfficeComplaint;
use App\Models\PickupChangeRequest;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Models\VisitorPass;
use App\Services\FrontOfficeService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FrontOfficeController extends Controller
{
    public function __construct(
        private readonly FrontOfficeService $frontOffice,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeEnquiry(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->enquiryRules($school));
        $this->frontOffice->createEnquiry($school, $data);

        return back()->with('status', 'Enquiry recorded.');
    }

    public function updateEnquiry(Request $request, int $enquiry): RedirectResponse
    {
        $school = $this->school();
        $model = AdmissionEnquiry::query()->where('school_id', $school->getKey())->whereKey($enquiry)->firstOrFail();
        $data = $request->validate($this->enquiryRules($school, updating: true));
        $this->frontOffice->updateEnquiry($school, $model, $data);

        return back()->with('status', 'Enquiry updated.');
    }

    public function updateEnquiryStatus(Request $request, int $enquiry): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['status' => ['required', Rule::in(AdmissionEnquiry::STATUSES)]]);
        $model = AdmissionEnquiry::query()->where('school_id', $school->getKey())->whereKey($enquiry)->firstOrFail();
        $this->frontOffice->updateEnquiryStatus($school, $model, $data['status']);

        return back()->with('status', 'Enquiry status updated.');
    }

    public function storeVisitorPass(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->visitorPassRules($school));
        $this->frontOffice->createVisitorPass($school, $data, $request->user());

        return back()->with('status', 'Visitor pass issued.');
    }

    public function updateVisitorPass(Request $request, int $pass): RedirectResponse
    {
        $school = $this->school();
        $model = VisitorPass::query()->where('school_id', $school->getKey())->whereKey($pass)->firstOrFail();
        $data = $request->validate($this->visitorPassRules($school, updating: true, passId: $pass));
        $this->frontOffice->updateVisitorPass($school, $model, $data);

        return back()->with('status', 'Visitor pass updated.');
    }

    public function checkInVisitor(Request $request, int $pass): RedirectResponse
    {
        $school = $this->school();
        $model = VisitorPass::query()->where('school_id', $school->getKey())->whereKey($pass)->firstOrFail();
        $this->frontOffice->checkInVisitor($school, $model);

        return back()->with('status', 'Visitor checked in.');
    }

    public function checkOutVisitor(Request $request, int $pass): RedirectResponse
    {
        $school = $this->school();
        $model = VisitorPass::query()->where('school_id', $school->getKey())->whereKey($pass)->firstOrFail();
        $this->frontOffice->checkOutVisitor($school, $model);

        return back()->with('status', 'Visitor checked out.');
    }

    public function cancelVisitorPass(Request $request, int $pass): RedirectResponse
    {
        $school = $this->school();
        $model = VisitorPass::query()->where('school_id', $school->getKey())->whereKey($pass)->firstOrFail();
        $this->frontOffice->cancelVisitorPass($school, $model);

        return back()->with('status', 'Visitor pass cancelled.');
    }

    public function storeAppointment(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->appointmentRules($school));
        $this->frontOffice->createAppointment($school, $data, $request->user());

        return back()->with('status', 'Appointment requested.');
    }

    public function updateAppointment(Request $request, int $appointment): RedirectResponse
    {
        $school = $this->school();
        $model = FrontOfficeAppointment::query()->where('school_id', $school->getKey())->whereKey($appointment)->firstOrFail();
        $data = $request->validate($this->appointmentRules($school, updating: true));
        $this->frontOffice->updateAppointment($school, $model, $data);

        return back()->with('status', 'Appointment updated.');
    }

    public function updateAppointmentStatus(Request $request, int $appointment): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['status' => ['required', Rule::in(FrontOfficeAppointment::STATUSES)]]);
        $model = FrontOfficeAppointment::query()->where('school_id', $school->getKey())->whereKey($appointment)->firstOrFail();
        $this->frontOffice->updateAppointmentStatus($school, $model, $data['status']);

        return back()->with('status', 'Appointment status updated.');
    }

    public function storeComplaint(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->complaintRules($school));
        $this->frontOffice->createComplaint($school, $data, $request->user());

        return back()->with('status', 'Complaint recorded.');
    }

    public function assignComplaint(Request $request, int $complaint): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'assigned_to' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ]);
        $model = FrontOfficeComplaint::query()->where('school_id', $school->getKey())->whereKey($complaint)->firstOrFail();
        $assignee = User::query()->where('school_id', $school->getKey())->whereKey($data['assigned_to'])->firstOrFail();
        $this->frontOffice->assignComplaint($school, $model, $assignee);

        return back()->with('status', 'Complaint assigned.');
    }

    public function updateComplaintStatus(Request $request, int $complaint): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['status' => ['required', Rule::in(FrontOfficeComplaint::STATUSES)]]);
        $model = FrontOfficeComplaint::query()->where('school_id', $school->getKey())->whereKey($complaint)->firstOrFail();
        $this->frontOffice->updateComplaintStatus($school, $model, $data['status']);

        return back()->with('status', 'Complaint status updated.');
    }

    public function resolveComplaint(Request $request, int $complaint): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['resolution' => ['required', 'string', 'max:5000']]);
        $model = FrontOfficeComplaint::query()->where('school_id', $school->getKey())->whereKey($complaint)->firstOrFail();
        $this->frontOffice->resolveComplaint($school, $model, $data['resolution'], $request->user());

        return back()->with('status', 'Complaint resolved.');
    }

    public function storeCorrespondence(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->correspondenceRules($school));
        $this->frontOffice->createCorrespondence($school, $data, $request->user());

        return back()->with('status', 'Correspondence filed.');
    }

    public function updateCorrespondence(Request $request, int $record): RedirectResponse
    {
        $school = $this->school();
        $model = CorrespondenceRecord::query()->where('school_id', $school->getKey())->whereKey($record)->firstOrFail();
        $data = $request->validate($this->correspondenceRules($school, updating: true, recordId: $record));
        $this->frontOffice->updateCorrespondence($school, $model, $data);

        return back()->with('status', 'Correspondence updated.');
    }

    public function storePickupRequest(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->pickupRules($school));
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
        $this->frontOffice->createPickupRequest($school, $student, $data, $request->user());

        return back()->with('status', 'Pickup request recorded.');
    }

    public function reviewPickupRequest(Request $request, int $pickup): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:255'],
        ]);
        $model = PickupChangeRequest::query()->where('school_id', $school->getKey())->whereKey($pickup)->firstOrFail();
        $this->frontOffice->reviewPickupRequest($school, $model, $data['decision'], $data['review_notes'] ?? null, $request->user());

        return back()->with('status', 'Pickup request reviewed.');
    }

    public function completePickupRequest(Request $request, int $pickup): RedirectResponse
    {
        $school = $this->school();
        $model = PickupChangeRequest::query()->where('school_id', $school->getKey())->whereKey($pickup)->firstOrFail();
        $this->frontOffice->completePickupRequest($school, $model);

        return back()->with('status', 'Pickup request completed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function enquiryRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'name' => [$required, 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:80'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:50'],
            'follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function visitorPassRules(School $school, bool $updating = false, ?int $passId = null): array
    {
        $required = $updating ? 'sometimes' : 'required';
        $unique = Rule::unique('visitor_passes', 'pass_number')->where('school_id', $school->getKey());
        if ($passId !== null) {
            $unique->ignore($passId);
        }

        return [
            'pass_number' => ['nullable', 'string', 'max:40', $unique],
            'visitor_name' => [$required, 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:80'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'host_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'expected_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function appointmentRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'title' => [$required, 'string', 'max:180'],
            'requester_name' => [$required, 'string', 'max:120'],
            'requester_contact' => ['nullable', 'string', 'max:80'],
            'requester_type' => ['sometimes', Rule::in(FrontOfficeAppointment::REQUESTER_TYPES)],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'host_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'scheduled_at' => [$required, 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:scheduled_at'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function complaintRules(School $school): array
    {
        return [
            'complaint_number' => ['nullable', 'string', 'max:40', Rule::unique('front_office_complaints', 'complaint_number')->where('school_id', $school->getKey())],
            'complainant_name' => ['required', 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:80'],
            'category' => ['sometimes', 'string', 'max:60'],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function correspondenceRules(School $school, bool $updating = false, ?int $recordId = null): array
    {
        $required = $updating ? 'sometimes' : 'required';
        $unique = Rule::unique('correspondence_records', 'reference_number')->where('school_id', $school->getKey());
        if ($recordId !== null) {
            $unique->ignore($recordId);
        }

        return [
            'reference_number' => ['nullable', 'string', 'max:60', $unique],
            'direction' => ['sometimes', Rule::in(CorrespondenceRecord::DIRECTIONS)],
            'subject' => [$required, 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'correspondent_name' => [$required, 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:80'],
            'channel' => ['sometimes', Rule::in(CorrespondenceRecord::CHANNELS)],
            'correspondent_date' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(CorrespondenceRecord::STATUSES)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function pickupRules(School $school): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'requested_by_name' => ['required', 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:80'],
            'authorized_person_name' => ['required', 'string', 'max:120'],
            'relationship' => ['nullable', 'string', 'max:80'],
            'reason' => ['nullable', 'string', 'max:255'],
            'requested_date' => ['nullable', 'date'],
        ];
    }

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using front office management.');

        return $school;
    }
}

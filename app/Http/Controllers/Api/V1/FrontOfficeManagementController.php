<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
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
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FrontOfficeManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(private readonly FrontOfficeService $frontOffice) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->frontOffice->dashboardStats($school)]);
    }

    public function enquiries(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = AdmissionEnquiry::query()->where('school_id', $school->getKey())->with('branch')->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->integer('branch_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeEnquiry(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->enquiryRules($school));

        return response()->json(['data' => $this->frontOffice->createEnquiry($school, $data)->load('branch')], 201);
    }

    public function updateEnquiry(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $enquiry = AdmissionEnquiry::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->enquiryRules($school, updating: true));

        return response()->json(['data' => $this->frontOffice->updateEnquiry($school, $enquiry, $data)->load('branch')]);
    }

    public function updateEnquiryStatus(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['status' => ['required', Rule::in(AdmissionEnquiry::STATUSES)]]);
        $enquiry = AdmissionEnquiry::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->frontOffice->updateEnquiryStatus($school, $enquiry, $data['status'])->load('branch')]);
    }

    public function visitorPasses(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = VisitorPass::query()->where('school_id', $school->getKey())->with(['host', 'student', 'creator'])->latest('expected_at')->latest('id');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeVisitorPass(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->visitorPassRules($school));

        return response()->json(['data' => $this->frontOffice->createVisitorPass($school, $data, $request->user())->load(['host', 'student'])], 201);
    }

    public function updateVisitorPass(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $pass = VisitorPass::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->visitorPassRules($school, updating: true, passId: $id));

        return response()->json(['data' => $this->frontOffice->updateVisitorPass($school, $pass, $data)->load(['host', 'student'])]);
    }

    public function checkInVisitor(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $pass = VisitorPass::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->frontOffice->checkInVisitor($school, $pass)->load(['host', 'student'])]);
    }

    public function checkOutVisitor(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $pass = VisitorPass::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->frontOffice->checkOutVisitor($school, $pass)->load(['host', 'student'])]);
    }

    public function cancelVisitorPass(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $pass = VisitorPass::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->frontOffice->cancelVisitorPass($school, $pass)->load(['host', 'student'])]);
    }

    public function appointments(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = FrontOfficeAppointment::query()->where('school_id', $school->getKey())->with(['student', 'host', 'creator'])->orderBy('scheduled_at')->latest('id');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('host_user_id')) {
            $query->where('host_user_id', $request->integer('host_user_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeAppointment(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->appointmentRules($school));

        return response()->json(['data' => $this->frontOffice->createAppointment($school, $data, $request->user())->load(['student', 'host'])], 201);
    }

    public function updateAppointment(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $appointment = FrontOfficeAppointment::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->appointmentRules($school, updating: true));

        return response()->json(['data' => $this->frontOffice->updateAppointment($school, $appointment, $data)->load(['student', 'host'])]);
    }

    public function updateAppointmentStatus(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['status' => ['required', Rule::in(FrontOfficeAppointment::STATUSES)]]);
        $appointment = FrontOfficeAppointment::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->frontOffice->updateAppointmentStatus($school, $appointment, $data['status'])->load(['student', 'host'])]);
    }

    public function complaints(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = FrontOfficeComplaint::query()->where('school_id', $school->getKey())->with(['student', 'assignee', 'resolver', 'creator'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->integer('assigned_to'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeComplaint(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->complaintRules($school));

        return response()->json(['data' => $this->frontOffice->createComplaint($school, $data, $request->user())->load(['student', 'assignee'])], 201);
    }

    public function assignComplaint(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'assigned_to' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ]);
        $complaint = FrontOfficeComplaint::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $assignee = User::query()->where('school_id', $school->getKey())->whereKey($data['assigned_to'])->firstOrFail();

        return response()->json(['data' => $this->frontOffice->assignComplaint($school, $complaint, $assignee)->load(['student', 'assignee'])]);
    }

    public function updateComplaintStatus(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['status' => ['required', Rule::in(FrontOfficeComplaint::STATUSES)]]);
        $complaint = FrontOfficeComplaint::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->frontOffice->updateComplaintStatus($school, $complaint, $data['status'])->load(['student', 'assignee'])]);
    }

    public function resolveComplaint(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['resolution' => ['required', 'string', 'max:5000']]);
        $complaint = FrontOfficeComplaint::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->frontOffice->resolveComplaint($school, $complaint, $data['resolution'], $request->user())->load(['student', 'assignee', 'resolver'])]);
    }

    public function correspondence(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = CorrespondenceRecord::query()->where('school_id', $school->getKey())->with('filer')->latest('correspondent_date')->latest('id');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('direction')) {
            $query->where('direction', $request->string('direction')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeCorrespondence(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->correspondenceRules($school));

        return response()->json(['data' => $this->frontOffice->createCorrespondence($school, $data, $request->user())->load('filer')], 201);
    }

    public function updateCorrespondence(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $record = CorrespondenceRecord::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->correspondenceRules($school, updating: true, recordId: $id));

        return response()->json(['data' => $this->frontOffice->updateCorrespondence($school, $record, $data)->load('filer')]);
    }

    public function pickupRequests(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = PickupChangeRequest::query()->where('school_id', $school->getKey())->with(['student', 'reviewer', 'creator'])->latest('requested_date')->latest('id');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storePickupRequest(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->pickupRules($school));
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();

        return response()->json(['data' => $this->frontOffice->createPickupRequest($school, $student, $data, $request->user())->load(['student', 'reviewer'])], 201);
    }

    public function reviewPickupRequest(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:255'],
        ]);
        $pickup = PickupChangeRequest::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->frontOffice->reviewPickupRequest($school, $pickup, $data['decision'], $data['review_notes'] ?? null, $request->user())->load(['student', 'reviewer'])]);
    }

    public function completePickupRequest(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $pickup = PickupChangeRequest::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->frontOffice->completePickupRequest($school, $pickup)->load(['student', 'reviewer'])]);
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
    private function complaintRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'complaint_number' => ['nullable', 'string', 'max:40', Rule::unique('front_office_complaints', 'complaint_number')->where('school_id', $school->getKey())],
            'complainant_name' => [$required, 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:80'],
            'category' => ['sometimes', 'string', 'max:60'],
            'subject' => [$required, 'string', 'max:180'],
            'description' => [$required, 'string', 'max:5000'],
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

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage front office records.');

        return $tenant->schools()->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request);
    }
}

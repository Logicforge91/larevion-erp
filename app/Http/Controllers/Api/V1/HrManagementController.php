<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Models\EmployeeCertification;
use App\Models\EmployeeOffboarding;
use App\Models\EmployeeOnboarding;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\LeaveApplication;
use App\Models\OnboardingTask;
use App\Models\School;
use App\Models\User;
use App\Services\HrService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HrManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(private readonly HrService $hr) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->hr->dashboardStats($school)]);
    }

    public function employees(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = User::query()->where('school_id', $school->getKey())
            ->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin', 'school_owner'])
            ->with(['department', 'designation'])->orderBy('name');
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }
        if ($request->filled('designation_id')) {
            $query->where('designation_id', $request->integer('designation_id'));
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function showEmployee(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $user = User::query()->where('school_id', $school->getKey())->whereKey($id)
            ->with(['department', 'designation', 'teacherProfile', 'certifications', 'onboardings.tasks', 'offboardings'])
            ->with(['leaveApplications' => fn ($query) => $query->latest('starts_on')])
            ->firstOrFail();

        return response()->json(['data' => $user]);
    }

    public function updateEmployee(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $user = User::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('school_id', $school->getKey())],
            'designation_id' => ['nullable', 'integer', Rule::exists('designations', 'id')->where('school_id', $school->getKey())],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json(['data' => $this->hr->updateEmployee($school, $user, $data)->load(['department', 'designation'])]);
    }

    public function designations(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = Designation::query()->where('school_id', $school->getKey())->with('department')->withCount('users')->orderBy('name');
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeDesignation(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->designationRules($school));

        return response()->json(['data' => $this->hr->createDesignation($school, $data)->load('department')], 201);
    }

    public function updateDesignation(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $designation = Designation::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->designationRules($school, updating: true, designationId: $id));

        return response()->json(['data' => $this->hr->updateDesignation($school, $designation, $data)->load('department')]);
    }

    public function assignDesignation(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ]);
        $designation = Designation::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $user = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();

        return response()->json(['data' => $this->hr->assignDesignation($school, $user, $designation)->load(['department', 'designation'])]);
    }

    public function certifications(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = EmployeeCertification::query()->where('school_id', $school->getKey())->with('user')->latest('expires_on');
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeCertification(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->certificationRules($school));
        $user = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();
        unset($data['user_id']);

        return response()->json(['data' => $this->hr->createCertification($school, $user, $data)->load('user')], 201);
    }

    public function updateCertification(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $certification = EmployeeCertification::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->certificationRules($school, updating: true));

        return response()->json(['data' => $this->hr->updateCertification($school, $certification, $data)->load('user')]);
    }

    public function jobOpenings(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = JobOpening::query()->where('school_id', $school->getKey())->with(['department', 'creator'])->withCount('applications')->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function showJobOpening(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $opening = JobOpening::query()->where('school_id', $school->getKey())->whereKey($id)
            ->with(['department', 'creator', 'applications.reviewer'])->firstOrFail();

        return response()->json(['data' => $opening]);
    }

    public function storeJobOpening(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->jobOpeningRules($school));

        return response()->json(['data' => $this->hr->createJobOpening($school, $data, $request->user())->load(['department', 'creator'])], 201);
    }

    public function updateJobOpening(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $opening = JobOpening::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->jobOpeningRules($school, updating: true));

        return response()->json(['data' => $this->hr->updateJobOpening($school, $opening, $data)->load(['department', 'creator'])]);
    }

    public function jobApplications(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = JobApplication::query()->where('school_id', $school->getKey())->with(['jobOpening', 'reviewer'])->latest('applied_at')->latest('id');
        if ($request->filled('job_opening_id')) {
            $query->where('job_opening_id', $request->integer('job_opening_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeJobApplication(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'job_opening_id' => ['required', 'integer', Rule::exists('job_openings', 'id')->where('school_id', $school->getKey())],
            'candidate_name' => ['required', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:60'],
            'applied_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $opening = JobOpening::query()->where('school_id', $school->getKey())->whereKey($data['job_opening_id'])->firstOrFail();

        return response()->json(['data' => $this->hr->createApplication($school, $opening, $data)->load(['jobOpening', 'reviewer'])], 201);
    }

    public function advanceJobApplication(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'status' => ['required', Rule::in(JobApplication::STATUSES)],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $application = JobApplication::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hr->advanceApplication($school, $application, $data['status'], $request->user(), $data['notes'] ?? null)->load(['jobOpening', 'reviewer'])]);
    }

    public function onboardings(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = EmployeeOnboarding::query()->where('school_id', $school->getKey())->with(['user', 'mentor', 'tasks'])->latest('start_date');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeOnboarding(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'job_application_id' => ['nullable', 'integer', Rule::exists('job_applications', 'id')->where('school_id', $school->getKey())],
            'mentor_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'start_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $user = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();

        return response()->json(['data' => $this->hr->createOnboarding($school, $user, $data, $request->user())->load(['user', 'mentor', 'tasks'])], 201);
    }

    public function storeOnboardingTask(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:60'],
            'is_required' => ['sometimes', 'boolean'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $onboarding = EmployeeOnboarding::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hr->addOnboardingTask($school, $onboarding, $data)], 201);
    }

    public function completeOnboardingTask(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $task = OnboardingTask::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hr->completeOnboardingTask($school, $task, $request->user())->load(['onboarding'])]);
    }

    public function offboardings(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = EmployeeOffboarding::query()->where('school_id', $school->getKey())->with(['user', 'initiator', 'reviewer'])->latest('last_working_day');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeOffboarding(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->offboardingRules($school));
        $user = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();
        unset($data['user_id']);

        return response()->json(['data' => $this->hr->createOffboarding($school, $user, $data, $request->user())->load(['user', 'initiator'])], 201);
    }

    public function updateOffboarding(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $offboarding = EmployeeOffboarding::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate([
            'exit_interview_notes' => ['nullable', 'string', 'max:5000'],
            'handover_notes' => ['nullable', 'string', 'max:5000'],
            'clearance_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        return response()->json(['data' => $this->hr->updateOffboardingNotes($school, $offboarding, $data)->load(['user', 'reviewer'])]);
    }

    public function approveOffboarding(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $offboarding = EmployeeOffboarding::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hr->approveOffboarding($school, $offboarding, $request->user())->load(['user', 'reviewer'])]);
    }

    public function completeOffboarding(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $offboarding = EmployeeOffboarding::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hr->completeOffboarding($school, $offboarding)->load(['user', 'reviewer'])]);
    }

    public function cancelOffboarding(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $offboarding = EmployeeOffboarding::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hr->cancelOffboarding($school, $offboarding, $request->user())->load(['user', 'reviewer'])]);
    }

    public function leaves(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = LeaveApplication::query()->where('school_id', $school->getKey())->whereNotNull('employee_id')
            ->with(['employee.department', 'employee.designation'])->latest('starts_on');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeLeave(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'leave_type' => ['required', 'string', 'max:50'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $employee = User::query()->where('school_id', $school->getKey())->whereKey($data['employee_id'])->firstOrFail();

        return response()->json(['data' => $this->hr->createLeave($school, $employee, $data)->load(['employee'])], 201);
    }

    public function reviewLeave(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $leave = LeaveApplication::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->hr->reviewLeave($school, $leave, $data['decision'], $data['review_note'] ?? null, $request->user())->load(['employee'])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function designationRules(School $school, bool $updating = false, ?int $designationId = null): array
    {
        $required = $updating ? 'sometimes' : 'required';
        $unique = Rule::unique('designations', 'name')->where('school_id', $school->getKey());
        if ($designationId !== null) {
            $unique->ignore($designationId);
        }

        return [
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('school_id', $school->getKey())],
            'name' => [$required, 'string', 'max:120', $unique],
            'code' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function certificationRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'user_id' => $updating ? ['sometimes', 'integer'] : ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'title' => [$required, 'string', 'max:180'],
            'issuer' => ['nullable', 'string', 'max:180'],
            'issued_on' => ['nullable', 'date'],
            'expires_on' => ['nullable', 'date', 'after_or_equal:issued_on'],
            'credential_id' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function jobOpeningRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('school_id', $school->getKey())],
            'title' => [$required, 'string', 'max:180'],
            'employment_type' => ['sometimes', Rule::in(JobOpening::EMPLOYMENT_TYPES)],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::in(JobOpening::STATUSES)],
            'application_deadline' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function offboardingRules(School $school): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'reason' => ['required', 'string', 'max:255'],
            'last_working_day' => ['required', 'date'],
            'exit_interview_notes' => ['nullable', 'string', 'max:5000'],
            'handover_notes' => ['nullable', 'string', 'max:5000'],
            'clearance_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage HR.');

        return $tenant->schools()->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request);
    }
}

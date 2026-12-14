<?php

namespace App\Http\Controllers;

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
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HrController extends Controller
{
    public function __construct(
        private readonly HrService $hr,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function updateEmployee(Request $request, int $user): RedirectResponse
    {
        $school = $this->school();
        $model = User::query()->where('school_id', $school->getKey())->whereKey($user)->firstOrFail();
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('school_id', $school->getKey())],
            'designation_id' => ['nullable', 'integer', Rule::exists('designations', 'id')->where('school_id', $school->getKey())],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $this->hr->updateEmployee($school, $model, $data);

        return back()->with('status', 'Employee updated.');
    }

    public function storeDesignation(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->designationRules($school));
        $this->hr->createDesignation($school, $data);

        return back()->with('status', 'Designation created.');
    }

    public function updateDesignation(Request $request, int $designation): RedirectResponse
    {
        $school = $this->school();
        $model = Designation::query()->where('school_id', $school->getKey())->whereKey($designation)->firstOrFail();
        $data = $request->validate($this->designationRules($school, updating: true, designationId: $designation));
        $this->hr->updateDesignation($school, $model, $data);

        return back()->with('status', 'Designation updated.');
    }

    public function assignDesignation(Request $request, int $designation): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ]);
        $model = Designation::query()->where('school_id', $school->getKey())->whereKey($designation)->firstOrFail();
        $user = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();
        $this->hr->assignDesignation($school, $user, $model);

        return back()->with('status', 'Designation assigned.');
    }

    public function storeCertification(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->certificationRules($school));
        $user = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();
        unset($data['user_id']);
        $this->hr->createCertification($school, $user, $data);

        return back()->with('status', 'Certification recorded.');
    }

    public function updateCertification(Request $request, int $certification): RedirectResponse
    {
        $school = $this->school();
        $model = EmployeeCertification::query()->where('school_id', $school->getKey())->whereKey($certification)->firstOrFail();
        $data = $request->validate($this->certificationRules($school, updating: true));
        unset($data['user_id']);
        $this->hr->updateCertification($school, $model, $data);

        return back()->with('status', 'Certification updated.');
    }

    public function storeJobOpening(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->jobOpeningRules($school));
        $this->hr->createJobOpening($school, $data, $request->user());

        return back()->with('status', 'Job opening created.');
    }

    public function updateJobOpening(Request $request, int $opening): RedirectResponse
    {
        $school = $this->school();
        $model = JobOpening::query()->where('school_id', $school->getKey())->whereKey($opening)->firstOrFail();
        $data = $request->validate($this->jobOpeningRules($school, updating: true));
        $this->hr->updateJobOpening($school, $model, $data);

        return back()->with('status', 'Job opening updated.');
    }

    public function storeJobApplication(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'job_opening_id' => ['required', 'integer', Rule::exists('job_openings', 'id')->where('school_id', $school->getKey())],
            'candidate_name' => ['required', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:60'],
            'applied_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $opening = JobOpening::query()->where('school_id', $school->getKey())->whereKey($data['job_opening_id'])->firstOrFail();
        $this->hr->createApplication($school, $opening, $data);

        return back()->with('status', 'Application recorded.');
    }

    public function advanceJobApplication(Request $request, int $application): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'status' => ['required', Rule::in(JobApplication::STATUSES)],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $model = JobApplication::query()->where('school_id', $school->getKey())->whereKey($application)->firstOrFail();
        $this->hr->advanceApplication($school, $model, $data['status'], $request->user(), $data['notes'] ?? null);

        return back()->with('status', 'Application updated.');
    }

    public function storeOnboarding(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'job_application_id' => ['nullable', 'integer', Rule::exists('job_applications', 'id')->where('school_id', $school->getKey())],
            'mentor_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'start_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $user = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();
        $this->hr->createOnboarding($school, $user, $data, $request->user());

        return back()->with('status', 'Onboarding case created.');
    }

    public function storeOnboardingTask(Request $request, int $onboarding): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:60'],
            'is_required' => ['sometimes', 'boolean'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $model = EmployeeOnboarding::query()->where('school_id', $school->getKey())->whereKey($onboarding)->firstOrFail();
        $this->hr->addOnboardingTask($school, $model, $data);

        return back()->with('status', 'Onboarding task added.');
    }

    public function completeOnboardingTask(Request $request, int $task): RedirectResponse
    {
        $school = $this->school();
        $model = OnboardingTask::query()->where('school_id', $school->getKey())->whereKey($task)->firstOrFail();
        $this->hr->completeOnboardingTask($school, $model, $request->user());

        return back()->with('status', 'Task completed.');
    }

    public function storeOffboarding(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'reason' => ['required', 'string', 'max:255'],
            'last_working_day' => ['required', 'date'],
            'exit_interview_notes' => ['nullable', 'string', 'max:5000'],
            'handover_notes' => ['nullable', 'string', 'max:5000'],
            'clearance_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $user = User::query()->where('school_id', $school->getKey())->whereKey($data['user_id'])->firstOrFail();
        unset($data['user_id']);
        $this->hr->createOffboarding($school, $user, $data, $request->user());

        return back()->with('status', 'Offboarding case initiated.');
    }

    public function updateOffboarding(Request $request, int $offboarding): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'exit_interview_notes' => ['nullable', 'string', 'max:5000'],
            'handover_notes' => ['nullable', 'string', 'max:5000'],
            'clearance_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $model = EmployeeOffboarding::query()->where('school_id', $school->getKey())->whereKey($offboarding)->firstOrFail();
        $this->hr->updateOffboardingNotes($school, $model, $data);

        return back()->with('status', 'Offboarding notes saved.');
    }

    public function approveOffboarding(Request $request, int $offboarding): RedirectResponse
    {
        $school = $this->school();
        $model = EmployeeOffboarding::query()->where('school_id', $school->getKey())->whereKey($offboarding)->firstOrFail();
        $this->hr->approveOffboarding($school, $model, $request->user());

        return back()->with('status', 'Offboarding approved.');
    }

    public function completeOffboarding(Request $request, int $offboarding): RedirectResponse
    {
        $school = $this->school();
        $model = EmployeeOffboarding::query()->where('school_id', $school->getKey())->whereKey($offboarding)->firstOrFail();
        $this->hr->completeOffboarding($school, $model);

        return back()->with('status', 'Offboarding completed.');
    }

    public function cancelOffboarding(Request $request, int $offboarding): RedirectResponse
    {
        $school = $this->school();
        $model = EmployeeOffboarding::query()->where('school_id', $school->getKey())->whereKey($offboarding)->firstOrFail();
        $this->hr->cancelOffboarding($school, $model, $request->user());

        return back()->with('status', 'Offboarding cancelled.');
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'leave_type' => ['required', 'string', 'max:50'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $employee = User::query()->where('school_id', $school->getKey())->whereKey($data['employee_id'])->firstOrFail();
        $this->hr->createLeave($school, $employee, $data);

        return back()->with('status', 'Leave request recorded.');
    }

    public function reviewLeave(Request $request, int $leave): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $model = LeaveApplication::query()->where('school_id', $school->getKey())->whereKey($leave)->firstOrFail();
        $this->hr->reviewLeave($school, $model, $data['decision'], $data['review_note'] ?? null, $request->user());

        return back()->with('status', 'Leave reviewed.');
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

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using HR management.');

        return $school;
    }
}

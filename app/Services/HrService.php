<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Designation;
use App\Models\EmployeeCertification;
use App\Models\EmployeeOffboarding;
use App\Models\EmployeeOnboarding;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\LeaveApplication;
use App\Models\OnboardingTask;
use App\Models\School;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;

class HrService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDesignation(School $school, array $data): Designation
    {
        $this->assertDepartmentBelongs($school, $data['department_id'] ?? null);

        $designation = Designation::create([
            'school_id' => $school->getKey(),
            'department_id' => $data['department_id'] ?? null,
            'name' => trim((string) $data['name']),
            'code' => $data['code'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
        $this->audit->record($school, 'hr.designation.created', Designation::class, $designation->getKey());

        return $designation;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDesignation(School $school, Designation $designation, array $data): Designation
    {
        $this->assertSchool($school, $designation);
        if (array_key_exists('department_id', $data)) {
            $this->assertDepartmentBelongs($school, $data['department_id']);
        }
        $designation->update($data);
        $this->audit->record($school, 'hr.designation.updated', Designation::class, $designation->getKey());

        return $designation->refresh();
    }

    public function assignDesignation(School $school, User $user, Designation $designation): User
    {
        $this->assertEmployeeBelongs($school, $user);
        $this->assertSchool($school, $designation);

        $user->update(['designation_id' => $designation->getKey()]);
        $this->syncTeacherDesignation($school, $user, $designation->name);
        $this->audit->record($school, 'hr.employee.designation_assigned', User::class, $user->getKey(), [
            'designation_id' => $designation->getKey(),
        ]);

        return $user->refresh();
    }

    /**
     * @param  array{name?: string, email?: string, department_id?: ?int, designation_id?: ?int, is_active?: bool}  $data
     */
    public function updateEmployee(School $school, User $user, array $data): User
    {
        $this->assertEmployeeBelongs($school, $user);
        if (array_key_exists('department_id', $data)) {
            $this->assertDepartmentBelongs($school, $data['department_id']);
        }

        $designation = null;
        if (array_key_exists('designation_id', $data) && $data['designation_id'] !== null && $data['designation_id'] !== '') {
            $designation = Designation::query()->where('school_id', $school->getKey())->whereKey($data['designation_id'])->first();
            abort_unless($designation, 422, 'The designation does not belong to this school.');
            $data['designation_id'] = $designation->getKey();
        } elseif (array_key_exists('designation_id', $data)) {
            $data['designation_id'] = null;
        }

        $user->update($data);
        if ($designation) {
            $this->syncTeacherDesignation($school, $user, $designation->name);
        }
        $this->audit->record($school, 'hr.employee.updated', User::class, $user->getKey());

        return $user->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCertification(School $school, User $user, array $data): EmployeeCertification
    {
        $this->assertEmployeeBelongs($school, $user);
        abort_if(
            isset($data['expires_on'], $data['issued_on']) && $data['expires_on'] !== null && $data['issued_on'] !== null
            && strtotime((string) $data['expires_on']) < strtotime((string) $data['issued_on']),
            422,
            'Certification expiry cannot be before its issue date.'
        );

        $certification = EmployeeCertification::create([
            'school_id' => $school->getKey(),
            'user_id' => $user->getKey(),
            'title' => trim((string) $data['title']),
            'issuer' => $data['issuer'] ?? null,
            'issued_on' => $data['issued_on'] ?? null,
            'expires_on' => $data['expires_on'] ?? null,
            'credential_id' => $data['credential_id'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
        $this->audit->record($school, 'hr.certification.created', EmployeeCertification::class, $certification->getKey(), [
            'user_id' => $user->getKey(),
        ]);

        return $certification;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCertification(School $school, EmployeeCertification $certification, array $data): EmployeeCertification
    {
        $this->assertSchool($school, $certification);
        $certification->update($data);
        $this->audit->record($school, 'hr.certification.updated', EmployeeCertification::class, $certification->getKey());

        return $certification->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createJobOpening(School $school, array $data, ?User $createdBy = null): JobOpening
    {
        $this->assertDepartmentBelongs($school, $data['department_id'] ?? null);

        $opening = JobOpening::create([
            'school_id' => $school->getKey(),
            'department_id' => $data['department_id'] ?? null,
            'title' => trim((string) $data['title']),
            'employment_type' => $data['employment_type'] ?? 'full_time',
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? JobOpening::STATUS_DRAFT,
            'application_deadline' => $data['application_deadline'] ?? null,
            'created_by' => $createdBy?->getKey(),
        ]);
        $this->audit->record($school, 'hr.job_opening.created', JobOpening::class, $opening->getKey());

        return $opening;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateJobOpening(School $school, JobOpening $opening, array $data): JobOpening
    {
        $this->assertSchool($school, $opening);
        if (array_key_exists('department_id', $data)) {
            $this->assertDepartmentBelongs($school, $data['department_id']);
        }
        $opening->update($data);
        $this->audit->record($school, 'hr.job_opening.updated', JobOpening::class, $opening->getKey());

        return $opening->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createApplication(School $school, JobOpening $opening, array $data): JobApplication
    {
        $this->assertSchool($school, $opening);
        abort_unless($opening->status === JobOpening::STATUS_OPEN, 422, 'Applications are only accepted for open vacancies.');
        abort_if(
            $opening->application_deadline !== null && $opening->application_deadline->isPast(),
            422,
            'The application deadline for this vacancy has passed.'
        );

        $application = JobApplication::create([
            'school_id' => $school->getKey(),
            'job_opening_id' => $opening->getKey(),
            'candidate_name' => trim((string) $data['candidate_name']),
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'status' => JobApplication::STATUS_APPLIED,
            'applied_at' => $data['applied_at'] ?? now()->toDateString(),
            'notes' => $data['notes'] ?? null,
        ]);
        $this->audit->record($school, 'hr.job_application.created', JobApplication::class, $application->getKey(), [
            'job_opening_id' => $opening->getKey(),
        ]);

        return $application;
    }

    public function advanceApplication(School $school, JobApplication $application, string $status, ?User $reviewer = null, ?string $notes = null): JobApplication
    {
        $this->assertSchool($school, $application);
        abort_unless(in_array($status, JobApplication::STATUSES, true), 422, 'Unknown application status.');
        $allowed = JobApplication::TRANSITIONS[$application->status] ?? [];
        abort_unless(in_array($status, $allowed, true), 422, "An application cannot move from {$application->status} to {$status}.");

        $application->update([
            'status' => $status,
            'reviewed_by' => $reviewer?->getKey(),
            'notes' => $notes ?? $application->notes,
        ]);
        $this->audit->record($school, 'hr.job_application.status_updated', JobApplication::class, $application->getKey(), [
            'status' => $status,
        ]);

        return $application->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createOnboarding(School $school, User $user, array $data, ?User $createdBy = null): EmployeeOnboarding
    {
        $this->assertEmployeeBelongs($school, $user);
        if (! empty($data['mentor_user_id'])) {
            $this->assertEmployeeBelongs($school, User::query()->whereKey($data['mentor_user_id'])->firstOrFail());
        }
        if (! empty($data['job_application_id'])) {
            abort_unless(
                JobApplication::query()->where('school_id', $school->getKey())->whereKey($data['job_application_id'])->exists(),
                422,
                'The job application does not belong to this school.'
            );
        }
        abort_if(
            EmployeeOnboarding::query()->where('school_id', $school->getKey())->where('user_id', $user->getKey())
                ->whereIn('status', EmployeeOnboarding::OPEN_STATUSES)->exists(),
            422,
            'The employee already has an open onboarding case.'
        );

        $onboarding = EmployeeOnboarding::create([
            'school_id' => $school->getKey(),
            'user_id' => $user->getKey(),
            'job_application_id' => $data['job_application_id'] ?? null,
            'mentor_user_id' => $data['mentor_user_id'] ?? null,
            'start_date' => $data['start_date'] ?? now()->toDateString(),
            'status' => EmployeeOnboarding::STATUS_PENDING,
            'created_by' => $createdBy?->getKey(),
            'notes' => $data['notes'] ?? null,
        ]);
        $this->audit->record($school, 'hr.onboarding.created', EmployeeOnboarding::class, $onboarding->getKey(), [
            'user_id' => $user->getKey(),
        ]);

        return $onboarding;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addOnboardingTask(School $school, EmployeeOnboarding $onboarding, array $data): OnboardingTask
    {
        $this->assertSchool($school, $onboarding);
        abort_unless($onboarding->status !== EmployeeOnboarding::STATUS_COMPLETED, 422, 'Tasks cannot be added to a completed onboarding case.');

        $task = OnboardingTask::create([
            'school_id' => $school->getKey(),
            'employee_onboarding_id' => $onboarding->getKey(),
            'title' => trim((string) $data['title']),
            'category' => $data['category'] ?? null,
            'is_required' => $data['is_required'] ?? true,
            'status' => OnboardingTask::STATUS_PENDING,
            'due_date' => $data['due_date'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        if ($onboarding->status === EmployeeOnboarding::STATUS_PENDING) {
            $onboarding->update(['status' => EmployeeOnboarding::STATUS_IN_PROGRESS]);
        }
        $this->audit->record($school, 'hr.onboarding_task.created', OnboardingTask::class, $task->getKey(), [
            'employee_onboarding_id' => $onboarding->getKey(),
        ]);

        return $task;
    }

    public function completeOnboardingTask(School $school, OnboardingTask $task, ?User $completedBy = null): OnboardingTask
    {
        $this->assertSchool($school, $task);
        abort_unless($task->status === OnboardingTask::STATUS_PENDING, 422, 'This onboarding task is already completed.');

        $task->update([
            'status' => OnboardingTask::STATUS_COMPLETED,
            'completed_by' => $completedBy?->getKey(),
            'completed_at' => now(),
        ]);
        $this->audit->record($school, 'hr.onboarding_task.completed', OnboardingTask::class, $task->getKey());

        $onboarding = $task->onboarding;
        if ($onboarding && $onboarding->status !== EmployeeOnboarding::STATUS_COMPLETED) {
            $requiredTotal = $onboarding->requiredTasksTotal();
            if ($requiredTotal > 0 && $onboarding->completedRequiredTasks() >= $requiredTotal) {
                $onboarding->update([
                    'status' => EmployeeOnboarding::STATUS_COMPLETED,
                    'completed_at' => now(),
                ]);
                $this->audit->record($school, 'hr.onboarding.completed', EmployeeOnboarding::class, $onboarding->getKey());
            }
        }

        return $task->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createOffboarding(School $school, User $user, array $data, ?User $initiatedBy = null): EmployeeOffboarding
    {
        $this->assertEmployeeBelongs($school, $user);
        abort_if(
            EmployeeOffboarding::query()->where('school_id', $school->getKey())->where('user_id', $user->getKey())
                ->whereIn('status', EmployeeOffboarding::OPEN_STATUSES)->exists(),
            422,
            'The employee already has an open offboarding case.'
        );

        $offboarding = EmployeeOffboarding::create([
            'school_id' => $school->getKey(),
            'user_id' => $user->getKey(),
            'initiated_by' => $initiatedBy?->getKey(),
            'reason' => (string) $data['reason'],
            'last_working_day' => $data['last_working_day'],
            'status' => EmployeeOffboarding::STATUS_PENDING,
            'exit_interview_notes' => $data['exit_interview_notes'] ?? null,
            'handover_notes' => $data['handover_notes'] ?? null,
            'clearance_notes' => $data['clearance_notes'] ?? null,
        ]);
        $this->audit->record($school, 'hr.offboarding.created', EmployeeOffboarding::class, $offboarding->getKey(), [
            'user_id' => $user->getKey(),
        ]);

        return $offboarding;
    }

    /**
     * @param  array{exit_interview_notes?: ?string, handover_notes?: ?string, clearance_notes?: ?string}  $data
     */
    public function updateOffboardingNotes(School $school, EmployeeOffboarding $offboarding, array $data): EmployeeOffboarding
    {
        $this->assertSchool($school, $offboarding);
        abort_if(in_array($offboarding->status, [EmployeeOffboarding::STATUS_COMPLETED, EmployeeOffboarding::STATUS_CANCELLED], true), 422, 'A completed or cancelled offboarding case cannot be updated.');
        $offboarding->update($data);
        $this->audit->record($school, 'hr.offboarding.updated', EmployeeOffboarding::class, $offboarding->getKey());

        return $offboarding->refresh();
    }

    public function approveOffboarding(School $school, EmployeeOffboarding $offboarding, ?User $reviewer = null): EmployeeOffboarding
    {
        $this->assertSchool($school, $offboarding);
        abort_unless($offboarding->status === EmployeeOffboarding::STATUS_PENDING, 422, 'Only a pending offboarding case can be approved.');

        $offboarding->update([
            'status' => EmployeeOffboarding::STATUS_APPROVED,
            'reviewed_by' => $reviewer?->getKey(),
            'reviewed_at' => now(),
        ]);
        $this->audit->record($school, 'hr.offboarding.approved', EmployeeOffboarding::class, $offboarding->getKey());

        return $offboarding->refresh();
    }

    public function completeOffboarding(School $school, EmployeeOffboarding $offboarding): EmployeeOffboarding
    {
        $this->assertSchool($school, $offboarding);
        abort_unless($offboarding->status === EmployeeOffboarding::STATUS_APPROVED, 422, 'Only an approved offboarding case can be completed.');

        $offboarding->update([
            'status' => EmployeeOffboarding::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        $employee = $offboarding->user;
        if ($employee) {
            $employee->update(['is_active' => false]);
        }
        $this->audit->record($school, 'hr.offboarding.completed', EmployeeOffboarding::class, $offboarding->getKey(), [
            'user_id' => $offboarding->user_id,
        ]);

        return $offboarding->refresh();
    }

    public function cancelOffboarding(School $school, EmployeeOffboarding $offboarding, ?User $reviewer = null): EmployeeOffboarding
    {
        $this->assertSchool($school, $offboarding);
        abort_if(in_array($offboarding->status, [EmployeeOffboarding::STATUS_COMPLETED, EmployeeOffboarding::STATUS_CANCELLED], true), 422, 'A completed or cancelled offboarding case cannot be cancelled.');

        $offboarding->update([
            'status' => EmployeeOffboarding::STATUS_CANCELLED,
            'reviewed_by' => $reviewer?->getKey(),
            'reviewed_at' => now(),
        ]);
        $this->audit->record($school, 'hr.offboarding.cancelled', EmployeeOffboarding::class, $offboarding->getKey());

        return $offboarding->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createLeave(School $school, User $employee, array $data): LeaveApplication
    {
        $this->assertEmployeeBelongs($school, $employee);

        $leave = LeaveApplication::create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->getKey(),
            'employee_id' => $employee->getKey(),
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'leave_type' => $data['leave_type'],
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);
        $this->audit->record($school, 'hr.leave.created', LeaveApplication::class, $leave->getKey(), [
            'employee_id' => $employee->getKey(),
        ]);

        return $leave;
    }

    public function reviewLeave(School $school, LeaveApplication $leave, string $decision, ?string $reviewNote = null, ?User $reviewer = null): LeaveApplication
    {
        $this->assertSchool($school, $leave);
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422, 'Decision must be approved or rejected.');
        abort_unless($leave->status === 'pending', 422, 'This leave application has already been reviewed.');

        $leave->update([
            'status' => $decision,
            'reviewed_by' => $reviewer?->getKey(),
            'reviewed_at' => now(),
            'review_note' => $reviewNote,
        ]);
        $this->audit->record($school, 'hr.leave_'.$decision, LeaveApplication::class, $leave->getKey(), [
            'employee_id' => $leave->employee_id,
        ]);

        return $leave->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(School $school): array
    {
        return [
            'employees_active' => User::query()->where('school_id', $school->getKey())->where('is_active', true)
                ->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin'])->count(),
            'departments_active' => Department::query()->where('school_id', $school->getKey())->where('is_active', true)->count(),
            'designations_active' => Designation::query()->where('school_id', $school->getKey())->where('is_active', true)->count(),
            'job_openings_open' => JobOpening::query()->where('school_id', $school->getKey())->where('status', JobOpening::STATUS_OPEN)->count(),
            'applications_total' => JobApplication::query()->where('school_id', $school->getKey())->count(),
            'onboardings_open' => EmployeeOnboarding::query()->where('school_id', $school->getKey())->whereIn('status', EmployeeOnboarding::OPEN_STATUSES)->count(),
            'offboardings_open' => EmployeeOffboarding::query()->where('school_id', $school->getKey())->whereIn('status', EmployeeOffboarding::OPEN_STATUSES)->count(),
            'leave_pending' => LeaveApplication::query()->where('school_id', $school->getKey())->whereNotNull('employee_id')->where('status', 'pending')->count(),
        ];
    }

    public function employeeProfile(School $school, User $user): User
    {
        $this->assertEmployeeBelongs($school, $user);

        return $user->load([
            'department', 'designation',
            'certifications' => fn ($query) => $query->latest('expires_on'),
        ])->loadMissing(['teacherProfile']);
    }

    private function syncTeacherDesignation(School $school, User $user, string $designationName): void
    {
        TeacherProfile::query()->where('school_id', $school->getKey())->where('teacher_id', $user->getKey())
            ->update(['designation' => $designationName]);
    }

    private function assertDepartmentBelongs(School $school, mixed $departmentId): void
    {
        if ($departmentId === null || $departmentId === '') {
            return;
        }
        abort_unless(Department::query()->where('school_id', $school->getKey())->whereKey($departmentId)->exists(), 422, 'The department does not belong to this school.');
    }

    private function assertEmployeeBelongs(School $school, User $user): void
    {
        abort_unless((int) $user->school_id === (int) $school->getKey(), 422, 'The employee does not belong to this school.');
    }

    private function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }
}

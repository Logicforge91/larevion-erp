<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\Assignment;
use App\Models\School;
use App\Models\SchoolApproval;
use App\Models\Scopes\TenantScope;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AuthorizationService;
use App\Services\DashboardConfigurationService;
use App\Services\GuardianService;
use App\Services\RoleDashboardService;
use App\Support\CurrencySymbol;
use App\Support\DashboardShell;
use App\Support\Percentage;
use App\Support\SchoolWorkspace;
use App\Support\WorkspaceRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * EduNexa single dashboard.
 *
 * One route (/dashboard?workspace=<key>), one Blade shell
 * (layouts.edunexa), eleven role workspaces (config/edunexa.php). The
 * workspace is selected by the canonical `workspace` query parameter
 * and must match the workspace resolved server-side from the
 * authenticated user's role — a signed-in user can only open their own
 * workspace; every other workspace is shown in the switcher as locked
 * (sign in with that account) rather than silently impersonated. All
 * module links target the pre-existing functional routes, which keep
 * enforcing tenant, role and permission checks server-side.
 */
class UnifiedDashboardController extends Controller
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
        private readonly RoleDashboardService $roleDashboards,
        private readonly GuardianService $guardians,
        private readonly DashboardShell $shell,
        private readonly DashboardConfigurationService $dashboardConfiguration,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $authorization = app(AuthorizationService::class);
        $platformAccess = $authorization->hasPlatformAccess($user);
        $ownKey = $platformAccess ? 'platform' : WorkspaceRegistry::edunexaKeyForRole($user->role);
        $requested = $request->query('workspace');

        if (! is_string($requested) || $requested === '') {
            // Canonical form: /dashboard?workspace=<own key>. Bare
            // /dashboard (and legacy bare links) redirect there,
            // preserving every other query value (school_id, ...).
            if ($ownKey !== null) {
                return redirect()->to(WorkspaceRegistry::dashboardUrl($ownKey, $request->query()));
            }
            if ($user->role === 'vendor') {
                return redirect()->to(WorkspaceRegistry::dashboardUrl('vendor', $request->query()));
            }
            abort(403, 'This account does not have a dashboard workspace.');
        }

        if ($requested === 'vendor') {
            abort_unless($user->role === 'vendor', 403, 'You do not have access to this workspace. Sign in with an authorised account.');
            $query = $request->query();
            unset($query['workspace']);

            return redirect()->to(WorkspaceRegistry::dashboardUrl('vendor', $query));
        }

        if ($requested === 'platform') {
            abort_unless($authorization->allowsPlatform($user, 'platform.analytics.view'), 403, 'Permission denied.');
        }

        $workspaceConfig = WorkspaceRegistry::edunexaWorkspace($requested);
        abort_unless(is_array($workspaceConfig), 404, 'Unknown workspace.');
        abort_unless(
            $authorization->canUseWorkspace($user, $requested),
            403,
            'You do not have access to this workspace. Sign in with an authorised account.',
        );
        $selectedKey = $requested;

        $filters = $this->dashboardFilters($request, $user, $selectedKey);
        $school = $this->workspace->current();
        $branchId = $school->exists ? $this->workspace->selectedBranchId($school) : null;
        $academicYear = $school->exists ? $this->workspace->academicYear($school) : null;
        $branchName = $branchId && $school->exists
            ? ($school->branches()->whereKey($branchId)->value('name') ?: 'All branches')
            : 'All branches';

        [$payload, $linkedStudents, $selectedStudent] = $this->payloadFor($user, $school, $selectedKey, $filters);

        $dashboardConfig = $this->dashboardConfiguration->configuration($user, $selectedKey);

        ['nav' => $nav, 'quickActions' => $quickActions] = WorkspaceRegistry::navigation($workspaceConfig, $request);
        $primaryItem = collect($nav)->firstWhere('primary', true);

        $shell = DashboardShell::flatten($this->shell->build($request, [
            'workspace' => $workspaceConfig,
            'workspaceKey' => $selectedKey,
            'nav' => $nav,
            'quickActions' => $quickActions,
            'payload' => $payload,
            'school' => $school,
            'branchName' => $branchName,
            'academicYearName' => $academicYear?->name ?: 'No academic year configured',
        ]));

        return view('dashboard.index', [
            ...$shell,
            'ownWorkspaceKey' => $ownKey,
            'primaryItem' => $primaryItem,
            'payload' => $payload,
            'metrics' => $payload['metrics'] ?? [],
            'activity' => $payload['activity'] ?? [],
            'linkedStudents' => $linkedStudents,
            'selectedStudent' => $selectedStudent,
            'greeting' => $this->greeting(),
            'dashboardConfig' => $dashboardConfig,
            'dashboardCatalog' => $this->dashboardConfiguration->catalog($selectedKey),
            'canCustomizeDashboard' => $this->dashboardConfiguration->canCustomize($user),
            'dashboardFilters' => $filters,
            'dashboardBranchOptions' => $school->exists
                ? $school->branches()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function updateConfiguration(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'workspace' => ['required', 'string', Rule::in(WorkspaceRegistry::edunexaKeys())],
            'layout' => ['nullable', 'string', Rule::in(['balanced', 'compact', 'focus'])],
            'kpis' => ['nullable', 'array'],
            'kpis.*' => ['string'],
            'charts' => ['nullable', 'array'],
            'charts.*' => ['string'],
            'widgets' => ['nullable', 'array'],
            'widgets.*' => ['string'],
            'filters' => ['nullable', 'array'],
            'filters.date_from' => ['nullable', 'date_format:Y-m-d'],
            'filters.date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:filters.date_from'],
            'filters.school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'filters.branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'filters.role' => ['nullable', 'string', Rule::in($this->dashboardRoles())],
        ]);

        $workspaceKey = (string) $data['workspace'];
        $this->assertOwnWorkspace($user, $workspaceKey);

        $request->merge([
            'school_id' => data_get($data, 'filters.school_id'),
            'branch_id' => data_get($data, 'filters.branch_id'),
        ]);
        $school = $this->workspace->current();
        if ($request->integer('branch_id')) {
            $this->workspace->selectedBranchId($school);
        }

        $this->dashboardConfiguration->update($user, $workspaceKey, [
            ...$data,
            'filters' => $this->dashboardConfiguration->normalizeFilters($data['filters'] ?? []),
        ]);

        $query = array_filter([
            'date_from' => data_get($data, 'filters.date_from'),
            'date_to' => data_get($data, 'filters.date_to'),
            'school_id' => data_get($data, 'filters.school_id'),
            'branch_id' => data_get($data, 'filters.branch_id'),
            'role' => data_get($data, 'filters.role'),
        ], static fn ($value): bool => filled($value));

        return redirect()->to(WorkspaceRegistry::dashboardUrl($workspaceKey, $query))->with('status', 'Dashboard configuration updated.');
    }

    /**
     * Resolve saved dashboard filters, allowing explicit query values to win.
     * School and branch values are merged into the request so SchoolWorkspace
     * applies its existing tenant and platform access checks as usual.
     *
     * @return array{date_from: string|null, date_to: string|null, school_id: int|null, branch_id: int|null, role: string|null}
     */
    private function dashboardFilters(Request $request, User $user, string $workspaceKey): array
    {
        $saved = $this->dashboardConfiguration->configuration($user, $workspaceKey)['filters'];
        $keys = ['date_from', 'date_to', 'school_id', 'branch_id', 'role'];
        $input = array_replace($saved, $request->only($keys));
        if ($request->has('school_id') && ! $request->has('branch_id')) {
            $input['branch_id'] = null;
        }
        $validated = validator($input, [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'role' => ['nullable', 'string', Rule::in($this->dashboardRoles())],
        ])->validate();
        $filters = $this->dashboardConfiguration->normalizeFilters($validated);

        $request->merge([
            'school_id' => $filters['school_id'],
            'branch_id' => $filters['branch_id'],
        ]);

        return $filters;
    }

    /** @return list<string> */
    private function dashboardRoles(): array
    {
        return ['school_owner', 'school_admin', 'principal', 'teacher', 'accountant', 'hr', 'librarian', 'transport_manager', 'student', 'parent'];
    }

    private function assertOwnWorkspace(User $user, string $workspaceKey): void
    {
        $authorization = app(AuthorizationService::class);

        abort_unless($authorization->canUseWorkspace($user, $workspaceKey), 403, 'You do not have access to customize this workspace.');
    }

    private function filteredSchoolQuery(Builder|Relation $query, array $filters, bool $applyBranch = true, bool $applyRole = false): Builder|Relation
    {
        return $query
            ->when($applyBranch && ($filters['branch_id'] ?? null), fn ($builder, $branchId) => $builder->where('branch_id', $branchId))
            ->when($filters['date_from'] ?? null, fn ($builder, $dateFrom) => $builder->whereDate('created_at', '>=', $dateFrom))
            ->when($filters['date_to'] ?? null, fn ($builder, $dateTo) => $builder->whereDate('created_at', '<=', $dateTo))
            ->when($applyRole && ($filters['role'] ?? null), fn ($builder, $role) => $builder->where('role', $role));
    }

    private function applyDateFilter(Builder|Relation $query, array $filters): void
    {
        $query
            ->when($filters['date_from'] ?? null, fn ($builder, $date) => $builder->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($builder, $date) => $builder->whereDate('created_at', '<=', $date));
    }

    /**
     * @return array{0: array<string, mixed>, 1: Collection, 2: ?Student}
     */
    private function payloadFor(User $user, School $school, string $key, array $filters): array
    {
        $workspaceRole = WorkspaceRegistry::edunexaWorkspace($key)['role'] ?? $user->role;

        return $key === 'platform' ? [$this->platformPayload($school, $filters), collect(), null] : match ($workspaceRole) {
            'super_admin' => [$this->platformPayload($school, $filters), collect(), null],
            'teacher', 'principal', 'accountant', 'hr' => [
                $this->roleDashboards->portalDashboard($workspaceRole, $school, $user, null, [], []),
                collect(), null,
            ],
            'student', 'parent' => $this->familyPayload($user, $school, $workspaceRole),
            'librarian', 'transport_manager', 'school_owner', 'school_admin' => [
                $this->workspacePayload($user, $school, $filters, $workspaceRole),
                collect(), null,
            ],
            default => [$this->roleDashboards->portalDashboard($workspaceRole, $school, $user, null, [], []), collect(), null],
        };
    }

    /** @return array<string, mixed> */
    private function workspacePayload(User $user, School $school, array $filters, string $workspaceRole): array
    {
        $base = ['students' => 0, 'staff' => 0, 'branches' => 0, 'applications' => 0];
        try {
            if ($school->exists) {
                $branchesQuery = $school->branches()->where('is_active', true);
                $this->applyDateFilter($branchesQuery, $filters);
                $branchesQuery->when($filters['branch_id'] ?? null, fn ($query, $branchId) => $query->whereKey($branchId));
                $base = [
                    'students' => $this->filteredSchoolQuery($school->students(), $filters)->count(),
                    'staff' => $this->filteredSchoolQuery($school->users()->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin']), $filters, false, true)->count(),
                    'branches' => $branchesQuery->count(),
                    'applications' => $this->filteredSchoolQuery($school->admissionApplications(), $filters)->count(),
                ];
            }
        } catch (Throwable $e) {
            Log::warning('dashboard.data_unavailable', ['context' => 'school_counts', 'exception' => $e::class, 'message' => Str::limit($e->getMessage(), 500, '')]);
            // Dashboard stays renderable with honest zeroes when data is unavailable.
        }

        $payload = $this->roleDashboards->workspaceDashboard($workspaceRole, $school, $base, $filters);

        if (empty($payload['metrics'])) {
            $finance = $payload['finance'] ?? ['collected' => '—', 'outstanding' => '—'];
            $payload['metrics'] = [
                ['icon' => 'student', 'tone' => 'blue', 'value' => number_format($base['students']), 'label' => 'Students', 'hint' => 'Active school roster', 'detailId' => 'metric-students'],
                ['icon' => 'users', 'tone' => 'purple', 'value' => number_format($base['staff']), 'label' => 'Staff', 'hint' => 'Teaching & operations team', 'detailId' => 'metric-staff'],
                ['icon' => 'report', 'tone' => 'orange', 'value' => number_format($base['applications']), 'label' => 'Admission applications', 'hint' => 'All applications on record', 'detailId' => 'metric-applications'],
                ['icon' => 'calculator', 'tone' => 'green', 'value' => (string) ($finance['collected'] ?? '—'), 'label' => 'Fees collected', 'hint' => 'Outstanding '.$finance['outstanding'], 'detailId' => 'metric-collected'],
            ];
        }

        return $payload;
    }

    /** @return array{0: array<string, mixed>, 1: Collection, 2: ?Student} */
    private function familyPayload(User $user, School $school, string $workspaceRole): array
    {
        try {
            if ($workspaceRole === 'student') {
                $linked = Student::query()->with(['school', 'branch', 'academicYear'])
                    ->where('user_id', $user->getKey())->orderBy('first_name')->orderBy('id')->get();
            } else {
                $linked = $this->guardians->accessibleStudents($school, $user)
                    ->with(['school', 'branch', 'academicYear'])
                    ->orderBy('first_name')->orderBy('id')->get();
            }
        } catch (Throwable $e) {
            Log::warning('dashboard.data_unavailable', ['context' => 'linked_students', 'exception' => $e::class, 'message' => Str::limit($e->getMessage(), 500, '')]);
            $linked = collect();
        }

        $selected = null;
        if ($linked->isNotEmpty()) {
            $requested = request()->integer('student_id') ?: null;
            $selected = $requested ? $linked->firstWhere('id', $requested) : $linked->first();
            abort_unless($selected !== null, 404, 'That student is not linked to your account.');
        }

        $parentData = $this->parentData($selected, $school);
        $payload = $selected
            ? $this->roleDashboards->portalDashboard($workspaceRole, $selected->school ?: $school, $user, $selected, [], $parentData)
            : $this->roleDashboards->portalDashboard($workspaceRole, $school, $user, null, [], $parentData);

        return [$payload, $linked, $selected];
    }

    /** @return array<string, mixed> Minimal shape consumed by RoleDashboardService for student/parent. */
    private function parentData(?Student $student, School $fallbackSchool): array
    {
        $school = $student?->school ?: $fallbackSchool;
        $currency = CurrencySymbol::forSchool($school);

        $present = $absent = $leave = 0;
        $invoices = collect();
        $assignments = collect();

        if ($student) {
            try {
                $records = StudentAttendance::query()
                    ->where('student_id', $student->getKey())
                    ->whereHas('session', fn (Builder $q) => $q
                        ->whereBetween('session_date', [now()->startOfMonth(), now()->endOfMonth()])
                        ->where('session_type', 'student')
                        ->whereIn('workflow_status', ['submitted', 'approved']))
                    ->pluck('status');
                $present = $records->filter(fn ($status): bool => in_array($status, ['PRESENT', 'LATE', 'present', 'late'], true))->count();
                $absent = $records->filter(fn ($status): bool => in_array($status, ['ABSENT', 'absent'], true))->count();
                $leave = $records->filter(fn ($status): bool => in_array($status, ['ON_LEAVE', 'on_leave', 'leave'], true))->count();
                if ($records->isEmpty()) {
                    $legacy = $student->attendanceRecords()
                        ->whereBetween('attendance_date', [now()->startOfMonth(), now()->endOfMonth()])
                        ->pluck('status');
                    $present = $legacy->filter(fn ($status): bool => in_array($status, ['present', 'late'], true))->count();
                    $absent = $legacy->filter(fn ($status): bool => $status === 'absent')->count();
                    $leave = $legacy->filter(fn ($status): bool => $status === 'on_leave')->count();
                }

                $invoices = $student->feeInvoices()
                    ->select(['id', 'invoice_number', 'total', 'amount_paid', 'status', 'due_date'])
                    ->with(['transactions' => fn ($query) => $query->select(['id', 'fee_invoice_id', 'amount', 'paid_at', 'created_at'])])
                    ->latest('due_date')
                    ->get();
                $assignments = $this->studentAssignments($student);
            } catch (Throwable $e) {
                Log::warning('dashboard.data_unavailable', ['context' => 'student_dashboard', 'exception' => $e::class, 'message' => Str::limit($e->getMessage(), 500, '')]);
                // Honest zeroes/empties below.
            }
        }

        $total = $present + $absent + $leave;
        $outstanding = (float) $invoices->sum(fn ($invoice) => max(0, (float) $invoice->total - (float) $invoice->amount_paid));

        return [
            'attendance' => [
                'month' => now()->format('F Y'),
                'present' => (string) $present,
                'absent' => (string) $absent,
                'leave' => (string) $leave,
                'percentage' => Percentage::format($present, $total),
            ],
            'fees' => [
                'summary' => [
                    ['value' => $currency.number_format($outstanding, 2), 'label' => 'Pending fees'],
                    ['value' => $currency.number_format((float) $invoices->sum('amount_paid'), 2), 'label' => 'Paid this year'],
                    ['value' => (string) $invoices->where('status', 'overdue')->count(), 'label' => 'Overdue invoices'],
                ],
                'invoices' => $invoices->map(fn ($invoice) => [
                    'number' => $invoice->invoice_number,
                    'amount' => $currency.number_format((float) $invoice->total, 2),
                    'balance' => $currency.number_format(max(0, (float) $invoice->total - (float) $invoice->amount_paid), 2),
                    'status' => Str::headline((string) $invoice->status),
                    'tone' => $invoice->status === 'paid' ? 'approved' : 'warning',
                ])->values()->all(),
                'receipts' => $invoices->flatMap(fn ($invoice) => $invoice->transactions->map(fn ($transaction) => [
                    'description' => $invoice->invoice_number,
                    'amount' => $currency.number_format((float) $transaction->amount, 2),
                    'date' => ($transaction->paid_at ?: $transaction->created_at)?->format('d M Y') ?: '',
                ]))->values()->all(),
            ],
            'homework' => ['assignments' => $assignments->all()],
            'communication' => ['notices' => [], 'meeting' => null],
            'examination' => ['nextExam' => ['name' => '—', 'date' => 'No upcoming exams', 'days' => '—']],
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function studentAssignments(Student $student): Collection
    {
        try {
            $enrollment = $student->enrollments()->where('academic_year_id', $student->academic_year_id)
                ->where('status', 'active')->first();
            $classId = AcademicClass::query()->where('school_id', $student->school_id)
                ->where('academic_year_id', $student->academic_year_id)
                ->where('name', $enrollment?->class_name ?? $student->class_name)
                ->value('id');
            if (! $classId) {
                return collect();
            }

            return Assignment::query()
                ->where('school_id', $student->school_id)
                ->where('academic_class_id', $classId)
                ->where('status', 'published')
                ->with(['subject', 'submissions' => fn ($q) => $q->where('student_id', $student->id)])
                ->orderBy('due_at')->limit(30)->get()
                ->map(fn (Assignment $assignment) => [
                    'id' => $assignment->getKey(),
                    'subject' => $assignment->subject?->name ?? 'General',
                    'title' => $assignment->title,
                    'due' => $assignment->due_at?->format('d M Y, h:i A') ?? 'No due date',
                    'instructions' => $assignment->instructions ?: ($assignment->description ?: ''),
                    'status' => match ($assignment->submissions->first()?->status) {
                        'completed' => 'Completed',
                        'evaluated' => 'Evaluated',
                        'submitted', 'late' => 'Submitted',
                        default => 'Pending',
                    },
                    'feedback' => null,
                ])->values();
        } catch (Throwable $e) {
            Log::warning('dashboard.data_unavailable', ['context' => 'feedback', 'exception' => $e::class, 'message' => Str::limit($e->getMessage(), 500, '')]);

            return collect();
        }
    }

    /**
     * Platform (super-admin) payload. Role-based workspace resolution happens
     * in index(); this payload is additionally school-scoped when the signed-in
     * platform administrator explicitly selected a school (?school_id=, set by
     * the top-bar school switcher): headline metrics then describe that school
     * only, while platform-wide queues (approvals, tickets, renewals) stay
     * platform-wide and are labelled as such in their hints.
     */
    private function platformPayload(School $school, array $filters = []): array
    {
        $payload = $this->roleDashboards->platformDashboard($filters);
        $schoolCount = $activeSchools = $pendingApprovals = $activeVendors = $activeSubscriptions = 0;
        $recentSchools = collect();
        $scoped = ($filters['school_id'] ?? null) !== null && $school->exists;
        $scopedStudents = $scopedStaff = $scopedBranchesActive = $scopedBranchesTotal = 0;
        $newSchools30d = $trialCount = $pastDueCount = 0;
        $mrrByCurrency = [];
        $planDistribution = [];

        try {
            $countsQuery = School::withoutGlobalScope(TenantScope::class)
                ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
                ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date));
            $counts = $countsQuery->toBase()
                ->selectRaw("COUNT(*) AS total, COUNT(CASE WHEN status IN ('active','approved') THEN 1 END) AS active")
                ->first();
            $schoolCount = (int) ($counts->total ?? 0);
            $activeSchools = (int) ($counts->active ?? 0);
            $pendingApprovalsQuery = SchoolApproval::withoutGlobalScope(TenantScope::class)
                ->whereIn('status', ['pending', 'submitted', 'under_review']);
            $this->applyDateFilter($pendingApprovalsQuery, $filters);
            $pendingApprovals = $pendingApprovalsQuery->count();
            $activeVendorsQuery = Vendor::query()->where('status', 'active');
            $this->applyDateFilter($activeVendorsQuery, $filters);
            $activeVendors = $activeVendorsQuery->count();
            $recentSchoolsQuery = School::withoutGlobalScope(TenantScope::class)->latest('id')->limit(6);
            $this->applyDateFilter($recentSchoolsQuery, $filters);
            $recentSchools = $recentSchoolsQuery->get();

            if ($scoped) {
                $scopedStudentsQuery = Student::withoutGlobalScope(TenantScope::class)
                    ->where('school_id', $school->getKey());
                $this->applyDateFilter($scopedStudentsQuery, $filters);
                if ($filters['branch_id'] ?? null) {
                    $scopedStudentsQuery->where('branch_id', $filters['branch_id']);
                }
                $scopedStudents = $scopedStudentsQuery->count();
                try {
                    $scopedStaffQuery = $school->users();
                    $this->applyDateFilter($scopedStaffQuery, $filters);
                    $scopedStaff = $scopedStaffQuery->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))->count();
                } catch (Throwable $e) {
                    Log::warning('dashboard.data_unavailable', ['context' => 'scoped_staff', 'exception' => $e::class, 'message' => Str::limit($e->getMessage(), 500, '')]);
                    $scopedStaff = 0;
                }
                try {
                    $branchesQuery = $school->branches()->withoutGlobalScope(TenantScope::class);
                    $this->applyDateFilter($branchesQuery, $filters);
                    $branchesQuery->when($filters['branch_id'] ?? null, fn ($query, $branchId) => $query->whereKey($branchId));
                    $scopedBranchesTotal = (clone $branchesQuery)->count();
                    $scopedBranchesActive = $branchesQuery->where('is_active', true)->count();
                } catch (Throwable $e) {
                    Log::warning('dashboard.data_unavailable', ['context' => 'scoped_branches', 'exception' => $e::class, 'message' => Str::limit($e->getMessage(), 500, '')]);
                    $scopedBranchesTotal = $scopedBranchesActive = 0;
                }
            } else {
                // Platform growth analytics (school-ERP platform trends):
                // onboarding velocity, recurring revenue, trial pipeline and
                // payment-health queues, plus subscription mix by plan.
                $newSchoolsQuery = School::withoutGlobalScope(TenantScope::class)
                    ->where('created_at', '>=', now()->subDays(30));
                $this->applyDateFilter($newSchoolsQuery, $filters);
                $newSchools30d = $newSchoolsQuery->count();
                $activeSubscriptionsQuery = Subscription::withoutGlobalScope(TenantScope::class)->whereIn('status', ['active', 'trialing']);
                $this->applyDateFilter($activeSubscriptionsQuery, $filters);
                $activeSubscriptions = $activeSubscriptionsQuery->count();
                $trialQuery = Subscription::withoutGlobalScope(TenantScope::class)->where('status', 'trialing');
                $this->applyDateFilter($trialQuery, $filters);
                $trialCount = $trialQuery->count();
                $pastDueQuery = Subscription::withoutGlobalScope(TenantScope::class)->where('status', 'past_due');
                $this->applyDateFilter($pastDueQuery, $filters);
                $pastDueCount = $pastDueQuery->count();
                $subscriptionsQuery = DB::table('subscriptions')
                    ->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.subscription_plan_id')
                    ->whereIn('subscriptions.status', ['active', 'trialing'])
                    ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('subscriptions.created_at', '>=', $date))
                    ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('subscriptions.created_at', '<=', $date))
                    ->groupBy('subscription_plans.currency')
                    ->selectRaw('subscription_plans.currency AS currency, SUM(subscription_plans.monthly_price) AS mrr_cents');
                $mrrByCurrency = $subscriptionsQuery->get()
                    ->pluck('mrr_cents', 'currency')
                    ->map(fn ($cents): int => (int) $cents)
                    ->all();
                $distribution = DB::table('subscriptions')
                    ->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.subscription_plan_id')
                    ->whereIn('subscriptions.status', ['active', 'trialing'])
                    ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('subscriptions.created_at', '>=', $date))
                    ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('subscriptions.created_at', '<=', $date))
                    ->groupBy('subscription_plans.id', 'subscription_plans.name')
                    ->selectRaw('subscription_plans.name AS label, COUNT(*) AS aggregate_count')
                    ->orderByDesc('aggregate_count')
                    ->get();
                $distributionMax = (int) ($distribution->max('aggregate_count') ?: 1);
                $planDistribution = $distribution->map(fn ($row): array => [
                    'label' => (string) $row->label,
                    'count' => (int) $row->aggregate_count,
                    'max' => $distributionMax,
                    'percent' => $distributionMax > 0 ? (int) round(((int) $row->aggregate_count / $distributionMax) * 100) : 0,
                ])->values()->all();
            }
        } catch (Throwable $e) {
            Log::warning('dashboard.data_unavailable', ['context' => 'platform_dashboard', 'exception' => $e::class, 'message' => Str::limit($e->getMessage(), 500, '')]);
            // Keep the platform dashboard available while the database is unavailable.
        }

        $expiring = (int) ($payload['expiringSoon'] ?? 0);
        $tickets = (int) ($payload['openTickets'] ?? 0);
        $schoolName = $scoped ? (string) $school->name : null;
        $mrrCents = 0;
        $mrrCurrency = null;
        foreach ($mrrByCurrency as $currency => $cents) {
            if ($cents > $mrrCents) {
                $mrrCents = $cents;
                $mrrCurrency = (string) $currency;
            }
        }
        $mrrFormatted = $mrrCurrency
            ? CurrencySymbol::forCode($mrrCurrency).number_format($mrrCents / 100)
            : '—';

        $payload['metrics'] = $scoped ? [
            ['icon' => 'student', 'tone' => 'blue', 'value' => number_format($scopedStudents), 'label' => 'Students', 'hint' => 'In '.$schoolName, 'detailId' => 'metric-students'],
            ['icon' => 'users', 'tone' => 'purple', 'value' => number_format($scopedStaff), 'label' => 'Staff & users', 'hint' => 'Accounts in this school', 'detailId' => 'metric-staff'],
            ['icon' => 'branch', 'tone' => 'green', 'value' => number_format($scopedBranchesActive), 'label' => 'Active branches', 'hint' => $scopedBranchesTotal.' branches total in this school', 'detailId' => 'metric-branches'],
            ['icon' => 'school', 'tone' => 'orange', 'value' => Str::headline((string) ($school->status ?: 'active')), 'label' => 'School status', 'hint' => $pendingApprovals.' platform approvals still pending', 'detailId' => 'metric-status'],
        ] : [
            ['icon' => 'school', 'tone' => 'blue', 'value' => number_format($schoolCount), 'label' => 'Total schools', 'hint' => $activeSchools.' active on the platform'.($newSchools30d ? ' · +'.$newSchools30d.' new (30d)' : ''), 'detailId' => 'metric-schools'],
            ['icon' => 'store', 'tone' => 'purple', 'value' => number_format($activeVendors), 'label' => 'Active vendors', 'hint' => 'Approved vendors on the marketplace', 'detailId' => 'metric-vendors'],
            ['icon' => 'chart', 'tone' => 'teal', 'value' => number_format($activeSubscriptions), 'label' => 'Subscriptions', 'hint' => number_format($trialCount).' trials running · '.number_format($pastDueCount).' past due', 'detailId' => 'metric-subscriptions'],
            ['icon' => 'calculator', 'tone' => 'green', 'value' => $mrrFormatted, 'label' => 'Revenue', 'hint' => $mrrCurrency ? 'Monthly recurring revenue · '.$mrrCurrency : 'No subscription revenue recorded', 'detailId' => 'metric-mrr'],
            ['icon' => 'check', 'tone' => 'orange', 'value' => number_format($pendingApprovals), 'label' => 'Pending approvals', 'hint' => 'School onboarding reviews', 'detailId' => 'metric-approvals'],
            ['icon' => 'question', 'tone' => 'red', 'value' => number_format($tickets), 'label' => 'Support tickets', 'hint' => 'Open platform support tickets', 'detailId' => 'metric-tickets'],
        ];
        if ($scoped) {
            $payload['schoolsByStatus'] = [[
                'status' => Str::headline((string) ($school->status ?: 'active')),
                'count' => 1,
            ]];
        }
        $payload['scope'] = [
            'scoped' => $scoped,
            'schoolId' => $scoped ? (int) $school->getKey() : null,
            'schoolName' => $schoolName,
        ];
        $payload['growth'] = [
            'newSchools30d' => $newSchools30d,
            'mrrFormatted' => $mrrFormatted,
            'mrrCurrency' => $mrrCurrency,
            'activeVendors' => $activeVendors,
            'activeSubscriptions' => $activeSubscriptions,
            'trials' => $trialCount,
            'pastDue' => $pastDueCount,
        ];
        $payload['planDistribution'] = $planDistribution;
        $payload['recentSchools'] = $recentSchools->map(fn (School $row): array => [
            'id' => (int) $row->getKey(),
            'name' => $row->name,
            'status' => Str::headline((string) ($row->status ?: 'active')),
            'tone' => in_array($row->status, ['active', 'approved'], true) ? 'green' : 'orange',
            'href' => WorkspaceRegistry::dashboardUrl('platform', ['school_id' => $row->getKey()]),
        ])->values()->all();
        $payload['platformStats'] = [
            'activeSchools' => $activeSchools,
            'totalSchools' => $schoolCount,
            'activeVendors' => $activeVendors,
            'activeSubscriptions' => $activeSubscriptions,
            'openTickets' => $tickets,
            'expiringSoon' => $expiring,
            'scoped' => $scoped,
            'scopeSchoolName' => $schoolName,
            'scopedStudents' => $scopedStudents,
            'scopedStaff' => $scopedStaff,
            'newSchools30d' => $newSchools30d,
            'mrrFormatted' => $mrrFormatted,
            'trials' => $trialCount,
            'pastDue' => $pastDueCount,
        ];
        $payload['activity'] = collect($payload['recentTickets'] ?? [])->map(fn (array $ticket) => [
            'title' => $ticket['subject'] ?? 'Support ticket',
            'copy' => ($ticket['status'] ?? '').' · '.($ticket['priority'] ?? ''),
            'time' => $ticket['updated'] ?? '',
            'icon' => 'question',
            'tone' => 'blue',
            'detailId' => $ticket['detailId'] ?? null,
        ])->values()->all();

        return $payload;
    }

    private function greeting(): string
    {
        return match (true) {
            now()->hour >= 17 => 'Good evening',
            now()->hour >= 12 => 'Good afternoon',
            default => 'Good morning',
        };
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\Assignment;
use App\Models\School;
use App\Models\SchoolApproval;
use App\Models\Scopes\TenantScope;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Models\Vendor;
use App\Services\GuardianService;
use App\Services\RoleDashboardService;
use App\Support\SchoolWorkspace;
use App\Support\WorkspaceRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * EduNexa single dashboard.
 *
 * One route (/dashboard), one Blade shell (layouts.edunexa), eleven role
 * workspaces (config/edunexa.php). The workspace is resolved server-side
 * from the authenticated user's role — a signed-in user can only open their
 * own workspace; every other workspace is shown in the switcher as locked
 * (sign in with that account) rather than silently impersonated. All module
 * links target the pre-existing functional routes, which keep enforcing
 * tenant, role and permission checks server-side.
 */
class UnifiedDashboardController extends Controller
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
        private readonly RoleDashboardService $roleDashboards,
        private readonly GuardianService $guardians,
    ) {}

    public function index(Request $request, ?string $workspace = null): View
    {
        /** @var User $user */
        $user = $request->user();
        $ownKey = WorkspaceRegistry::edunexaKeyForRole($user->role);
        $selectedKey = $workspace ?? $ownKey ?? 'platform';
        $workspaceConfig = WorkspaceRegistry::edunexaWorkspace($selectedKey);
        abort_unless(is_array($workspaceConfig), 404, 'Unknown workspace.');
        abort_unless(($workspaceConfig['role'] ?? null) === $user->role, 403, 'You do not have access to this workspace. Sign in with an authorised account.');

        $school = $this->workspace->current();
        $branchId = $school->exists ? $this->workspace->selectedBranchId($school) : null;
        $academicYear = $school->exists ? $this->workspace->academicYear($school) : null;
        $branchName = $branchId && $school->exists
            ? ($school->branches()->whereKey($branchId)->value('name') ?: 'All branches')
            : 'All branches';

        [$payload, $linkedStudents, $selectedStudent] = $this->payloadFor($user, $school, $selectedKey);

        $nav = $this->resolveNav($workspaceConfig['nav'] ?? []);
        $quickActions = $this->resolveNav($workspaceConfig['quick_actions'] ?? []);
        $primaryItem = collect($nav)->firstWhere('primary', true);

        $attention = $this->attentionItems($payload, $nav);

        return view('dashboard.index', [
            'user' => $user,
            'workspace' => $workspaceConfig,
            'workspaceKey' => $selectedKey,
            'workspaces' => WorkspaceRegistry::edunexaWorkspaces(),
            'ownWorkspaceKey' => $ownKey,
            'nav' => $nav,
            'quickActions' => $quickActions,
            'primaryItem' => $primaryItem,
            'payload' => $payload,
            'metrics' => $payload['metrics'] ?? [],
            'activity' => $payload['activity'] ?? [],
            'attention' => $attention,
            'school' => $school,
            'branchName' => $branchName,
            'academicYearName' => $academicYear?->name ?: 'No academic year configured',
            'linkedStudents' => $linkedStudents,
            'selectedStudent' => $selectedStudent,
            'initials' => $this->initials($user->name),
            'greeting' => $this->greeting(),
        ]);
    }

    /**
     * @return array{0: array<string, mixed>, 1: Collection, 2: ?Student}
     */
    private function payloadFor(User $user, School $school, string $key): array
    {
        return match ($user->role) {
            'super_admin' => [$this->platformPayload(), collect(), null],
            'teacher', 'principal', 'accountant', 'hr' => [
                $this->roleDashboards->portalDashboard($user->role, $school, $user, null, [], []),
                collect(), null,
            ],
            'student', 'parent' => $this->familyPayload($user, $school),
            'librarian', 'transport_manager', 'school_owner', 'school_admin' => [
                $this->workspacePayload($user, $school),
                collect(), null,
            ],
            default => [$this->roleDashboards->portalDashboard($user->role, $school, $user, null, [], []), collect(), null],
        };
    }

    /** @return array<string, mixed> */
    private function workspacePayload(User $user, School $school): array
    {
        $base = ['students' => 0, 'staff' => 0, 'branches' => 0, 'applications' => 0];
        try {
            if ($school->exists) {
                $base = [
                    'students' => $school->students()->count(),
                    'staff' => $school->users()->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin'])->count(),
                    'branches' => $school->branches()->where('is_active', true)->count(),
                    'applications' => $school->admissionApplications()->count(),
                ];
            }
        } catch (Throwable) {
            // Dashboard stays renderable with honest zeroes when data is unavailable.
        }

        $payload = $this->roleDashboards->workspaceDashboard($user->role, $school, $base);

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
    private function familyPayload(User $user, School $school): array
    {
        try {
            if ($user->role === 'student') {
                $linked = Student::query()->with(['school', 'branch', 'academicYear'])
                    ->where('user_id', $user->getKey())->orderBy('first_name')->orderBy('id')->get();
            } else {
                $linked = $this->guardians->accessibleStudents($school, $user)
                    ->with(['school', 'branch', 'academicYear'])
                    ->orderBy('first_name')->orderBy('id')->get();
            }
        } catch (Throwable) {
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
            ? $this->roleDashboards->portalDashboard($user->role, $selected->school ?: $school, $user, $selected, [], $parentData)
            : $this->roleDashboards->portalDashboard($user->role, $school, $user, null, [], $parentData);

        return [$payload, $linked, $selected];
    }

    /** @return array<string, mixed> Minimal shape consumed by RoleDashboardService for student/parent. */
    private function parentData(?Student $student, School $fallbackSchool): array
    {
        $school = $student?->school ?: $fallbackSchool;
        $currency = match (strtoupper((string) ($school->currency ?: 'INR'))) {
            'USD' => '$', 'EUR' => '€', 'GBP' => '£', default => '₹',
        };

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
                    ->get();
                $present = $records->whereIn('status', ['PRESENT', 'LATE', 'present', 'late'])->count();
                $absent = $records->whereIn('status', ['ABSENT', 'absent'])->count();
                $leave = $records->whereIn('status', ['ON_LEAVE', 'on_leave', 'leave'])->count();
                if ($records->isEmpty()) {
                    $legacy = $student->attendanceRecords()
                        ->whereBetween('attendance_date', [now()->startOfMonth(), now()->endOfMonth()])->get();
                    $present = $legacy->whereIn('status', ['present', 'late'])->count();
                    $absent = $legacy->where('status', 'absent')->count();
                    $leave = $legacy->where('status', 'on_leave')->count();
                }

                $invoices = $student->feeInvoices()->with('transactions')->latest('due_date')->get();
                $assignments = $this->studentAssignments($student);
            } catch (Throwable) {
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
                'percentage' => $total ? round(($present / $total) * 100).'%' : '—',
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
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return array<string, mixed> */
    private function platformPayload(): array
    {
        $payload = $this->roleDashboards->platformDashboard();
        $schoolCount = $activeSchools = $studentCount = $pendingApprovals = $activeVendors = 0;
        $recentSchools = collect();

        try {
            $counts = School::withoutGlobalScope(TenantScope::class)->toBase()
                ->selectRaw("COUNT(*) AS total, COUNT(CASE WHEN status IN ('active','approved') THEN 1 END) AS active")
                ->first();
            $schoolCount = (int) ($counts->total ?? 0);
            $activeSchools = (int) ($counts->active ?? 0);
            $studentCount = Student::withoutGlobalScope(TenantScope::class)->whereNotNull('school_id')->count();
            $pendingApprovals = SchoolApproval::withoutGlobalScope(TenantScope::class)
                ->whereIn('status', ['pending', 'submitted', 'under_review'])->count();
            $activeVendors = Vendor::query()->where('status', 'active')->count();
            $recentSchools = School::withoutGlobalScope(TenantScope::class)->latest('id')->limit(6)->get();
        } catch (Throwable) {
            // Keep the platform dashboard available while the database is unavailable.
        }

        $expiring = (int) ($payload['expiringSoon'] ?? 0);
        $tickets = (int) ($payload['openTickets'] ?? 0);

        $payload['metrics'] = [
            ['icon' => 'school', 'tone' => 'blue', 'value' => number_format($schoolCount), 'label' => 'Schools', 'hint' => $activeSchools.' active on the platform', 'detailId' => 'metric-schools'],
            ['icon' => 'student', 'tone' => 'green', 'value' => number_format($studentCount), 'label' => 'Students', 'hint' => 'Across all schools', 'detailId' => 'metric-students'],
            ['icon' => 'check', 'tone' => 'orange', 'value' => number_format($pendingApprovals), 'label' => 'Approvals pending', 'hint' => 'School onboarding reviews', 'detailId' => 'metric-approvals'],
            ['icon' => 'warning', 'tone' => 'red', 'value' => number_format($expiring), 'label' => 'Renewals due', 'hint' => $tickets.' open support tickets', 'detailId' => 'metric-renewals'],
        ];
        $payload['recentSchools'] = $recentSchools->map(fn (School $school) => [
            'name' => $school->name,
            'status' => Str::headline((string) ($school->status ?: 'active')),
            'tone' => in_array($school->status, ['active', 'approved'], true) ? 'green' : 'orange',
        ])->values()->all();
        $payload['platformStats'] = [
            'activeSchools' => $activeSchools,
            'activeVendors' => $activeVendors,
            'openTickets' => $tickets,
            'expiringSoon' => $expiring,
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

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function resolveNav(array $items): array
    {
        return collect($items)->map(function (array $item) {
            $href = '#';
            $routeName = $item['route'] ?? null;
            if ($routeName && Route::has($routeName)) {
                try {
                    $href = route($routeName, $item['params'] ?? [], false);
                } catch (Throwable) {
                    $href = '#';
                }
            }

            return [...$item, 'href' => $href, 'isActive' => $this->isNavActive($routeName, $item['params'] ?? [])];
        })->values()->all();
    }

    /** @param  array<string, mixed>  $params */
    private function isNavActive(?string $routeName, array $params): bool
    {
        if (! $routeName) {
            return false;
        }
        if (request()->routeIs($routeName)) {
            // Disambiguate parameterised routes (e.g. portal screens, super-admin modules).
            foreach ($params as $key => $value) {
                if ((string) request()->route($key) !== (string) $value) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, array<string, mixed>>  $nav
     * @return array<int, array{title: string, copy: string, icon: string, tone: string, href: string}>
     */
    private function attentionItems(array $payload, array $nav): array
    {
        $items = [];
        $primaryHref = collect($nav)->firstWhere('primary', true)['href'] ?? '#';

        // Generic, truthful attention signals from live payloads only.
        $leaveQueue = $payload['leaveQueue'] ?? [];
        if (! empty($leaveQueue)) {
            $items[] = [
                'title' => count($leaveQueue).' leave request'.(count($leaveQueue) === 1 ? '' : 's').' awaiting a decision',
                'copy' => 'Review and decide within your authorised scope.',
                'icon' => 'calendar', 'tone' => 'orange', 'href' => $primaryHref,
            ];
        }
        $overdue = $payload['overdueList'] ?? [];
        if (! empty($overdue)) {
            $items[] = [
                'title' => count($overdue).' overdue library item'.(count($overdue) === 1 ? '' : 's'),
                'copy' => 'Follow up with borrowers and assess any permitted fine via finance.',
                'icon' => 'warning', 'tone' => 'red', 'href' => $primaryHref,
            ];
        }
        $invoices = $payload['invoices'] ?? [];
        $unpaid = collect($invoices)->where('tone', '!=', 'green')->count();
        if ($unpaid > 0 && (request()->user()?->role === 'parent')) {
            $items[] = [
                'title' => $unpaid.' invoice'.($unpaid === 1 ? '' : 's').' with a balance due',
                'copy' => 'Open fees & receipts to review itemised dues.',
                'icon' => 'calculator', 'tone' => 'orange',
                'href' => route('parent.screen', ['screen' => 'fees'], false),
            ];
        }
        if (! empty($payload['recentSchools']) && (request()->user()?->role === 'super_admin')) {
            $items[] = [
                'title' => 'Platform health at a glance',
                'copy' => ($payload['platformStats']['activeSchools'] ?? 0).' active schools · '.($payload['platformStats']['openTickets'] ?? 0).' open tickets · '.($payload['platformStats']['expiringSoon'] ?? 0).' renewals due soon.',
                'icon' => 'chart', 'tone' => 'blue', 'href' => route('super-admin.schools', [], false),
            ];
        }

        return $items;
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', $name))->filter()
            ->map(fn ($part) => strtoupper($part[0] ?? ''))
            ->take(2)->implode('') ?: '—';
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

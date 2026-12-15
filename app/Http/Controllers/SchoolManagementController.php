<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Support\DashboardShell;
use App\Support\PortalNavigation;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class SchoolManagementController extends Controller
{
    public function __construct(
        private readonly DashboardShell $shell,
        private readonly PortalNavigation $portalNavigation,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        // Unique listing form: /schools?workspace=platform only. The legacy
        // trigger ?create=1 (menu "Add school" params, old bookmarks)
        // redirects to the clean listing URL and carries the open-modal
        // intent in flash data instead of the URL.
        if ($request->exists('create')) {
            $query = $request->query();
            unset($query['create'], $query['workspace']);

            return redirect()
                ->route('website.schools', ['workspace' => 'platform', ...$query])
                ->with('open_school_create', true);
        }

        $schools = [];
        $branchOptions = [];

        try {
            $schools = School::withoutGlobalScope(TenantScope::class)
                ->with(['branches' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)->select(['id', 'school_id', 'name'])])
                ->withCount([
                    'students' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                    'users' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                ])
                ->latest('id')
                ->get();
            $plans = Subscription::withoutGlobalScope(TenantScope::class)
                ->with('plan:id,name')
                ->whereIn('school_id', $schools->modelKeys())
                ->latest('id')
                ->get()
                ->unique('school_id')
                ->keyBy('school_id');
            $schools = $schools
                ->map(fn (School $school): array => [
                    'delete_reason' => $school->tenant_id
                        ? 'This school has a provisioned workspace. Set its status to inactive or suspended instead.'
                        : ((int) $school->students_count > 0
                            ? 'This school has students. Archive or deactivate it instead.'
                            : ((int) $school->users_count > 0
                                ? 'This school has users. Archive or deactivate it instead.'
                                : null)),
                    'id' => $school->id,
                    'name' => $school->name,
                    'email' => $school->email,
                    'phone' => $school->phone,
                    'address' => $school->address,
                    'branch' => $school->branches->pluck('name')->join(', ') ?: '—',
                    'students' => number_format((int) $school->students_count),
                    'plan' => $plans->get($school->id)?->plan?->name ?: '—',
                    'status' => $school->status ?: 'inactive',
                    'updated' => optional($school->updated_at)->format('d M Y, H:i') ?: '—',
                    'updated_timestamp' => $school->updated_at?->getTimestamp() ?? 0,
                ])
                ->map(fn (array $school): array => [...$school, 'can_delete' => $school['delete_reason'] === null])
                ->values()
                ->all();
            $branchOptions = Branch::withoutGlobalScope(TenantScope::class)->orderBy('name')->pluck('name')->all();
        } catch (Throwable) {
            // The directory renders an empty state until the database is available.
        }

        $statusLabels = [
            'active' => 'Active',
            'pending' => 'Pending',
            'inactive' => 'Inactive',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'suspended' => 'Suspended',
        ];
        $schoolCount = count($schools);
        $planOptions = collect($schools)->pluck('plan')->filter(fn (string $plan): bool => $plan !== '—')->unique()->sort()->values()->all();
        $branchCount = count($branchOptions);
        $recordLabel = $schoolCount === 1 ? 'record' : 'records';
        $schoolLabel = $schoolCount === 1 ? 'school' : 'schools';
        $branchLabel = $branchCount === 1 ? 'branch' : 'branches';

        $sidebarGroups = $this->portalNavigation->groups('platform_menu', $request);

        return view('schools.index', [
            'shell' => DashboardShell::flatten($this->shell->build($request, [
                'workspace' => WorkspaceRegistry::edunexaWorkspace('platform'),
                'workspaceKey' => 'platform',
                'groups' => $sidebarGroups,
                'activeKey' => 'schools',
                'brand' => ['name' => 'EduNexa', 'accent' => '', 'descriptor' => 'ERP CONTROL CENTER', 'icon' => 'school'],
                'userRoleLabel' => 'Platform administrator',
                'showLogout' => true,
                'ariaLabel' => 'Super Admin navigation',
                'school' => null,
                'resolveSchool' => false,
                'notifications' => [],
                'tasks' => [],
                'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'Schools & branches']],
            ])),
            ...compact(
                'schools',
                'statusLabels',
                'branchOptions',
                'schoolCount',
                'planOptions',
                'branchCount',
                'recordLabel',
                'schoolLabel',
                'branchLabel',
            ),
        ]);
    }
}

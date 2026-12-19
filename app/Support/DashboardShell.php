<?php

namespace App\Support;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * The one dashboard shell view-model.
 *
 * Every authenticated page (the unified dashboard, module screens and the
 * migrated vendor/marketplace/platform pages) receives the same shell
 * shape from here: workspace configuration, permission-filtered workspace
 * navigation, contextual quick actions, a notifications + tasks feed,
 * tenant/school switcher options with the current selection, brand data,
 * breadcrumbs and the signed-in user. Role dashboards
 * are variations of this view-model (workspace config + payload), never
 * separate shell implementations.
 *
 * Feed items share one shape: {kind, title, copy, icon, tone, href}.
 * Tasks are actionable queues derived from the page payload;
 * notifications are informational signals. Controllers may override
 * either list explicitly via the `notifications`/`tasks` options.
 */
class DashboardShell
{
    private const OPTIONS_CACHE_TTL_SECONDS = 300;

    public function __construct(
        private readonly SchoolWorkspace $schools,
        private readonly TenantContext $tenantContext,
        private readonly TenantCache $tenantCache,
    ) {}

    /**
     * @param  array{
     *     workspace?: array<string, mixed>|null,
     *     workspaceKey?: string|null,
     *     groups?: array<int, array<string, mixed>>|null,
     *     nav?: array<int, array<string, mixed>>|null,
     *     quickActions?: array<int, array<string, mixed>>|null,
     *     activeKey?: string|null,
     *     badges?: array<string, mixed>,
     *     brand?: array<string, mixed>,
     *     payload?: array<string, mixed>|null,
     *     notifications?: array<int, array<string, mixed>>|null,
     *     tasks?: array<int, array<string, mixed>>|null,
     *     breadcrumbs?: array<int, array<string, mixed>>|null,
     *     school?: School|null,
     *     resolveSchool?: bool,
     *     collapsed?: bool,
     *     userName?: string|null,
     *     userRoleLabel?: string|null,
     *     userInitials?: string|null,
     *     showUser?: bool,
     *     showLogout?: bool,
     *     ariaLabel?: string|null
     * }  $options
     * @return array<string, mixed>
     */
    public function build(Request $request, array $options = []): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $workspace = $options['workspace'] ?? $this->resolveWorkspace($user, $options['workspaceKey'] ?? null);
        $workspaceKey = $options['workspaceKey'] ?? ($workspace['key'] ?? WorkspaceRegistry::edunexaKeyForRole($user?->role) ?? $user?->role);

        $groups = $options['groups'] ?? [];
        $nav = $options['nav'] ?? [];
        $quickActions = $options['quickActions'] ?? [];
        if ($groups === [] && $nav === [] && $workspace !== null) {
            try {
                ['nav' => $nav, 'quickActions' => $quickActions] = WorkspaceRegistry::navigation($workspace, $request);
            } catch (Throwable $e) {
                Log::warning('dashboard.navigation_failed', [
                    'workspace' => $workspaceKey,
                    'exception' => $e::class,
                    'message' => Str::limit($e->getMessage(), 500, ''),
                ]);
                // Non-EduNexa workspaces (vendor) supply their own groups.
                $nav = [];
                $quickActions = [];
            }
        }

        $school = array_key_exists('school', $options)
            ? $options['school']
            : $this->resolveSchool($user, $options['resolveSchool'] ?? true);
        [$branchName, $academicYearName] = $this->contextNames($school, $options);

        [$notifications, $tasks] = $this->feed($request, $user, $nav, $options);

        $tenantOptions = $this->tenantOptions($user, $request);
        $schoolOptions = $this->schoolOptions($user, $school);
        $schoolBranding = $this->schoolBranding($school, $workspace);

        return [
            'workspace' => $workspace,
            'workspaceKey' => $workspaceKey,
            'workspaces' => in_array($workspaceKey, WorkspaceRegistry::edunexaKeys(), true) ? WorkspaceRegistry::edunexaWorkspaces() : [],
            'user' => $user,
            'initials' => $user ? $this->initials($user->name) : '—',
            'nav' => $nav,
            'groups' => $groups,
            'activeKey' => $options['activeKey'] ?? null,
            'badges' => $options['badges'] ?? [],
            'quickActions' => $quickActions,
            'notifications' => $notifications,
            'tasks' => $tasks,
            'feedCount' => count($notifications) + count($tasks),
            'tenantOptions' => $tenantOptions,
            'selectedTenantId' => $this->selectedTenantId($tenantOptions, $request),
            'schoolOptions' => $schoolOptions,
            'selectedSchoolId' => $school?->exists ? (int) $school->getKey() : null,
            'school' => $school,
            'schoolBranding' => $schoolBranding,
            'branchName' => $branchName,
            'academicYearName' => $academicYearName,
            'brand' => array_merge([
                'name' => 'Edu',
                'accent' => 'Nexa',
                'descriptor' => 'School ERP',
                'icon' => null,
                'href' => null,
            ], $options['brand'] ?? []),
            'breadcrumbs' => $options['breadcrumbs'] ?? [
                ['label' => 'EduNexa'],
                ['label' => $workspace['label'] ?? 'Dashboard'],
            ],
            'collapsed' => $options['collapsed'] ?? false,
            'userName' => $options['userName'] ?? null,
            'userRoleLabel' => $options['userRoleLabel'] ?? null,
            'userInitials' => $options['userInitials'] ?? null,
            'showUser' => $options['showUser'] ?? true,
            'showLogout' => $options['showLogout'] ?? true,
            'roleUx' => $this->roleUx($workspace),
            'ariaLabel' => $options['ariaLabel'] ?? null,
        ];
    }

    /**
     * Flatten a shell into the legacy layout variables controllers and
     * blades already consume (BC layer over the single view-model).
     *
     * @param  array<string, mixed>  $shell
     * @return array<string, mixed>
     */
    public static function flatten(array $shell): array
    {
        $feed = [...($shell['tasks'] ?? []), ...($shell['notifications'] ?? [])];

        $flat = [
            ...$shell,
            'attention' => $feed,
        ];
        $flat['shell'] = $flat;

        return $flat;
    }

    /**
     * Role identity + copy derived from the workspace config (config/edunexa.php).
     * Every authenticated shell gets the same shape; blades fall back to
     * generic labels when a workspace omits a field.
     *
     * @param  array<string, mixed>|null  $workspace
     * @return array{key: string|null, label: string, short: string, icon: string, accent: string, accent2: string, tagline: string, scope: string, createLabel: string, searchHint: string, heroLine: string, focusLabel: string}
     */
    private function roleUx(?array $workspace): array
    {
        $workspace ??= [];

        return [
            'key' => $workspace['key'] ?? null,
            'label' => (string) ($workspace['label'] ?? 'Workspace'),
            'short' => (string) ($workspace['short'] ?? $workspace['label'] ?? 'Workspace'),
            'icon' => (string) ($workspace['icon'] ?? 'grid'),
            'accent' => (string) ($workspace['accent'] ?? '#174B80'),
            'accent2' => (string) ($workspace['accent2'] ?? '#0E827B'),
            'tagline' => (string) ($workspace['tagline'] ?? ''),
            'scope' => (string) ($workspace['scope'] ?? ''),
            'createLabel' => (string) ($workspace['create_label'] ?? 'Create'),
            'searchHint' => (string) ($workspace['search_hint'] ?? 'Search modules…'),
            'heroLine' => (string) ($workspace['hero_line'] ?? $workspace['tagline'] ?? ''),
            'focusLabel' => (string) ($workspace['focus_label'] ?? 'Today'),
        ];
    }

    private function resolveWorkspace(?User $user, ?string $workspaceKey): ?array
    {
        if ($user === null) {
            return WorkspaceRegistry::edunexaWorkspace($workspaceKey);
        }
        if ($workspaceKey !== null) {
            return WorkspaceRegistry::edunexaWorkspace($workspaceKey) ?? WorkspaceRegistry::all()[$workspaceKey] ?? null;
        }
        if ($user->role === 'vendor') {
            return WorkspaceRegistry::all()['vendor'] ?? null;
        }

        return WorkspaceRegistry::edunexaWorkspaceForRole($user->role);
    }

    private function resolveSchool(?User $user, bool $resolve): ?School
    {
        if (! $resolve || $user === null || $user->role === 'vendor') {
            return null;
        }
        try {
            return $this->schools->current();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Resolve validated school colors for the shared shell. Branding is kept
     * separate from the product brand so the app identity remains visible
     * while each school can bring its own logo and color palette.
     *
     * @param  array<string, mixed>|null  $workspace
     * @return array{primary: string, secondary: string, logoPath: string|null}
     */
    private function schoolBranding(?School $school, ?array $workspace): array
    {
        $fallbackPrimary = (string) ($workspace['accent'] ?? config('edunexa.brand.tokens.primary', '#174B80'));
        $fallbackSecondary = (string) ($workspace['accent2'] ?? config('edunexa.brand.tokens.accent', '#0B7168'));
        $branding = $school?->exists ? $school->branding : null;

        return [
            'primary' => $this->safeColor($branding?->primary_color, $fallbackPrimary),
            'secondary' => $this->safeColor($branding?->secondary_color, $fallbackSecondary),
            'logoPath' => $branding?->logo_path ?: ($school?->logo_path ?: null),
        ];
    }

    private function safeColor(?string $value, string $fallback): string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1
            ? $value
            : (preg_match('/^#[0-9a-fA-F]{6}$/', $fallback) === 1 ? $fallback : '#174B80');
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function contextNames(?School $school, array $options): array
    {
        $branchName = $options['branchName'] ?? null;
        $academicYearName = $options['academicYearName'] ?? null;
        if ($school === null || ! $school->exists) {
            return [$branchName, $academicYearName];
        }
        try {
            $branchId = $this->schools->selectedBranchId($school);
            $branchName ??= $branchId ? ($school->branches()->whereKey($branchId)->value('name') ?: 'All branches') : 'All branches';
            $academicYearName ??= $this->schools->academicYear($school)?->name ?: 'No academic year configured';
        } catch (Throwable) {
            $branchName ??= 'All branches';
            $academicYearName ??= 'No academic year configured';
        }

        return [$branchName, $academicYearName];
    }

    /**
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private function feed(Request $request, ?User $user, array $nav, array $options): array
    {
        if (array_key_exists('notifications', $options) || array_key_exists('tasks', $options)) {
            return [
                $options['notifications'] ?? [],
                $options['tasks'] ?? [],
            ];
        }

        $payload = $options['payload'] ?? null;
        if (! is_array($payload)) {
            return [[], []];
        }

        $primaryHref = collect($nav)->firstWhere('primary', true)['href'] ?? '#';
        $notifications = [];
        $tasks = [];

        if ($user) {
            try {
                foreach ($user->unreadNotifications()->latest()->limit(5)->get() as $notification) {
                    $notifications[] = [
                        'kind' => 'notification',
                        'title' => (string) data_get($notification->data, 'title', class_basename($notification->type)),
                        'copy' => (string) data_get($notification->data, 'message', 'Open the notification center for details.'),
                        'icon' => (string) data_get($notification->data, 'icon', 'bell'),
                        'tone' => 'blue',
                        'href' => route('account.notifications', [], false),
                    ];
                }
            } catch (Throwable $e) {
                Log::debug('dashboard.notifications_unavailable', [
                    'exception' => $e::class,
                    'message' => Str::limit($e->getMessage(), 300, ''),
                ]);
            }
        }

        // Generic, truthful feed signals from live payloads only.
        $leaveQueue = $payload['leaveQueue'] ?? [];
        if (! empty($leaveQueue)) {
            $tasks[] = [
                'kind' => 'task',
                'title' => count($leaveQueue).' leave request'.(count($leaveQueue) === 1 ? '' : 's').' awaiting a decision',
                'copy' => 'Review and decide within your authorised scope.',
                'icon' => 'calendar', 'tone' => 'orange', 'href' => $primaryHref,
            ];
        }
        $overdue = $payload['overdueList'] ?? [];
        if (! empty($overdue)) {
            $tasks[] = [
                'kind' => 'task',
                'title' => count($overdue).' overdue library item'.(count($overdue) === 1 ? '' : 's'),
                'copy' => 'Follow up with borrowers and assess any permitted fine via finance.',
                'icon' => 'warning', 'tone' => 'red', 'href' => $primaryHref,
            ];
        }
        $unpaid = collect($payload['invoices'] ?? [])->where('tone', '!=', 'green')->count();
        if ($unpaid > 0 && $user?->role === 'parent') {
            $notifications[] = [
                'kind' => 'notification',
                'title' => $unpaid.' invoice'.($unpaid === 1 ? '' : 's').' with a balance due',
                'copy' => 'Open fees & receipts to review itemised dues.',
                'icon' => 'calculator', 'tone' => 'orange',
                'href' => route('parent.screen', ['screen' => 'fees'], false),
            ];
        }
        if (! empty($payload['recentSchools']) && app(PermissionService::class)->hasPlatformAccess($user)) {
            $stats = $payload['platformStats'] ?? [];
            if (! empty($stats['scoped']) && ! empty($stats['scopeSchoolName'])) {
                $notifications[] = [
                    'kind' => 'notification',
                    'title' => 'School scope: '.$stats['scopeSchoolName'],
                    'copy' => number_format((int) ($stats['scopedStudents'] ?? 0)).' students · '.number_format((int) ($stats['scopedStaff'] ?? 0)).' staff accounts in this school. Clear the scope from the top bar to return to platform-wide metrics.',
                    'icon' => 'school', 'tone' => 'teal', 'href' => WorkspaceRegistry::dashboardUrl('platform'),
                ];
            } else {
                $notifications[] = [
                    'kind' => 'notification',
                    'title' => 'Platform health at a glance',
                    'copy' => ($stats['activeSchools'] ?? 0).' active schools · '.($stats['openTickets'] ?? 0).' open tickets · '.($stats['expiringSoon'] ?? 0).' renewals due soon. Pick a school in the top bar to scope this dashboard.',
                    'icon' => 'chart', 'tone' => 'blue', 'href' => route('website.schools', ['workspace' => 'platform'], false),
                ];
            }
        }

        return [$notifications, $tasks];
    }

    /**
     * @return list<array{id: int, name: string, selected: bool}>
     */
    private function tenantOptions(?User $user, Request $request): array
    {
        if ($user === null) {
            return [];
        }
        try {
            /** @var list<array{id: int, name: string}> $bases */
            $bases = $this->tenantCache->rememberForScope(
                'user:'.$user->getKey(),
                'shell.tenant-options',
                self::OPTIONS_CACHE_TTL_SECONDS,
                fn (): array => $user->tenantMemberships()
                    ->withoutGlobalScope(TenantScope::class)
                    ->where('status', 'active')
                    ->with('tenant:id,name,slug,status')
                    ->orderBy('id')
                    ->get()
                    ->filter(fn ($membership) => $membership->tenant !== null)
                    ->map(fn ($membership) => [
                        'id' => (int) $membership->tenant_id,
                        'name' => $membership->tenant->name,
                    ])
                    ->values()
                    ->all(),
            );
        } catch (Throwable) {
            return [];
        }
        $selectedId = $this->tenantContext->id()
            ?? ($request->hasSession() ? $request->session()->get('tenant_id') : null);

        return array_map(fn (array $base): array => [
            'id' => $base['id'],
            'name' => $base['name'],
            'selected' => $selectedId !== null && (int) $selectedId === (int) $base['id'],
        ], $bases);
    }

    /**
     * @param  list<array{id: int, name: string, selected: bool}>  $options
     */
    private function selectedTenantId(array $options, Request $request): ?int
    {
        foreach ($options as $option) {
            if ($option['selected']) {
                return $option['id'];
            }
        }

        return $options[0]['id'] ?? null;
    }

    /**
     * Schools the signed-in user may select through the existing
     * ?school_id= mechanism (SchoolWorkspace): platform administrators may
     * select any school; other users are bound to their assigned school.
     *
     * @return list<array{id: int, name: string, selected: bool}>
     */
    private function schoolOptions(?User $user, ?School $school): array
    {
        if ($user === null) {
            return [];
        }
        try {
            if (app(PermissionService::class)->hasPlatformAccess($user)) {
                /** @var list<array{id: int, name: string}> $bases */
                $bases = $this->tenantCache->rememberForScope(
                    'platform',
                    'shell.school-options',
                    self::OPTIONS_CACHE_TTL_SECONDS,
                    fn (): array => School::withoutGlobalScope(TenantScope::class)
                        ->orderBy('name')
                        ->limit(200)
                        ->get(['id', 'name'])
                        ->map(fn (School $option) => [
                            'id' => (int) $option->getKey(),
                            'name' => $option->name,
                        ])
                        ->values()
                        ->all(),
                );

                return array_map(fn (array $base): array => [
                    'id' => $base['id'],
                    'name' => $base['name'],
                    'selected' => $school?->exists && (int) $school->getKey() === (int) $base['id'],
                ], $bases);
            }
            if ($user->school_id && $user->school) {
                return [[
                    'id' => (int) $user->school_id,
                    'name' => $user->school->name,
                    'selected' => true,
                ]];
            }
        } catch (Throwable) {
            return [];
        }

        return [];
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', $name))->filter()
            ->map(fn ($part) => strtoupper($part[0] ?? ''))
            ->take(2)->implode('') ?: '—';
    }
}

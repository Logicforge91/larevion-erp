@php
    // Single dashboard shell: normalize the DashboardShell view-model
    // (`$shell`) with the legacy individual variables as fallback.
    $shellData = is_array($shell ?? null) ? $shell : [];
    $workspace = $shellData['workspace'] ?? $workspace ?? null;
    $workspaceKey = $shellData['workspaceKey'] ?? $workspaceKey ?? ($workspace['key'] ?? null);
    $workspaces = $shellData['workspaces'] ?? $workspaces ?? [];
    $nav = $shellData['nav'] ?? $nav ?? [];
    $groups = $shellData['groups'] ?? $groups ?? [];
    $quickActions = $shellData['quickActions'] ?? $quickActions ?? [];
    $tasks = $shellData['tasks'] ?? $tasks ?? [];
    $notifications = $shellData['notifications'] ?? $notifications ?? [];
    $attention = $shellData['attention'] ?? $attention ?? [...$tasks, ...$notifications];
    $user = $shellData['user'] ?? $user ?? null;
    $initials = $shellData['initials'] ?? $initials ?? '—';
    $schoolValue = $shellData['school'] ?? $school ?? null;
    // Page content often loops with a `$school` variable name; only a real
    // School model may be treated as the shell school.
    $school = $schoolValue instanceof \App\Models\School ? $schoolValue : null;
    $tenantOptions = $shellData['tenantOptions'] ?? $tenantOptions ?? [];
    $selectedTenantId = $shellData['selectedTenantId'] ?? $selectedTenantId ?? null;
    // School *switcher* options stay distinct from page-level `$schoolOptions`
    // variables (super-admin forms use that name for their own selects).
    $shellSchoolOptions = $shellData['schoolOptions'] ?? [];
    $selectedSchoolId = $shellData['selectedSchoolId'] ?? $selectedSchoolId ?? ($school?->exists ? (int) $school->getKey() : null);
    $brand = $shellData['brand'] ?? $brand ?? [];
    $badges = $shellData['badges'] ?? $badges ?? [];
    $activeKey = $shellData['activeKey'] ?? $activeKey ?? null;
    $collapsed = $shellData['collapsed'] ?? $collapsed ?? false;
    $breadcrumbs = $shellData['breadcrumbs'] ?? $breadcrumbs ?? [['label' => config('app.name', 'EduNexa')], ['label' => $workspace['label'] ?? 'Dashboard']];
    $roleUx = $shellData['roleUx'] ?? $roleUx ?? [
        'key' => $workspaceKey,
        'label' => $workspace['label'] ?? 'Workspace',
        'short' => $workspace['short'] ?? $workspace['label'] ?? 'Workspace',
        'icon' => $workspace['icon'] ?? 'grid',
        'accent' => $workspace['accent'] ?? '#174B80',
        'accent2' => $workspace['accent2'] ?? '#0E827B',
        'tagline' => $workspace['tagline'] ?? '',
        'scope' => $workspace['scope'] ?? '',
        'createLabel' => $workspace['create_label'] ?? 'Create',
        'searchHint' => $workspace['search_hint'] ?? 'Search modules…',
        'heroLine' => $workspace['hero_line'] ?? $workspace['tagline'] ?? '',
        'focusLabel' => $workspace['focus_label'] ?? 'Today',
    ];
    $roleKey = preg_replace('/[^a-z0-9_-]/', '-', strtolower((string) ($roleUx['key'] ?? $workspaceKey ?? 'workspace')));
    $shellSchool = $shellData['school'] ?? null;
    $shellSchoolName = $shellSchool instanceof \App\Models\School && $shellSchool->exists ? $shellSchool->name : null;
    $shellBranchName = $shellData['branchName'] ?? $branchName ?? null;
    $shellAcademicYearName = $shellData['academicYearName'] ?? $academicYearName ?? null;
    $schoolBranding = is_array($shellData['schoolBranding'] ?? null) ? $shellData['schoolBranding'] : [];
    $schoolBrandingLogo = filled($schoolBranding['logoPath'] ?? null) ? asset($schoolBranding['logoPath']) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="{{ $schoolBranding['primary'] ?? '#174B80' }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="api-token" content="{{ session('api_token') }}">
    @include('partials.favicon')
    <title>@yield('title', ($workspace['label'] ?? 'Dashboard').' workspace') · {{ config('app.name', 'EduNexa') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('partials.workspace-theme', ['schoolBranding' => $schoolBranding])
    @if ($hasViteAssets)
        @php
            $moduleCss = match (true) {
                request()->routeIs('dashboard*') => 'resources/css/dashboard.css',
                request()->routeIs('school-admin.academics.*') => 'resources/css/academic.css',
                request()->routeIs('school-admin.attendance.*') => 'resources/css/attendance.css',
                request()->routeIs('school-admin.admissions.*') => 'resources/css/admission.css',
                request()->routeIs('school-admin.finance.*') => 'resources/css/finance.css',
                request()->routeIs('school-admin.examinations.*') => 'resources/css/examination.css',
                request()->routeIs('school-admin.timetable.*') => 'resources/css/timetable.css',
                request()->routeIs('school-admin.students.*') => 'resources/css/student.css',
                request()->routeIs('school-admin.documents.*', 'school-admin.id-cards.*') => 'resources/css/documents.css',
                request()->routeIs('import-center.*') => 'resources/css/import-center.css',
                request()->routeIs('marketplace.*') => 'resources/css/marketplace.css',
                request()->routeIs('vendor.*') => 'resources/css/vendor.css',
                request()->routeIs('super-admin.*') => 'resources/css/operations.css',
                request()->routeIs('school-admin.*') => 'resources/css/operations.css',
                default => null,
            };
            $viteEntries = ['resources/css/app.css', 'resources/js/app.js', 'resources/js/edunexa.js'];
            if ($moduleCss) {
                $viteEntries[] = $moduleCss;
            }
        @endphp
        @vite($viteEntries)
    @endif
    @stack('vite')
</head>
@php
    $realtimeSchoolId = $school?->exists ? $school->getKey() : null;
    $realtimeSupportUrl = $workspaceKey === 'platform' ? '/api/v1/platform/support-tickets?per_page=1' : ($realtimeSchoolId ? '/api/v1/help-desk/tickets?per_page=1' : null);
    $realtimePaymentsUrl = $workspaceKey === 'platform' ? '/api/v1/platform/payments?per_page=1' : ($realtimeSchoolId ? '/api/v1/schools/'.$realtimeSchoolId.'/payments?per_page=1' : null);
@endphp
<body class="@yield('module-class') ex-role-{{ $roleKey }}{{ $collapsed ? ' ex-sidebar-collapsed' : '' }}" data-ex-workspace="{{ $roleKey }}" data-ex-workspace-key="{{ $workspaceKey ?: 'workspace' }}" data-realtime-notifications-url="/api/v1/notifications" data-realtime-approvals-url="/api/v1/approval-requests" @if ($realtimeSupportUrl) data-realtime-support-url="{{ $realtimeSupportUrl }}" @endif @if ($realtimePaymentsUrl) data-realtime-payments-url="{{ $realtimePaymentsUrl }}" @endif @if ($realtimeSchoolId) data-school-id="{{ $realtimeSchoolId }}" @endif>
    <a class="ex-skip" href="#ex-main-content">Skip to main content</a>
    @include('school-admin.partials.icons')

    <div class="ex-shell ex-shell--neo" style="--ex-role-accent: {{ $schoolBranding['primary'] ?? $roleUx['accent'] }}; --ex-role-accent2: {{ $schoolBranding['secondary'] ?? $roleUx['accent2'] }}">
        {{-- ================= Sidebar (single app-sidebar for every portal) ================= --}}
        <x-app-sidebar
            :brand-name="$brand['name'] ?? 'Edu'"
            :brand-accent="$brand['accent'] ?? 'Nexa'"
            :brand-descriptor="$brand['descriptor'] ?? 'School ERP'"
            :brand-icon="$brand['icon'] ?? null"
            :brand-logo="$schoolBrandingLogo"
            :brand-href="$brand['href'] ?? null"
            :workspace="$workspace"
            :workspace-key="$workspaceKey"
            :workspaces="$workspaces"
            :nav="$nav"
            :groups="$groups"
            :active-key="$activeKey"
            :badges="$badges"
            :aria-label="$shellData['ariaLabel'] ?? $ariaLabel ?? null"
            :collapsed="$collapsed"
            :user="$user"
            :user-name="$shellData['userName'] ?? $userName ?? null"
            :user-role-label="$shellData['userRoleLabel'] ?? $userRoleLabel ?? null"
            :user-initials="$shellData['userInitials'] ?? $userInitials ?? null"
            :initials="$initials"
            :show-user="$shellData['showUser'] ?? true"
            :show-logout="$shellData['showLogout'] ?? true"
            :role-ux="$roleUx"
            :school-name="$shellSchoolName"
            :branch-name="$shellBranchName"
            :academic-year-name="$shellAcademicYearName"
        />

        {{-- ================= Main ================= --}}
        <div class="ex-main">
            @if (View::hasSection('topbar'))
                @yield('topbar')
            @else
                <x-edunexa.topbar
                    :workspace="$workspace"
                    :user="$user"
                    :initials="$initials"
                    :quick-actions="$quickActions"
                    :notifications="$notifications"
                    :tasks="$tasks"
                    :attention="$attention"
                    :tenant-options="$tenantOptions"
                    :selected-tenant-id="$selectedTenantId"
                    :school-options="$shellSchoolOptions"
                    :selected-school-id="$selectedSchoolId"
                    :breadcrumbs="$breadcrumbs"
                    :role-ux="$roleUx"
                    :school-name="$shellSchoolName"
                    :branch-name="$shellBranchName"
                    :academic-year-name="$shellAcademicYearName"
                />
            @endif

            <main class="ex-content" id="ex-main-content" tabindex="-1">
                @if (View::hasSection('contextual-actions'))
                    <div class="ex-contextual-actions">
                        @yield('contextual-actions')
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <x-edunexa.mobile-nav
        :workspace="$workspace"
        :workspace-key="$workspaceKey"
        :nav="$nav"
        :groups="$groups"
        :quick-actions="$quickActions"
        :feed-count="$shellData['feedCount'] ?? (count($tasks) + count($notifications))"
        :user="$user"
    />

    <x-ui.command-palette />

    {{-- Keyboard Shortcuts Help Panel (Shift+? or Ctrl+Shift+?) --}}
    <div class="ex-shortcuts-panel" data-cc-shortcuts-panel aria-hidden="true" inert hidden>
        <div class="ex-shortcuts-panel__backdrop" data-cc-shortcuts-backdrop></div>
        <div class="ex-shortcuts-panel__dialog" role="dialog" aria-modal="true" aria-label="Keyboard shortcuts">
            <header class="ex-shortcuts-panel__head">
                <h2>Keyboard Shortcuts</h2>
                <button class="ex-shortcuts-panel__close" type="button" data-cc-shortcuts-close aria-label="Close shortcuts">
                    <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-close"/></svg>
                </button>
            </header>
            <section class="ex-shortcuts-panel__category">
                <h3 class="ex-shortcuts-panel__category-title">Navigation</h3>
                <div class="ex-shortcuts-panel__list">
                    <div class="ex-shortcuts-panel__item">
                        <div class="ex-shortcuts-panel__keys"><kbd class="ex-shortcuts-panel__key">⌘</kbd><kbd class="ex-shortcuts-panel__key">K</kbd></div>
                        <span class="ex-shortcuts-panel__desc">Open command palette</span>
                    </div>
                    <div class="ex-shortcuts-panel__item">
                        <div class="ex-shortcuts-panel__keys"><kbd class="ex-shortcuts-panel__key">Shift</kbd><kbd class="ex-shortcuts-panel__key">?</kbd></div>
                        <span class="ex-shortcuts-panel__desc">Show this help panel</span>
                    </div>
                    <div class="ex-shortcuts-panel__item">
                        <div class="ex-shortcuts-panel__keys"><kbd class="ex-shortcuts-panel__key">Esc</kbd></div>
                        <span class="ex-shortcuts-panel__desc">Close dialogs, panels, search</span>
                    </div>
                    <div class="ex-shortcuts-panel__item">
                        <div class="ex-shortcuts-panel__keys"><kbd class="ex-shortcuts-panel__key">↑</kbd><kbd class="ex-shortcuts-panel__key">↓</kbd></div>
                        <span class="ex-shortcuts-panel__desc">Navigate menus / palette</span>
                    </div>
                    <div class="ex-shortcuts-panel__item">
                        <div class="ex-shortcuts-panel__keys"><kbd class="ex-shortcuts-panel__key">←</kbd><kbd class="ex-shortcuts-panel__key">→</kbd></div>
                        <span class="ex-shortcuts-panel__desc">Expand/collapse submenus</span>
                    </div>
                </div>
            </section>
            <section class="ex-shortcuts-panel__category">
                <h3 class="ex-shortcuts-panel__category-title">Sidebar</h3>
                <div class="ex-shortcuts-panel__list">
                    <div class="ex-shortcuts-panel__item">
                        <div class="ex-shortcuts-panel__keys"><kbd class="ex-shortcuts-panel__key">Ctrl</kbd><kbd class="ex-shortcuts-panel__key">B</kbd></div>
                        <span class="ex-shortcuts-panel__desc">Collapse/expand sidebar</span>
                    </div>
                    <div class="ex-shortcuts-panel__item">
                        <div class="ex-shortcuts-panel__keys"><kbd class="ex-shortcuts-panel__key">Alt</kbd><kbd class="ex-shortcuts-panel__key">1-9</kbd></div>
                        <span class="ex-shortcuts-panel__desc">Jump to section</span>
                    </div>
                </div>
            </section>
            <section class="ex-shortcuts-panel__category">
                <h3 class="ex-shortcuts-panel__category-title">Actions</h3>
                <div class="ex-shortcuts-panel__list">
                    <div class="ex-shortcuts-panel__item">
                        <div class="ex-shortcuts-panel__keys"><kbd class="ex-shortcuts-panel__key">N</kbd></div>
                        <span class="ex-shortcuts-panel__desc">New record (contextual)</span>
                    </div>
                    <div class="ex-shortcuts-panel__item">
                        <div class="ex-shortcuts-panel__keys"><kbd class="ex-shortcuts-panel__key">/</kbd></div>
                        <span class="ex-shortcuts-panel__desc">Focus search</span>
                    </div>
                    <div class="ex-shortcuts-panel__item">
                        <div class="ex-shortcuts-panel__keys"><kbd class="ex-shortcuts-panel__key">Ctrl</kbd><kbd class="ex-shortcuts-panel__key">S</kbd></div>
                        <span class="ex-shortcuts-panel__desc">Save form</span>
                    </div>
                </div>
            </section>
        </div>
    </div>

    @include('partials.workspace-toast-flash')
    @include('partials.role-dashboard-dialog', ['details' => $payload['details'] ?? []])
    @stack('scripts')
</body>
</html>

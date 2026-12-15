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
    $branchName = $shellData['branchName'] ?? $branchName ?? null;
    $academicYearName = $shellData['academicYearName'] ?? $academicYearName ?? null;
    $tenantOptions = $shellData['tenantOptions'] ?? $tenantOptions ?? [];
    $selectedTenantId = $shellData['selectedTenantId'] ?? $selectedTenantId ?? null;
    // School *switcher* options stay distinct from page-level `$schoolOptions`
    // variables (super-admin forms use that name for their own selects).
    $shellSchoolOptions = $shellData['schoolOptions'] ?? [];
    $selectedSchoolId = $shellData['selectedSchoolId'] ?? $selectedSchoolId ?? ($school?->exists ? (int) $school->getKey() : null);
    $brand = $shellData['brand'] ?? $brand ?? [];
    $badges = $shellData['badges'] ?? $badges ?? [];
    $activeKey = $shellData['activeKey'] ?? $activeKey ?? null;
    $support = $shellData['support'] ?? $support ?? null;
    $contextLabel = $shellData['contextLabel'] ?? $contextLabel ?? null;
    $contextTitle = $shellData['contextTitle'] ?? $contextTitle ?? null;
    $contextSubtitle = $shellData['contextSubtitle'] ?? $contextSubtitle ?? null;
    $collapsed = $shellData['collapsed'] ?? $collapsed ?? false;
    $breadcrumbs = $shellData['breadcrumbs'] ?? $breadcrumbs ?? [['label' => config('app.name', 'EduNexa')], ['label' => $workspace['label'] ?? 'Dashboard']];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#174B80">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="api-token" content="{{ session('api_token') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', ($workspace['label'] ?? 'Dashboard').' workspace') · {{ config('app.name', 'EduNexa') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('partials.workspace-theme')
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/edunexa.js'])
    @endif
    @stack('vite')
</head>
<body class="@yield('module-class')" @isset($school) data-school-id="{{ $school?->getKey() }}" @endisset>
    <a class="ex-skip" href="#ex-main-content">Skip to main content</a>
    @include('school-admin.partials.icons')

    <div class="ex-shell">
        {{-- ================= Sidebar (single app-sidebar for every portal) ================= --}}
        <x-app-sidebar
            :brand-name="$brand['name'] ?? 'Edu'"
            :brand-accent="$brand['accent'] ?? 'Nexa'"
            :brand-descriptor="$brand['descriptor'] ?? 'School ERP'"
            :brand-icon="$brand['icon'] ?? null"
            :brand-href="$brand['href'] ?? null"
            :workspace="$workspace"
            :workspace-key="$workspaceKey"
            :workspaces="$workspaces"
            :nav="$nav"
            :groups="$groups"
            :active-key="$activeKey"
            :badges="$badges"
            :context-label="$contextLabel"
            :context-title="$contextTitle"
            :context-subtitle="$contextSubtitle"
            :support="$support"
            :aria-label="$shellData['ariaLabel'] ?? $ariaLabel ?? null"
            :collapsed="$collapsed"
            :school="$school"
            :branch-name="$branchName"
            :academic-year-name="$academicYearName"
            :user="$user"
            :user-name="$shellData['userName'] ?? $userName ?? null"
            :user-role-label="$shellData['userRoleLabel'] ?? $userRoleLabel ?? null"
            :user-initials="$shellData['userInitials'] ?? $userInitials ?? null"
            :initials="$initials"
            :show-user="$shellData['showUser'] ?? true"
            :show-logout="$shellData['showLogout'] ?? false"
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
                />
            @endif

            <div class="ex-content" id="ex-main-content" tabindex="-1" role="main">
                @if (View::hasSection('contextual-actions'))
                    <div class="ex-contextual-actions">
                        @yield('contextual-actions')
                    </div>
                @endif
                @yield('content')
            </div>
        </div>
    </div>

    <x-ui.command-palette />

    @include('partials.workspace-toast-flash')
    @include('partials.role-dashboard-dialog', ['details' => $payload['details'] ?? []])
    @stack('scripts')
</body>
</html>

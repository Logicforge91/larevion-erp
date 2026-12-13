<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#174B80">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="api-token" content="{{ session('api_token') }}">
    <title>@yield('title', $workspace['label'].' workspace') · EduNexa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/edunexa.js'])
    @endif
</head>
<body class="@yield('module-class')" @isset($school) data-school-id="{{ $school->getKey() }}" @endisset>
    <a class="ex-skip" href="#ex-main-content">Skip to main content</a>
    @include('school-admin.partials.icons')

    <div class="ex-shell">
        {{-- ================= Sidebar ================= --}}
        <x-edunexa.sidebar
            :workspace="$workspace"
            :workspace-key="$workspaceKey"
            :workspaces="$workspaces"
            :nav="$nav"
            :active-route="$activeRoute ?? null"
            :collapsed="$collapsed ?? false"
            :school="$school ?? null"
            :branch-name="$branchName ?? null"
            :academic-year-name="$academicYearName ?? null"
            :user="$user ?? null"
            :initials="$initials ?? '—'"
        />

        {{-- ================= Main ================= --}}
        <div class="ex-main">
            <x-edunexa.topbar
                :workspace="$workspace"
                :user="$user"
                :initials="$initials"
                :quick-actions="$quickActions"
                :attention="$attention"
                :breadcrumbs="[['label' => 'EduNexa'], ['label' => $workspace['label']]]"
            />

            <div class="ex-content" id="ex-main-content" tabindex="-1" @unless(View::hasSection('module-class')) role="main" @endunless>
                @yield('content')
            </div>
        </div>
    </div>

    @include('partials.workspace-toast-flash')
    @include('partials.role-dashboard-dialog', ['details' => $payload['details'] ?? []])
</body>
</html>

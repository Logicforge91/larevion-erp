<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0F172A">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="api-token" content="{{ session('api_token') }}">
        <title>Academics — {{ $school->name }} · {{ config('app.name', 'Larevion') }}</title>
        <script>
            (() => { try { const saved = localStorage.getItem('larevion-theme'); document.documentElement.dataset.theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); } catch (error) { document.documentElement.dataset.theme = 'light'; } })();
        </script>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
        @endif
    </head>
    <body class="erp-2026 school-admin-portal academic-module">
        <a class="skip-link" href="#main-content">Skip to main content</a>
        @include('school-admin.partials.icons')
        <div class="app-shell">
            @include('school-admin.partials.sidebar')
            <div class="overlay" id="schoolAdminOverlay"></div>
            <div class="main-panel">
                @include('school-admin.partials.header')
                @include('academic.partials.' . $screen)
            </div>
        </div>
        @include('school-admin.partials.scripts')
        <script>
            window.schoolAdminAcademicData = {{ Js::from([
                'screen' => $screen,
                'classes' => $classes,
                'sections' => $sections,
                'subjects' => $subjects,
                'allocations' => $allocations,
                'calendarEvents' => $calendarEvents,
            ]) }};
        </script>
        @include('academic.partials.scripts')
    </body>
</html>

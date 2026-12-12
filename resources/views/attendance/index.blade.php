<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0F172A">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="api-token" content="{{ session('api_token') }}">
        <title>Student Attendance — {{ $school->name }} · {{ config('app.name', 'Larevion') }}</title>
        @include('partials.workspace-head', ['preferSystemTheme' => true])
    </head>
    <body class="erp-2026 school-admin-portal attendance-module">
        <a class="skip-link" href="#main-content">Skip to main content</a>
        @include('school-admin.partials.icons')
        <div class="app-shell">
            @include('school-admin.partials.sidebar')
            <div class="overlay" id="schoolAdminOverlay"></div>
            <div class="main-panel">
                @include('school-admin.partials.header')
                @include('attendance.partials.' . $screen)
            </div>
        </div>
        @include('school-admin.partials.scripts')
        @include('attendance.partials.scripts')
        @include('partials.workspace-toast-flash')
    </body>
</html>

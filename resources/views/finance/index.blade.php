<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0F172A">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="api-token" content="{{ session('api_token') }}">
        <title>Fees &amp; Finance — {{ $school->name }} · {{ config('app.name', 'Larevion') }}</title>
        <script>
            (() => { try { const saved = localStorage.getItem('larevion-theme'); document.documentElement.dataset.theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); } catch (error) { document.documentElement.dataset.theme = 'light'; } })();
        </script>
        @if ($hasViteAssets)
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="erp-2026 school-admin-portal finance-module" data-school-id="{{ $school->getKey() }}">
        <a class="skip-link" href="#main-content">Skip to main content</a>
        @include('school-admin.partials.icons')
        <div class="app-shell">
            @include('school-admin.partials.sidebar')
            <div class="overlay" id="schoolAdminOverlay"></div>
            <div class="main-panel">
                @include('school-admin.partials.header')
                @include('finance.partials.' . $screen)
            </div>
        </div>
        @include('school-admin.partials.scripts')
        @include('finance.partials.scripts')
    </body>
</html>

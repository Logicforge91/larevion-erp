<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0F172A">
        <title>{{ $screenConfig['title'] }} — {{ $school->name ?: 'School' }} Marketplace</title>
        <script>
            (() => { try { const saved = localStorage.getItem('larevion-theme'); document.documentElement.dataset.theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); } catch (error) { document.documentElement.dataset.theme = 'light'; } })();
        </script>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-2026.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
        @endif
    </head>
    <body class="erp-2026 marketplace-portal marketplace-portal--{{ $screenConfig['kind'] }}">
        <a class="skip-link" href="#marketplace-main-content">Skip to main content</a>
        @include('school-admin.partials.icons')
        <div class="marketplace-shell">
            @include('marketplace.partials.sidebar')
            <div class="marketplace-main-panel">
                @include('marketplace.partials.header')
                @include('marketplace.partials.screen')
            </div>
        </div>
        @include('marketplace.partials.scripts')
    </body>
</html>

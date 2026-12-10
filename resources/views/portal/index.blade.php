<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0F172A">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="api-token" content="{{ session('api_token') }}">
        <title>{{ $screen === 'dashboard' ? $portal['portalLabel'] : $screenMeta['title'] }} — {{ $portal['portalLabel'] }}</title>
        <script>
            (() => { try { const saved = localStorage.getItem('larevion-theme'); document.documentElement.dataset.theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); } catch (error) { document.documentElement.dataset.theme = 'light'; } })();
        </script>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
        @endif
    </head>
    <body class="portal-app portal-app--{{ $role }} portal-app--screen-{{ $screen }}">
        <a class="skip-link" href="#portal-main-content">Skip to main content</a>
        @include('school-admin.partials.icons')
        <div class="portal-shell">
            @include('portal.partials.sidebar')
            <div class="portal-overlay" id="portalOverlay"></div>
            <div class="portal-main-panel">
                @include('portal.partials.header')
                @if (in_array($role, ['parent', 'student'], true) && ! $selectedStudentId && ! ($role === 'parent' && $screen === 'applications'))
                    <main class="portal-content" id="portal-main-content" tabindex="-1">
                        <section class="portal-empty-state" role="status">
                            <strong>{{ $role === 'parent' ? 'No linked student is available' : 'Student record is not linked' }}</strong>
                            <span>{{ $role === 'parent' ? 'Ask the school to connect and authorize your guardian account.' : 'Ask the school administrator to link your student account to your school record.' }}</span>
                        </section>
                    </main>
                @elseif ($role === 'parent' && $screen !== 'dashboard')
                    @include('portal.partials.parent-screen')
                @elseif ($role === 'student' && $screen !== 'dashboard')
                    @include('portal.partials.student-screen')
                @elseif ($role === 'teacher' && $screen !== 'dashboard')
                    @include('portal.partials.teacher-screen')
                @else
                    @include('portal.partials.dashboard')
                @endif
            </div>
        </div>
        @include('portal.partials.bottom-nav')
        @include('portal.partials.scripts')
    </body>
</html>

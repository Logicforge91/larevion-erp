<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#4F46E5">
        <title>{{ $page['title'] }} — Larevion ERP</title>
        <script>(() => { try { document.documentElement.dataset.theme = localStorage.getItem('larevion-theme') || 'light'; } catch (error) { document.documentElement.dataset.theme = 'light'; } })();</script>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
        @endif
    </head>
    <body class="management-page super-admin-module-page">
        @include('school-admin.partials.icons')
        <div class="management-shell">
            <header class="management-topbar"><a class="management-brand" href="{{ url('/') }}"><span class="management-brand__mark"><svg class="ui-icon"><use href="#icon-school"/></svg></span><span><strong>Larevion</strong><small>Super Admin Portal</small></span></a><div class="management-topbar__actions"><span class="management-context">Platform workspace</span><button class="ui-button ui-button--icon" type="button" data-theme-toggle aria-label="Toggle dark mode"><span data-theme-icon>☾</span></button><a class="management-back-link" href="{{ url('/') }}">Dashboard <svg class="ui-icon"><use href="#icon-arrow"/></svg></a></div></header>
            <main class="management-content">
                <nav class="management-breadcrumbs" aria-label="Breadcrumbs"><a href="{{ url('/') }}">Super Admin</a><span>/</span><strong>{{ $page['eyebrow'] }}</strong><span>/</span><strong>{{ $page['title'] }}</strong></nav>
                <section class="management-heading"><div><p class="eyebrow">{{ $page['eyebrow'] }}</p><h1>{{ $page['title'] }}</h1><p>{{ $page['description'] }}</p></div>@if($page['action'])<button class="ui-button ui-button--primary" type="button">{{ $page['action'] }}</button>@endif</section>

                @if ($module === 'create-school')
                    <section class="module-card"><div class="module-card__heading"><div><h2>School registration</h2><p>Create a school record and configure its first branch.</p></div></div><form class="module-form" data-school-create-form><div class="module-form-grid"><x-ui.input label="School name" name="school_name" required/><x-ui.input label="Registration number" name="registration_number" required/><x-ui.input label="Branch name" name="branch_name" required/><x-ui.input label="Administrator email" name="admin_email" type="email" required/><x-ui.input label="Address" name="address"/><x-ui.input label="Contact phone" name="phone" type="tel"/></div><div class="module-form-actions"><button class="ui-button ui-button--outline" type="button">Save draft</button><button class="ui-button ui-button--primary" type="submit">Create school</button></div></form></section>
                @elseif ($module === 'school-details')
                    <section class="module-card"><div class="detail-profile"><div class="school-avatar school-avatar--large">{{ strtoupper(substr($school->name ?: 'S', 0, 1)) }}</div><div><h2>{{ $school->name ?: 'School details' }}</h2><p>{{ $school->address ?: 'Address not configured' }} · {{ $school->email ?: 'Contact not configured' }}</p><x-ui.badge :status="$school->status ?: 'inactive'">{{ ucfirst($school->status ?: 'inactive') }}</x-ui.badge></div><div class="detail-profile__stats"><div><strong>{{ number_format((int) ($school->students_count ?? 0)) }}</strong><span>Students</span></div><div><strong>{{ number_format((int) ($school->staff_count ?? 0)) }}</strong><span>Staff</span></div><div><strong>{{ number_format((int) ($school->branches_count ?? 0)) }}</strong><span>Branches</span></div></div></div><div class="vendor-empty-state"><strong>Detailed school records are ready for live modules</strong><span>Branches, users, subscription and activity will appear here when those records exist.</span></div></section>
                @else
                    <section class="module-card"><div class="module-card__heading"><div><h2>{{ $page['title'] }}</h2><p>Data is loaded from the platform database and scoped by permission.</p></div><span class="listing-live-indicator"><span></span> Live data</span></div><div class="listing-empty"><strong>No records available</strong><span>There are no records to display for this module yet.</span></div></section>
                @endif
            </main>
        </div>
        <script>(() => { const root = document.documentElement; const button = document.querySelector('[data-theme-toggle]'); button?.addEventListener('click', () => { const theme = root.dataset.theme === 'dark' ? 'light' : 'dark'; root.dataset.theme = theme; localStorage.setItem('larevion-theme', theme); const icon = document.querySelector('[data-theme-icon]'); if (icon) icon.textContent = theme === 'dark' ? '☀' : '☾'; }); document.querySelector('[data-school-create-form]')?.addEventListener('submit', (event) => event.preventDefault()); })();</script>
    </body>
</html>

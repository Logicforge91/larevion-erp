<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0F172A"><title>Platform overview — {{ config('app.name', 'Larevion') }}</title>
        <script>(() => { try { document.documentElement.dataset.theme = localStorage.getItem('larevion-theme') || 'light'; } catch (error) { document.documentElement.dataset.theme = 'light'; } })();</script>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
        @endif
    </head>
    <body class="management-page super-admin-portal super-admin-dashboard-page">
        @php
            $schoolCount = $schoolCount ?? 0;
            $activeSchools = $activeSchools ?? 0;
            $studentCount = $studentCount ?? 0;
            $activeVendors = $activeVendors ?? 0;
            $monthlyRevenue = $monthlyRevenue ?? 0;
            $pendingApprovals = $pendingApprovals ?? 0;
            $revenueTrend = $revenueTrend ?? [];
            $hasRevenueData = $hasRevenueData ?? false;
            $activeDegrees = $activeDegrees ?? 0;
            $recentSchools = $recentSchools ?? collect();
            $schoolCurrency = (($school ?? null)?->currency ?: '₹');
        @endphp
        @include('school-admin.partials.icons')
        <div class="app-shell">
            @include('super-admin.partials.sidebar', ['activeSidebarKey' => 'dashboard'])
            <div class="overlay" id="superAdminOverlay"></div>
            <div class="main-panel">
                @include('super-admin.partials.header')
                <main class="management-content" id="main-content" tabindex="-1">
                    <section class="page-heading super-admin-heading"><div><div class="eyebrow"><i></i> Platform workspace</div><h1>Platform Overview</h1><p>Monitor the current school workspace and open role-based portals.</p></div><div class="heading-actions"><a class="btn btn-quiet" href="{{ route('super-admin.schools') }}"><svg class="icon icon-sm"><use href="#icon-school"/></svg>View schools</a></div></section>
                    <section class="metrics super-admin-metrics" aria-label="Platform overview metrics">@foreach([['value' => $schoolCount, 'label' => 'Total schools', 'icon' => 'school', 'tone' => 'blue'], ['value' => $activeSchools, 'label' => 'Active schools', 'icon' => 'shield', 'tone' => 'green'], ['value' => number_format($studentCount), 'label' => 'Total students', 'icon' => 'graduation', 'tone' => 'purple'], ['value' => $activeVendors, 'label' => 'Active vendors', 'icon' => 'store', 'tone' => 'orange'], ['value' => $schoolCurrency.' '.number_format($monthlyRevenue, 2), 'label' => 'Monthly revenue', 'icon' => 'chart', 'tone' => 'teal'], ['value' => $pendingApprovals, 'label' => 'Pending approvals', 'icon' => 'clock', 'tone' => 'red']] as $metric)<div class="metric"><div class="metric-icon {{ $metric['tone'] }}"><svg class="icon"><use href="#icon-{{ $metric['icon'] }}"/></svg></div><div class="metric-copy"><strong>{{ $metric['value'] }}</strong><span>{{ $metric['label'] }}</span></div></div>@endforeach</section>
                    <section class="super-admin-analytics-grid" aria-label="Platform analytics"><div class="panel revenue-panel"><div class="panel-heading"><div><h2>Platform revenue trend</h2><p class="panel-subtitle">Live financial records</p></div></div>@if($hasRevenueData)<div class="ui-chart"><div class="ui-chart__bars">@foreach($revenueTrend as $point)<i style="height: {{ $point['height'] }}%"><span>{{ $point['label'] }}</span></i>@endforeach</div></div><div class="revenue-summary"><span><i></i>Collected subscription revenue</span><strong>{{ $schoolCurrency }} {{ number_format((float) $monthlyRevenue, 2) }} <small>this month</small></strong></div>@else<div class="listing-empty"><strong>No revenue data available</strong><span>Revenue trends will appear after transactions are recorded.</span></div>@endif</div><div class="panel subscription-panel"><div class="panel-heading"><div><h2>School status</h2><p class="panel-subtitle">Current school records</p></div><a href="{{ route('super-admin.schools') }}">View all</a></div><div class="subscription-summary"><div class="subscription-donut" style="background: conic-gradient(var(--success) 0deg {{ $activeDegrees }}deg, var(--warning) {{ $activeDegrees }}deg 360deg);"><span><strong>{{ $schoolCount }}</strong><small>Total schools</small></span></div><div class="subscription-legend"><div><span class="legend-dot active"></span><span>Active</span><strong>{{ $activeSchools }}</strong></div><div><span class="legend-dot trial"></span><span>Other</span><strong>{{ max(0, $schoolCount - $activeSchools) }}</strong></div></div></div></div></section>
                    <section class="portals" aria-labelledby="portals-title"><div class="section-heading"><div><h2 id="portals-title">Role-based portals</h2><p>Open a focused workspace for each supported role.</p></div></div><div class="portal-grid">@foreach ($portals as $portal)<x-portal-card :portal="$portal" />@endforeach</div></section>
                    <section class="bottom-grid"><div class="panel"><div class="panel-heading"><h2>Recent schools</h2><a href="{{ route('super-admin.schools') }}">View all</a></div><div class="activity-list">@forelse($recentSchools as $recentSchool)<div class="activity-item"><div class="activity-symbol green"><svg class="icon icon-sm"><use href="#icon-school"/></svg></div><div class="activity-copy"><strong>{{ $recentSchool->name }}</strong><span>{{ ucfirst($recentSchool->status ?: 'inactive') }} · {{ number_format((int) $recentSchool->students_count) }} students</span></div><div class="activity-time">{{ optional($recentSchool->updated_at)->format('d M Y') ?: '—' }}</div></div>@empty<div class="listing-empty"><strong>No schools found</strong><span>Create a school record to start building the network.</span></div>@endforelse</div></div><div class="panel"><div class="panel-heading"><h2>Data health</h2></div><div class="listing-empty"><strong>Live database scope</strong><span>Metrics on this dashboard are calculated from the current tenant records.</span></div></div></section>
                </main>
            </div>
        </div>
        @include('super-admin.partials.scripts')
        <script>
            (() => {
                const root = document.documentElement;
                const button = document.querySelector('[data-theme-toggle]');
                const setTheme = (theme) => {
                    root.dataset.theme = theme;
                    localStorage.setItem('larevion-theme', theme);
                    const icon = document.querySelector('[data-theme-icon]');
                    if (icon) icon.textContent = theme === 'dark' ? '☀' : '☾';
                };

                button?.addEventListener('click', () => setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark'));
                setTheme(root.dataset.theme === 'dark' ? 'dark' : 'light');
            })();
        </script>
    </body>
</html>

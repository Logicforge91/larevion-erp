<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0F172A"><title>Platform overview — {{ config('app.name', 'Larevion') }}</title>
        @include('partials.workspace-head', ['extraEntries' => ['resources/js/super-admin.js']])
    </head>
    <body class="management-page super-admin-portal super-admin-dashboard-page">
        <a class="skip-link" href="#main-content">Skip to main content</a>
        @include('school-admin.partials.icons')
        <div class="app-shell">
            @include('super-admin.partials.sidebar', ['activeSidebarKey' => 'dashboard'])
            <div class="overlay" id="superAdminOverlay"></div>
            <div class="main-panel">
                @include('super-admin.partials.header')
                <main class="management-content" id="main-content" tabindex="-1">
                    @include('super-admin.partials.feedback')
                    <section class="page-heading super-admin-heading">
                        <div>
                            <div class="eyebrow"><i></i> Platform workspace</div>
                            <h1>Platform overview</h1>
                            <p>Keep schools, subscriptions and platform operations moving from one calm control center.</p>
                        </div>
                        <div class="heading-actions">
                            <a class="btn btn-quiet" href="{{ route('super-admin.schools') }}"><svg class="icon icon-sm"><use href="#icon-school"/></svg>View schools</a>
                        </div>
                    </section>

                    <section class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3 mb-4" aria-label="Platform overview metrics">
                        @foreach ([
                            ['value' => $schoolCount, 'label' => 'Total schools', 'icon' => 'buildings', 'tone' => 'primary'],
                            ['value' => $activeSchools, 'label' => 'Active schools', 'icon' => 'shield-check', 'tone' => 'success'],
                            ['value' => number_format($studentCount), 'label' => 'Total students', 'icon' => 'mortarboard', 'tone' => 'primary'],
                            ['value' => $activeVendors, 'label' => 'Active vendors', 'icon' => 'shop', 'tone' => 'warning'],
                            ['value' => $schoolCurrency.' '.number_format($monthlyRevenue, 2), 'label' => 'Monthly revenue', 'icon' => 'graph-up', 'tone' => 'info'],
                            ['value' => $pendingApprovals, 'label' => 'Pending approvals', 'icon' => 'clock', 'tone' => 'warning'],
                        ] as $metric)
                            <x-ui.bootstrap-stat :label="$metric['label']" :value="$metric['value']" :icon="$metric['icon']" :tone="$metric['tone']" />
                        @endforeach
                    </section>

                    <section class="admin-quick-actions" aria-labelledby="quick-actions-title">
                        <div class="section-heading"><div><h2 id="quick-actions-title">Quick actions</h2><p>Jump straight into the work that needs attention.</p></div></div>
                        <div class="admin-quick-actions__grid">
                            <a href="{{ route('super-admin.module', ['module' => 'school-approvals']) }}"><span class="admin-quick-actions__icon admin-quick-actions__icon--red"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>Review approvals</strong><small>{{ $pendingApprovals }} waiting for review</small></span><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                            <a href="{{ route('super-admin.module', ['module' => 'tenants']) }}"><span class="admin-quick-actions__icon admin-quick-actions__icon--purple"><svg class="icon icon-sm"><use href="#icon-settings"/></svg></span><span><strong>Manage workspaces</strong><small>Configure tenant access</small></span><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                            <a href="{{ route('super-admin.module', ['module' => 'subscriptions']) }}"><span class="admin-quick-actions__icon admin-quick-actions__icon--teal"><svg class="icon icon-sm"><use href="#icon-calendar"/></svg></span><span><strong>Track subscriptions</strong><small>Review billing health</small></span><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                            <a href="{{ route('super-admin.module', ['module' => 'support-tickets']) }}"><span class="admin-quick-actions__icon admin-quick-actions__icon--blue"><svg class="icon icon-sm"><use href="#icon-question"/></svg></span><span><strong>Open support</strong><small>Help schools and vendors</small></span><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                        </div>
                    </section>

                    <section class="super-admin-analytics-grid" aria-label="Platform analytics">
                        <div class="panel revenue-panel">
                            <div class="panel-heading"><div><h2>Platform revenue trend</h2><p class="panel-subtitle">Live financial records</p></div><a href="{{ route('super-admin.module', ['module' => 'transactions']) }}">View transactions</a></div>
                            @if ($hasRevenueData)
                                <div class="d-grid gap-2 mb-3" aria-label="Collected subscription revenue by month">
                                    @php($peakRevenue = max(array_column($revenueTrend, 'amountMinor')))
                                    @foreach ($revenueTrend as $point)
                                        @php($shareOfPeak = $peakRevenue > 0 ? round(100 * $point['amountMinor'] / $peakRevenue) : 0)
                                        <div>
                                            <div class="d-flex justify-content-between gap-2 small mb-1">
                                                <span>{{ $point['label'] }}</span>
                                                <strong>{{ $schoolCurrency }} {{ number_format($point['amount'], 2) }}</strong>
                                            </div>
                                            <div class="progress" role="img" aria-label="{{ $point['label'] }} revenue is {{ $shareOfPeak }} percent of the highest month shown">
                                                <div class="progress-bar" style="width: {{ $shareOfPeak }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="revenue-summary"><span><i></i>Collected subscription revenue</span><strong>{{ $schoolCurrency }} {{ number_format((float) $monthlyRevenue, 2) }} <small>this month</small></strong></div>
                            @else
                                <x-ui.bootstrap-empty title="No revenue data available" description="Revenue trends will appear after transactions are recorded." icon="graph-up">
                                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('super-admin.module', ['module' => 'transactions']) }}">Open transactions</a>
                                </x-ui.bootstrap-empty>
                            @endif
                        </div>
                        <div class="panel subscription-panel">
                            <div class="panel-heading"><div><h2>School status</h2><p class="panel-subtitle">Current school records</p></div><a href="{{ route('super-admin.schools') }}">View all</a></div>
                            <div class="subscription-summary"><div class="subscription-donut"><span><strong>{{ $schoolCount }}</strong><small>Total schools</small></span></div><div class="subscription-legend"><div><span class="legend-dot active"></span><span>Active</span><strong>{{ $activeSchools }}</strong></div><div><span class="legend-dot trial"></span><span>Other</span><strong>{{ max(0, $schoolCount - $activeSchools) }}</strong></div></div></div>
                        </div>
                    </section>

                    <section class="portals" aria-labelledby="portals-title"><div class="section-heading"><div><h2 id="portals-title">Role-based portals</h2><p>Open a focused workspace for each supported role.</p></div></div><div class="portal-grid">@foreach ($portals as $portal)<x-portal-card :portal="$portal" />@endforeach</div></section>

                    <section class="bottom-grid rd-dashboard--platform">
                        <div class="panel"><div class="panel-heading"><div><h2>Support queue</h2><p class="panel-subtitle">{{ $platformDashboard['openTickets'] }} open tickets</p></div><a href="{{ route('super-admin.module', ['module' => 'support-tickets']) }}">Open support</a></div>
                            <div class="rd-list">
                                @forelse ($platformDashboard['recentTickets'] as $ticket)
                                    <div class="rd-list-item">
                                        <span><strong>{{ $ticket['subject'] }}</strong><small>{{ $ticket['status'] }} · {{ $ticket['priority'] }} priority · Updated {{ $ticket['updated'] ?: '—' }}</small></span>
                                        <button type="button" class="portal-row-button" data-rd-detail="{{ $ticket['detailId'] }}" aria-haspopup="dialog">View</button>
                                    </div>
                                @empty
                                    <div class="rd-empty-note"><strong>No support tickets</strong><span>Tickets raised by schools and vendors will appear here.</span></div>
                                @endforelse
                            </div>
                        </div>
                        <div class="panel"><div class="panel-heading"><div><h2>Platform health</h2><p class="panel-subtitle">Watch items</p></div></div>
                            <div class="rd-list">
                                <div class="rd-list-item"><span><strong>Subscriptions expiring in 14 days</strong><small>Renewal follow-up needed</small></span><span class="rd-chip">{{ $platformDashboard['expiringSoon'] }}</span></div>
                                <div class="rd-list-item"><span><strong>Suspended / inactive schools</strong><small>Review tenant access</small></span><span class="rd-chip">{{ $platformDashboard['suspendedSchools'] }}</span></div>
                                <div class="rd-list-item"><span><strong>Vendors awaiting verification</strong><small>Pending verification</small></span><span class="rd-chip">{{ $platformDashboard['pendingVendors'] }}</span></div>
                                @foreach ($platformDashboard['schoolsByStatus'] as $row)
                                    <div class="rd-list-item"><span><strong>{{ $row['status'] }} schools</strong></span><span class="rd-chip">{{ $row['count'] }}</span></div>
                                @endforeach
                            </div>
                        </div>
                    </section>

                    <section class="bottom-grid">
                        <div class="panel"><div class="panel-heading"><h2>Recent schools</h2><a href="{{ route('super-admin.schools') }}">View all</a></div><div class="activity-list">@forelse ($recentSchools as $recentSchool)<div class="activity-item"><div class="activity-symbol green"><svg class="icon icon-sm"><use href="#icon-school"/></svg></div><div class="activity-copy"><strong>{{ $recentSchool->name }}</strong><span>{{ ucfirst($recentSchool->status ?: 'inactive') }} · {{ number_format((int) $recentSchool->students_count) }} students</span></div><div class="activity-time">{{ optional($recentSchool->updated_at)->format('d M Y') ?: '—' }}</div></div>@empty<div class="listing-empty"><strong>No schools found</strong><span>Create a school record to start building the network.</span></div>@endforelse</div></div>
                        <div class="panel"><div class="panel-heading"><div><h2>Data health</h2><p class="panel-subtitle">Platform readiness</p></div><a href="{{ route('super-admin.module', ['module' => 'audit-logs']) }}">Audit logs</a></div><div class="admin-health-list"><div><span class="admin-health-list__icon is-green"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>Tenant isolation</strong><small>Workspace data is scoped</small></span><b>Healthy</b></div><div><span class="admin-health-list__icon is-blue"><svg class="icon icon-sm"><use href="#icon-shield"/></svg></span><span><strong>Access control</strong><small>Roles and permissions active</small></span><b>Healthy</b></div><div><span class="admin-health-list__icon is-purple"><svg class="icon icon-sm"><use href="#icon-clock"/></svg></span><span><strong>Activity monitoring</strong><small>Audit trail is available</small></span><b>Live</b></div></div></div>
                    </section>
                </main>
            </div>
        </div>
        @include('partials.role-dashboard-dialog', ['details' => $ticketDetails])
        @include('super-admin.partials.scripts')
        @include('partials.workspace-toast-flash')
    </body>
</html>

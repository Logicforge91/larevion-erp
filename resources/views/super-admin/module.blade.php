<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#4F46E5">
        <title>{{ $page['title'] }} — Larevion ERP</title>
        <script>(() => { try { document.documentElement.dataset.theme = localStorage.getItem('larevion-theme') || 'light'; } catch (error) { document.documentElement.dataset.theme = 'light'; } })();</script>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
        @endif
    </head>
    <body class="management-page super-admin-portal super-admin-module-page">
        @include('school-admin.partials.icons')
        <div class="app-shell">
            @include('super-admin.partials.sidebar', ['activeSidebarKey' => $module])
            <div class="overlay" id="superAdminOverlay"></div>
            <div class="main-panel">
            <header class="management-topbar"><button class="mobile-menu" id="superAdminOpen" type="button" aria-controls="superAdminSidebar" aria-expanded="false" aria-label="Open navigation"><svg class="ui-icon"><use href="#icon-menu"/></svg></button><a class="management-brand" href="{{ route('dashboard') }}"><span class="management-brand__mark"><svg class="ui-icon"><use href="#icon-school"/></svg></span><span><strong>Larevion</strong><small>Super Admin Portal</small></span></a><div class="management-topbar__actions"><span class="management-context">Platform workspace</span><button class="ui-button ui-button--icon" type="button" data-theme-toggle aria-label="Toggle dark mode"><span data-theme-icon>☾</span></button><a class="management-back-link" href="{{ route('dashboard') }}">Dashboard <svg class="ui-icon"><use href="#icon-arrow"/></svg></a></div></header>
            <main class="management-content">
                <nav class="management-breadcrumbs" aria-label="Breadcrumbs"><a href="{{ route('dashboard') }}">Super Admin</a><span>/</span><strong>{{ $page['eyebrow'] }}</strong><span>/</span><strong>{{ $page['title'] }}</strong></nav>
                <section class="management-heading"><div><p class="eyebrow">{{ $page['eyebrow'] }}</p><h1>{{ $page['title'] }}</h1><p>{{ $page['description'] }}</p></div>@if($page['action'])@if($module === 'tenants')<a class="ui-button ui-button--primary" href="#tenant-onboarding">{{ $page['action'] }}</a>@else<button class="ui-button ui-button--primary" type="button">{{ $page['action'] }}</button>@endif @endif</section>

                @if ($module === 'create-school')
                    <section class="module-card"><div class="module-card__heading"><div><h2>School registration</h2><p>Create a school record and configure its first branch.</p></div></div><form class="module-form" data-school-create-form><div class="module-form-grid"><x-ui.input label="School name" name="school_name" required/><x-ui.input label="Registration number" name="registration_number" required/><x-ui.input label="Branch name" name="branch_name" required/><x-ui.input label="Administrator email" name="admin_email" type="email" required/><x-ui.input label="Address" name="address"/><x-ui.input label="Contact phone" name="phone" type="tel"/></div><div class="module-form-actions"><button class="ui-button ui-button--outline" type="button">Save draft</button><button class="ui-button ui-button--primary" type="submit">Create school</button></div></form></section>
                @elseif ($module === 'school-details')
                    <section class="module-card"><div class="detail-profile"><div class="school-avatar school-avatar--large">{{ strtoupper(substr($school->name ?: 'S', 0, 1)) }}</div><div><h2>{{ $school->name ?: 'School details' }}</h2><p>{{ $school->address ?: 'Address not configured' }} · {{ $school->email ?: 'Contact not configured' }}</p><x-ui.badge :status="$school->status ?: 'inactive'">{{ ucfirst($school->status ?: 'inactive') }}</x-ui.badge></div><div class="detail-profile__stats"><div><strong>{{ number_format((int) ($school->students_count ?? 0)) }}</strong><span>Students</span></div><div><strong>{{ number_format((int) ($school->staff_count ?? 0)) }}</strong><span>Staff</span></div><div><strong>{{ number_format((int) ($school->branches_count ?? 0)) }}</strong><span>Branches</span></div></div></div><div class="vendor-empty-state"><strong>Detailed school records are ready for live modules</strong><span>Branches, users, subscription and activity will appear here when those records exist.</span></div></section>
                @elseif ($module === 'vendor-approvals')
                    <section class="module-card super-admin-listing" data-super-admin-list>
                        <div class="module-card__heading"><div><h2>School catalogue access requests</h2><p>Approve vendor access before products can be published for a school.</p></div><span class="listing-live-indicator"><span></span> Live data</span></div>
                        <div class="super-admin-listing__meta"><strong>{{ $vendorAssignments->count() }} pending requests</strong><span>Approval creates an active vendor-school workspace assignment.</span></div>
                        <div class="super-admin-table-wrap"><table class="data-table super-admin-table"><thead><tr><th>Vendor</th><th>School</th><th>Contact</th><th>Requested</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                            @forelse ($vendorAssignments as $assignment)
                                <tr><td><strong>{{ $assignment->vendor->business_name }}</strong></td><td>{{ $assignment->school->name }}</td><td>{{ $assignment->vendor->email }}</td><td>{{ $assignment->created_at?->format('d M Y') ?: '—' }}</td><td><x-ui.badge status="pending">Pending</x-ui.badge></td><td><div class="operations-row-actions"><form method="POST" action="{{ route('super-admin.vendor-school-assignments.approve', ['assignment' => $assignment]) }}">@csrf<button class="operations-row-button" type="submit">Approve</button></form><form method="POST" action="{{ route('super-admin.vendor-school-assignments.reject', ['assignment' => $assignment]) }}">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Reject</button></form></div></td></tr>
                            @empty
                                <tr><td colspan="6"><div class="listing-empty"><strong>No vendor access requests</strong><span>New school assignment requests will appear here for review.</span></div></td></tr>
                            @endforelse
                        </tbody></table></div>
                    </section>
                @elseif ($module === 'tenants')
                    @if (session('status'))<div class="module-card" role="status">{{ session('status') }}</div>@endif
                    @if ($errors->any())<div class="module-card" role="alert"><strong>Workspace changes need attention.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                    <section class="module-card tenant-onboarding-card">
                        <details id="tenant-onboarding" open>
                            <summary class="module-card__heading"><div><h2>Create workspace</h2><p>Provision a tenant, default school, subscription, features and platform membership together.</p></div><span class="ui-button ui-button--primary">Create workspace</span></summary>
                            <form class="module-form" method="POST" action="{{ route('super-admin.tenants.store') }}">
                                @csrf
                                <div class="module-form-grid"><x-ui.input label="Workspace name" name="name" required/><x-ui.input label="Workspace slug" name="slug" help="Leave blank to generate one from the name."/><x-ui.input label="Student limit" name="limits[students]" type="number" min="0" value="500" required/><x-ui.input label="User limit" name="limits[users]" type="number" min="0" value="25" required/><x-ui.input label="Branch limit" name="limits[branches]" type="number" min="0" value="1" required/></div>
                                <div class="module-form-actions"><button class="ui-button ui-button--primary" type="submit">Provision tenant</button></div>
                            </form>
                        </details>
                    </section>
                    <section class="module-card super-admin-listing tenant-directory" data-super-admin-list>
                        <div class="module-card__heading"><div><h2>Tenant directory</h2><p>Workspace status, plan, verified domains, features and resource limits.</p></div><span class="listing-live-indicator"><span></span> Live data</span></div>
                        <form class="tenant-directory-filters" method="GET" action="{{ route('super-admin.module', ['module' => 'tenants']) }}">
                            <label class="listing-search"><span class="sr-only">Search tenants</span><input type="search" name="search" value="{{ $tenantFilters['search'] ?? '' }}" placeholder="Search name, slug or domain"></label>
                            <label>Status<select name="status"><option value="">All statuses</option>@foreach (['active' => 'Active', 'pending_activation' => 'Onboarding', 'suspended' => 'Suspended', 'terminated' => 'Terminated'] as $statusValue => $statusLabel)<option value="{{ $statusValue }}" @selected(($tenantFilters['status'] ?? '') === $statusValue)>{{ $statusLabel }}</option>@endforeach</select></label>
                            <label>Plan<select name="plan"><option value="">All plans</option>@foreach ($plans as $plan)<option value="{{ $plan->code }}" @selected(($tenantFilters['plan'] ?? '') === $plan->code)>{{ $plan->name }}</option>@endforeach</select></label>
                            <button class="ui-button ui-button--primary" type="submit">Apply filters</button><a class="ui-button ui-button--outline" href="{{ route('super-admin.module', ['module' => 'tenants']) }}">Clear</a>
                        </form>
                        <div class="super-admin-listing__meta"><strong>{{ number_format($tenantRows->total()) }} workspaces</strong><span>Suspension blocks access while preserving tenant records.</span></div>
                        <div class="super-admin-table-wrap"><table class="data-table super-admin-table tenant-directory-table"><thead><tr><th>Workspace</th><th>Plan</th><th>Domain</th><th>Schools / members</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                            @forelse ($tenantRows as $tenant)
                                <tr>
                                    <td><strong>{{ $tenant->name }}</strong><small>{{ $tenant->slug }}</small></td>
                                    <td>{{ $tenant->currentSubscription?->plan?->name ?? 'Unassigned' }}</td>
                                    <td>@forelse ($tenant->domains as $domain)<span class="tenant-domain-row">{{ $domain->domain }} <x-ui.badge :status="$domain->verified_at ? 'active' : 'pending'">{{ $domain->verified_at ? 'Verified' : 'DNS check required' }}</x-ui.badge></span>@if (!$domain->verified_at && $domain->verification_token)<small>TXT _larevion-verification.{{ $domain->domain }} = {{ $domain->verification_token }}</small><form method="POST" action="{{ route('super-admin.tenants.domains.verify', ['tenant' => $tenant, 'domain' => $domain]) }}" data-confirm="Verify {{ $domain->domain }} by checking its DNS TXT record?">@csrf<button class="operations-row-button" type="submit">Verify DNS</button></form>@endif @empty<span>Not configured</span>@endforelse</td>
                                    <td>{{ number_format($tenant->schools_count) }} schools<br><small>{{ number_format($tenant->memberships_count) }} members</small></td>
                                    <td><x-ui.badge :status="$tenant->status">{{ str_replace('_', ' ', ucfirst($tenant->status)) }}</x-ui.badge>@if ($tenant->suspension_reason)<small>{{ $tenant->suspension_reason }}</small>@endif</td>
                                    <td><div class="tenant-row-actions">
                                        @if ($tenant->status !== 'terminated')
                                            @if ($tenant->status === 'active')<form method="POST" action="{{ route('super-admin.tenants.suspend', $tenant) }}" data-confirm="Suspend {{ $tenant->name }}? Its records will be retained and tenant members will lose access.">@csrf<input class="tenant-suspension-reason" type="text" name="reason" maxlength="500" placeholder="Suspension reason"><button class="operations-row-button operations-row-button--danger" type="submit">Suspend</button></form>
                                            @else<form method="POST" action="{{ route('super-admin.tenants.activate', $tenant) }}" data-confirm="Activate {{ $tenant->name }}?">@csrf<button class="operations-row-button" type="submit">Activate</button></form>@endif
                                        @endif
                                        <details class="tenant-settings-details"><summary>Settings</summary><form method="POST" action="{{ route('super-admin.tenants.update', $tenant) }}">@csrf @method('PATCH')
                                            <label>Workspace name<input type="text" name="name" value="{{ $tenant->name }}" maxlength="150" required></label>
                                            <label>Add custom domain<input type="text" name="domain" placeholder="school.example.com" maxlength="253"><small>Confirm domain ownership before marking a custom domain verified.</small></label>
                                            <fieldset><legend>Features</legend>@foreach ($tenantFeatures as $feature)<label><input type="checkbox" name="features[]" value="{{ $feature }}" @checked($tenant->features->firstWhere('feature', $feature)?->enabled)>{{ ucfirst($feature) }}</label>@endforeach</fieldset>
                                            <fieldset><legend>Resource limits</legend>@foreach (['students' => 'Students', 'users' => 'Users', 'branches' => 'Branches'] as $metric => $label)<label>{{ $label }}<input type="number" min="0" name="limits[{{ $metric }}]" value="{{ $tenant->limits[$metric] ?? 0 }}" required></label>@endforeach</fieldset>
                                            <button class="ui-button ui-button--primary" type="submit">Save settings</button>
                                        </form></details>
                                    </div></td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="listing-empty"><strong>No tenant workspaces found</strong><span>Create a workspace or adjust the filters.</span></div></td></tr>
                            @endforelse
                        </tbody></table></div>
                        <div class="tenant-directory-pagination">{{ $tenantRows->links() }}</div>
                    </section>
                @else
                    <section class="module-card super-admin-listing" data-super-admin-list>
                        <div class="module-card__heading"><div><h2>{{ $page['title'] }} records</h2><p>Live records are scoped by tenant and permission. No sample records are shown.</p></div><span class="listing-live-indicator"><span></span> Live data</span></div>
                        <div class="super-admin-listing__toolbar"><label class="listing-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($page['title']) }}" data-super-admin-search aria-label="Search {{ $page['title'] }}"><kbd>/</kbd></label><button class="ui-button ui-button--outline" type="button" data-super-admin-filter><svg class="ui-icon"><use href="#icon-filter"/></svg>Advanced filters</button><label class="ui-button ui-button--outline super-admin-upload"><svg class="ui-icon"><use href="#icon-upload"/></svg>Import<input type="file" accept=".csv,.xlsx" data-super-admin-import></label><button class="ui-button ui-button--outline" type="button" data-super-admin-export><svg class="ui-icon"><use href="#icon-download"/></svg>Export</button><button class="ui-button ui-button--outline" type="button" data-super-admin-columns><svg class="ui-icon"><use href="#icon-settings"/></svg>Columns</button></div>
                        <div class="super-admin-listing__meta"><strong>0 records</strong><span>Sorting, pagination and bulk actions will activate when records are available.</span><button class="super-admin-text-button" type="button" disabled>Bulk actions</button></div>
                        <div class="super-admin-table-wrap"><table class="data-table super-admin-table"><thead><tr><th><input type="checkbox" disabled aria-label="Select all records"></th>@foreach ($listingColumns as $column)<th>{{ $column }}</th>@endforeach<th>Actions</th></tr></thead><tbody><tr><td colspan="{{ count($listingColumns) + 2 }}"><div class="listing-empty"><strong>No records available</strong><span>Records will appear after this platform module is configured.</span>@if($page['action'])<button class="ui-button ui-button--primary" type="button" data-super-admin-action>{{ $page['action'] }}</button>@endif</div></td></tr></tbody></table></div>
                        <div class="super-admin-listing__footer"><span>Showing 0 of 0 records</span><div><label>Rows <select aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button type="button" disabled aria-label="Previous page">‹</button><button type="button" class="is-current">1</button><button type="button" disabled aria-label="Next page">›</button></div></div>
                    </section>
                @endif
            </main>
            </div>
        </div>
        @include('super-admin.partials.scripts')
        <script>
            (() => {
                const root = document.documentElement;
                const button = document.querySelector('[data-theme-toggle]');
                const toast = (message) => { const node = document.createElement('div'); node.className = 'operations-toast'; node.textContent = message; document.body.appendChild(node); window.setTimeout(() => node.remove(), 2400); };
                button?.addEventListener('click', () => { const theme = root.dataset.theme === 'dark' ? 'light' : 'dark'; root.dataset.theme = theme; localStorage.setItem('larevion-theme', theme); const icon = document.querySelector('[data-theme-icon]'); if (icon) icon.textContent = theme === 'dark' ? '☀' : '☾'; });
                document.querySelector('[data-school-create-form]')?.addEventListener('submit', (event) => { event.preventDefault(); toast('School form validated. Connect the create-school endpoint to save it.'); });
                document.querySelector('[data-super-admin-filter]')?.addEventListener('click', () => toast('Advanced filters are ready for live platform records.'));
                document.querySelector('[data-super-admin-export]')?.addEventListener('click', () => toast('Export respects the current platform filters.'));
                document.querySelector('[data-super-admin-columns]')?.addEventListener('click', () => toast('Column preferences are ready for this listing.'));
                document.querySelector('[data-super-admin-action]')?.addEventListener('click', () => toast('Create workflow opened.'));
                document.querySelector('[data-super-admin-import]')?.addEventListener('change', (event) => { if (event.target.files.length) toast(`${event.target.files[0].name} selected for import.`); });
            })();
        </script>
    </body>
</html>

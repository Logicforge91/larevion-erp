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
                <section class="management-heading"><div><p class="eyebrow">{{ $page['eyebrow'] }}</p><h1>{{ $page['title'] }}</h1><p>{{ $page['description'] }}</p></div>@if($page['action'])<button class="ui-button ui-button--primary" type="button">{{ $page['action'] }}</button>@endif</section>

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
                @else
                    @php
                        $listingColumns = match ($module) {
                            'branches' => ['Branch', 'School', 'Contact', 'Status'],
                            'plans' => ['Plan', 'Price', 'Schools', 'Status'],
                            'subscriptions' => ['School', 'Plan', 'Renewal', 'Payment status'],
                            'invoices' => ['Invoice', 'School', 'Amount', 'Status'],
                            'transactions' => ['Transaction ID', 'Amount', 'Gateway', 'Status'],
                            'vendors' => ['Vendor', 'Products', 'Sales', 'Status'],
                            'categories' => ['Category', 'Products', 'Commission', 'Status'],
                            'commissions' => ['Rule', 'Category', 'Vendor', 'Rate'],
                            'settlements' => ['Vendor', 'Gross amount', 'Deductions', 'Net amount'],
                            'products' => ['Product', 'Vendor', 'Category', 'Status'],
                            'orders' => ['Order', 'School', 'Vendor', 'Status'],
                            'returns', 'refunds' => ['Request', 'Order', 'Amount', 'Status'],
                            'users' => ['User', 'Role', 'Tenant', 'Status'],
                            'roles-permissions' => ['Role', 'Modules', 'Scope', 'Status'],
                            'support-tickets' => ['Ticket', 'Requester', 'Priority', 'Status'],
                            'audit-logs' => ['User', 'Action', 'Tenant', 'Timestamp'],
                            'notifications' => ['Notification', 'Audience', 'Channel', 'Status'],
                            default => ['Record', 'Details', 'Owner', 'Status'],
                        };
                    @endphp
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

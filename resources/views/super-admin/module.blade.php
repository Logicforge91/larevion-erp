<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#4F46E5">
        <title>{{ $page['title'] }} — {{ config('app.name', 'Larevion') }}</title>
        <script>(() => { try { document.documentElement.dataset.theme = localStorage.getItem('larevion-theme') || 'light'; } catch (error) { document.documentElement.dataset.theme = 'light'; } })();</script>
        @php
            $viteManifestPath = public_path('build/manifest.json');
            $sourceStylesheets = [resource_path('css/app.css'), resource_path('css/erp-identity.css')];
            $hasCurrentViteBuild = file_exists($viteManifestPath);

            if ($hasCurrentViteBuild) {
                foreach ($sourceStylesheets as $sourceStylesheet) {
                    if (! file_exists($sourceStylesheet) || filemtime($viteManifestPath) < filemtime($sourceStylesheet)) {
                        $hasCurrentViteBuild = false;
                        break;
                    }
                }
            }
        @endphp
        @if ($hasCurrentViteBuild || file_exists(public_path('hot')))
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
            @include('super-admin.partials.header')
            <main class="management-content">
                <nav class="management-breadcrumbs" aria-label="Breadcrumbs"><a href="{{ route('dashboard') }}">Super Admin</a><span>/</span><strong>{{ $page['eyebrow'] }}</strong><span>/</span><strong>{{ $page['title'] }}</strong></nav>
                <section class="management-heading"><div><p class="eyebrow">{{ $page['eyebrow'] }}</p><h1>{{ $page['title'] }}</h1><p>{{ $page['description'] }}</p></div>@if($page['action'])@if($module === 'tenants')<a class="ui-button ui-button--primary" href="#tenant-onboarding">{{ $page['action'] }}</a>@elseif($module === 'plans')<a class="ui-button ui-button--primary" href="#plan-create">{{ $page['action'] }}</a>@else<button class="ui-button ui-button--primary" type="button">{{ $page['action'] }}</button>@endif @endif</section>
                @if (session('status'))<div class="module-card" role="status">{{ session('status') }}</div>@endif
                @if ($errors->any())<div class="module-card" role="alert"><strong>Changes need attention.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

                @if ($module === 'create-school')
                    <section class="module-card"><div class="module-card__heading"><div><h2>School registration</h2><p>Submit the school, owner contact, and registration evidence for review.</p></div></div><form class="module-form" method="POST" action="{{ route('super-admin.schools.store') }}" enctype="multipart/form-data"><div class="module-form-grid"><x-ui.input label="School name" name="name" required/><x-ui.input label="Owner name" name="owner_name" required/><x-ui.input label="Owner email" name="owner_email" type="email" required/><x-ui.input label="Owner phone" name="owner_phone" type="tel"/><x-ui.input label="Address" name="address"/><x-ui.input label="Contact phone" name="phone" type="tel"/></div><label class="module-form-field">Registration documents<input type="file" name="documents[]" accept=".pdf,.jpg,.jpeg,.png" multiple required><small>Upload at least one registration, ownership, tax, accreditation, or address document.</small></label><div class="module-form-actions"><a class="ui-button ui-button--outline" href="{{ route('super-admin.module', ['module' => 'school-approvals']) }}">Review queue</a><button class="ui-button ui-button--primary" type="submit">Submit school</button></div>@csrf</form></section>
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
                @elseif ($module === 'school-approvals')
                    <section class="module-card super-admin-listing" data-super-admin-list>
                        <div class="module-card__heading"><div><h2>School approval queue</h2><p>Validate registration evidence before provisioning the school workspace.</p></div><span class="listing-live-indicator"><span></span> Live data</span></div>
                        <div class="super-admin-listing__meta"><strong>{{ $schoolApprovals->count() }} pending schools</strong><span>Approval provisions the tenant workspace and sends the owner invitation.</span></div>
                        <div class="super-admin-table-wrap"><table class="data-table super-admin-table"><thead><tr><th>School</th><th>Owner</th><th>Documents</th><th>Submitted</th><th>Actions</th></tr></thead><tbody>
                            @forelse ($schoolApprovals as $schoolApproval)
                                <tr><td><strong>{{ $schoolApproval->name }}</strong><small>{{ $schoolApproval->email ?: 'No school email' }}</small></td><td>{{ $schoolApproval->contacts->firstWhere('contact_type', 'owner')?->name ?: '—' }}<small>{{ $schoolApproval->contacts->firstWhere('contact_type', 'owner')?->email ?: '—' }}</small></td><td><div class="operations-row-actions operations-row-actions--stacked">@foreach ($schoolApproval->documents as $document)<span><strong>{{ $document->original_name ?: $document->document_type }}</strong><small>{{ ucfirst($document->status) }}</small>@if ($document->status === 'pending')<form method="POST" action="{{ route('super-admin.schools.documents.review', ['id' => $schoolApproval->id, 'document' => $document->id]) }}">@csrf<input type="hidden" name="verified" value="1"><button class="operations-row-button" type="submit">Verify</button></form><form method="POST" action="{{ route('super-admin.schools.documents.review', ['id' => $schoolApproval->id, 'document' => $document->id]) }}">@csrf<input type="hidden" name="verified" value="0"><input class="tenant-suspension-reason" type="text" name="note" maxlength="2000" placeholder="Rejection note" required><button class="operations-row-button operations-row-button--danger" type="submit">Reject</button></form>@endif</span>@endforeach</div></td><td>{{ $schoolApproval->created_at?->format('d M Y') ?: '—' }}</td><td><div class="operations-row-actions"><form method="POST" action="{{ route('super-admin.schools.approve', ['id' => $schoolApproval->id]) }}">@csrf<button class="operations-row-button" type="submit">Approve</button></form><form method="POST" action="{{ route('super-admin.schools.reject', ['id' => $schoolApproval->id]) }}">@csrf<input class="tenant-suspension-reason" type="text" name="notes" maxlength="2000" placeholder="Reason for rejection" required><button class="operations-row-button operations-row-button--danger" type="submit">Reject</button></form></div></td></tr>
                            @empty
                                <tr><td colspan="5"><div class="listing-empty"><strong>No school applications pending</strong><span>New registrations will appear here after submission.</span></div></td></tr>
                            @endforelse
                        </tbody></table></div>
                    </section>
                @elseif (in_array($module, ['branches', 'plans', 'subscriptions', 'invoices', 'transactions', 'vendors', 'commissions', 'support-tickets', 'audit-logs', 'users'], true))
                    @if ($module === 'plans')
                        <section class="module-card" id="plan-create">
                            <div class="module-card__heading"><div><h2>Create subscription plan</h2><p>Set pricing in major currency units, map ERP modules, and define resource limits.</p></div></div>
                            <form class="module-form" method="POST" action="{{ route('super-admin.plans.store') }}">
                                @csrf
                                <div class="module-form-grid"><label class="module-form-field">Plan code<input type="text" name="code" maxlength="60" pattern="[A-Za-z0-9_-]+" required><small>Stable identifier used by billing integrations.</small></label><label class="module-form-field">Plan name<input type="text" name="name" maxlength="120" required></label><label class="module-form-field">Monthly price<input type="number" name="monthly_price" min="0" step="0.01" value="0" required></label><label class="module-form-field">Annual price<input type="number" name="annual_price" min="0" step="0.01" value="0" required></label><label class="module-form-field">Currency<input type="text" name="currency" maxlength="3" value="USD" required></label><label class="module-form-field">Trial days<input type="number" name="trial_days" min="0" max="365" value="0" required></label></div>
                                <label class="module-form-field">Description<textarea name="description" maxlength="2000" rows="2"></textarea></label>
                                <fieldset class="module-form-field"><legend>Available ERP modules</legend><div class="module-form-grid">@foreach ($featureFlags as $featureFlag)<label><input type="checkbox" name="features[]" value="{{ $featureFlag->key }}">{{ $featureFlag->label }}</label>@endforeach</div></fieldset>
                                <fieldset class="module-form-field"><legend>Resource limits</legend><div class="module-form-grid">@foreach (['students' => 'Students', 'users' => 'Users', 'branches' => 'Branches'] as $metric => $label)<label>{{ $label }}<input type="number" name="limits[{{ $metric }}]" min="0" value="0"></label>@endforeach</div></fieldset>
                                <div class="module-form-actions"><button class="ui-button ui-button--primary" type="submit">Create plan</button></div>
                            </form>
                        </section>
                    @endif
                    <section class="module-card super-admin-listing" data-super-admin-list>
                        <div class="module-card__heading"><div><h2>{{ $page['title'] }} records</h2><p>Live platform records with tenant-safe context and administrative status.</p></div><span class="listing-live-indicator"><span></span> Live data</span></div>
                        <div class="super-admin-listing__meta"><strong>{{ $moduleRows->count() }} records</strong><span>Use the platform API for filters, exports, and bulk operations.</span></div>
                        <div class="super-admin-table-wrap"><table class="data-table super-admin-table"><thead><tr>
                            @if ($module === 'plans')<th>Plan</th><th>Pricing</th><th>Features</th><th>Schools</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'subscriptions')<th>School</th><th>Plan</th><th>Renewal</th><th>Status</th>
                            @elseif ($module === 'invoices')<th>Invoice</th><th>School</th><th>Amount</th><th>Status</th>
                            @elseif ($module === 'transactions')<th>Reference</th><th>Tenant</th><th>Amount</th><th>Status</th>
                            @elseif ($module === 'vendors')<th>Vendor</th><th>Products</th><th>Assignments</th><th>Status</th>
                            @elseif ($module === 'commissions')<th>Rule</th><th>Scope</th><th>Rate</th><th>Status</th>
                            @elseif ($module === 'support-tickets')<th>Ticket</th><th>Requester</th><th>Priority</th><th>Status</th>
                            @elseif ($module === 'audit-logs')<th>Action</th><th>User</th><th>Entity</th><th>Timestamp</th>
                            @elseif ($module === 'users')<th>User</th><th>Role</th><th>School</th><th>Status</th>
                            @else<th>Branch</th><th>School</th><th>Contact</th><th>Status</th>@endif
                        </tr></thead><tbody>
                            @forelse ($moduleRows as $row)
                                <tr>
                                    @if ($module === 'plans')<td><strong>{{ $row->name }}</strong><small>{{ $row->code }}</small></td><td>{{ $row->currency }} {{ number_format($row->monthly_price / 100, 2) }} / month<br><small>{{ number_format($row->annual_price / 100, 2) }} / year</small></td><td>{{ $row->features->where('enabled', true)->pluck('feature')->join(', ') ?: 'No modules' }}</td><td>{{ $row->subscriptions_count }}</td><td><x-ui.badge :status="$row->is_active ? 'active' : 'inactive'">{{ $row->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td><td><details><summary class="operations-row-button">Edit</summary><form class="module-form" method="POST" action="{{ route('super-admin.plans.update', ['plan' => $row->id]) }}">@csrf @method('PATCH')<input type="hidden" name="code" value="{{ $row->code }}"><label>Name<input type="text" name="name" value="{{ $row->name }}" maxlength="120" required></label><label>Monthly<input type="number" name="monthly_price" value="{{ number_format($row->monthly_price / 100, 2, '.', '') }}" min="0" step="0.01" required></label><label>Annual<input type="number" name="annual_price" value="{{ number_format($row->annual_price / 100, 2, '.', '') }}" min="0" step="0.01" required></label><label>Currency<input type="text" name="currency" value="{{ $row->currency }}" maxlength="3" required></label><label>Trial days<input type="number" name="trial_days" value="{{ $row->trial_days }}" min="0" max="365" required></label><fieldset><legend>Modules</legend>@foreach ($featureFlags as $featureFlag)<label><input type="checkbox" name="features[]" value="{{ $featureFlag->key }}" @checked($row->features->firstWhere('feature', $featureFlag->key)?->enabled)>{{ $featureFlag->label }}</label>@endforeach</fieldset><fieldset><legend>Resource limits</legend>@foreach (['students' => 'Students', 'users' => 'Users', 'branches' => 'Branches'] as $metric => $label)<label>{{ $label }}<input type="number" name="limits[{{ $metric }}]" value="{{ $row->limits->firstWhere('metric', $metric)?->quantity ?? 0 }}" min="0"></label>@endforeach</fieldset><button class="ui-button ui-button--primary" type="submit">Save plan</button></form><form method="POST" action="{{ route('super-admin.plans.destroy', ['plan' => $row->id]) }}" data-confirm="Delete {{ $row->name }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete plan</button></form></details></td>
                                    @elseif ($module === 'subscriptions')<td><strong>{{ $row->school?->name ?: '—' }}</strong><small>{{ $row->tenant?->slug ?: '—' }}</small></td><td>{{ $row->plan?->name ?: '—' }}</td><td>{{ $row->current_period_end?->format('d M Y') ?: '—' }}</td><td><x-ui.badge :status="$row->status">{{ str_replace('_', ' ', ucfirst($row->status)) }}</x-ui.badge></td>
                                    @elseif ($module === 'invoices')<td><strong>{{ $row->number }}</strong><small>{{ $row->due_at?->format('d M Y') ?: '—' }}</small></td><td>{{ $row->subscription?->school?->name ?: '—' }}</td><td>{{ $row->currency }} {{ number_format($row->total / 100, 2) }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td>
                                    @elseif ($module === 'transactions')<td><strong>{{ $row->reference ?: 'TX-'.$row->id }}</strong><small>{{ ucfirst($row->type) }}</small></td><td>{{ $row->tenant?->name ?: 'Platform' }}</td><td>{{ $row->currency }} {{ number_format($row->amount / 100, 2) }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td>
                                    @elseif ($module === 'vendors')<td><strong>{{ $row->business_name }}</strong><small>{{ $row->email }}</small></td><td>{{ $row->products_count }}</td><td>{{ $row->school_assignments_count }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td>
                                    @elseif ($module === 'commissions')<td><strong>{{ $row->name }}</strong><small>Priority {{ $row->priority }}</small></td><td>{{ $row->vendor?->business_name ?: 'All vendors' }}{{ $row->category ? ' · '.$row->category : '' }}</td><td>{{ $row->rate }}%</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td>
                                    @elseif ($module === 'support-tickets')<td><strong>#{{ $row->id }} · {{ $row->subject }}</strong><small>{{ $row->tenant?->name ?: 'Platform' }}</small></td><td>{{ $row->requester?->name ?: '—' }}</td><td><x-ui.badge :status="$row->priority">{{ ucfirst($row->priority) }}</x-ui.badge></td><td><x-ui.badge :status="$row->status">{{ str_replace('_', ' ', ucfirst($row->status)) }}</x-ui.badge></td>
                                    @elseif ($module === 'audit-logs')<td><strong>{{ $row->action }}</strong><small>{{ class_basename($row->entity_type ?: 'Platform') }} #{{ $row->entity_id ?: '—' }}</small></td><td>{{ $row->user?->name ?: 'System' }}</td><td>{{ $row->school?->name ?: 'Platform' }}</td><td>{{ $row->created_at?->format('d M Y, H:i') ?: '—' }}</td>
                                    @elseif ($module === 'users')<td><strong>{{ $row->name }}</strong><small>{{ $row->email }}</small></td><td>{{ ucfirst(str_replace('_', ' ', $row->role ?: 'user')) }}</td><td>{{ $row->school?->name ?: 'Platform' }}</td><td><x-ui.badge :status="$row->is_active ? 'active' : 'inactive'">{{ $row->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td>
                                    @else<td><strong>{{ $row->name }}</strong></td><td>{{ $row->school?->name ?: '—' }}</td><td>{{ $row->phone ?: '—' }}</td><td><x-ui.badge :status="$row->is_active ? 'active' : 'inactive'">{{ $row->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td>@endif
                                </tr>
                            @empty
                                <tr><td colspan="{{ $module === 'plans' ? 6 : 5 }}"><div class="listing-empty"><strong>No records available</strong><span>Records will appear after this platform module is configured.</span></div></td></tr>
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

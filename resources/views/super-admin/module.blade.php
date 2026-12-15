@extends('layouts.edunexa')

@section('title', $page['title'])

@section('module-class', 'management-page super-admin-portal super-admin-module-page')

@section('topbar')
    @include('super-admin.partials.header')
@endsection

@push('vite')
    @vite('resources/js/super-admin.js')
@endpush

@section('content')
<div class="main-panel">
            <div class="management-content" id="main-content" tabindex="-1">
                <x-ui.breadcrumb :items="['Super Admin' => \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser(), $page['eyebrow'] => null, $page['title'] => null]" />
                <section class="management-heading"><div><p class="eyebrow">{{ $page['eyebrow'] }}</p><h1>{{ $page['title'] }}</h1><p>{{ $page['description'] }}</p>@if (! empty($schoolScopeName))<p><span class="ex-status ex-status--blue">School scope: {{ $schoolScopeName }}</span> <a class="ex-section__link" href="{{ route('super-admin.module', ['module' => $module]) }}">Clear scope</a></p>@endif</div>@if($page['action'])@if($module === 'tenants')<button class="ui-button ui-button--primary" type="button" data-modal-open="tenant-create-modal">{{ $page['action'] }}</button>@elseif($module === 'plans')<button class="ui-button ui-button--primary" type="button" data-modal-open="plan-create-modal">{{ $page['action'] }}</button>@elseif($module === 'branches')<button class="ui-button ui-button--primary" type="button" data-modal-open="branch-create" data-branch-create-open>{{ $page['action'] }}</button>@elseif($module === 'school-details')<button class="ui-button ui-button--primary" type="button" data-modal-open="school-edit-modal">{{ $page['action'] }}</button>@elseif($module === 'coupons')<button class="ui-button ui-button--primary" type="button" data-modal-open="coupon-create-modal">{{ $page['action'] }}</button>@elseif($module === 'categories')<button class="ui-button ui-button--primary" type="button" data-modal-open="category-create-modal">{{ $page['action'] }}</button>@elseif($module === 'commissions')<button class="ui-button ui-button--primary" type="button" data-modal-open="commission-create-modal">{{ $page['action'] }}</button>@elseif($module === 'users')<button class="ui-button ui-button--primary" type="button" data-modal-open="user-create-modal">{{ $page['action'] }}</button>@elseif($module === 'vendors')<a class="ui-button ui-button--primary" href="{{ route('register', ['module' => 'vendor'], false) }}">{{ $page['action'] }}</a>@elseif(str_starts_with($page['action'], 'Export'))<a class="ui-button ui-button--primary" href="#module-export">{{ $page['action'] }}</a>@endif @endif</section>
                @include('super-admin.partials.feedback')

                @if (in_array($module, ['roles', 'permissions', 'roles-permissions'], true))
                    @include('super-admin.partials.access-control')
                @elseif ($module === 'school-details')
                    <section class="module-card"><div class="detail-profile"><div class="school-avatar school-avatar--large">{{ strtoupper(substr($school->name ?: 'S', 0, 1)) }}</div><div><h2>{{ $school->name ?: 'School details' }}</h2><p>{{ $school->address ?: 'Address not configured' }} Â· {{ $school->email ?: 'Contact not configured' }}</p><x-ui.badge :status="$school->status ?: 'inactive'">{{ ucfirst($school->status ?: 'inactive') }}</x-ui.badge></div><div class="detail-profile__stats"><div><strong>{{ number_format((int) ($school->students_count ?? 0)) }}</strong><span>Students</span></div><div><strong>{{ number_format((int) ($school->users_count ?? 0)) }}</strong><span>Users</span></div><div><strong>{{ number_format((int) ($school->branches_count ?? 0)) }}</strong><span>Branches</span></div></div></div><form class="module-form" id="edit-school" data-modal-source="school-edit" hidden method="POST" action="{{ route('super-admin.schools.update', ['id' => $school->id]) }}">@csrf @method('PATCH')<h2>Edit school profile</h2><div class="module-form-grid"><x-ui.input label="School name" name="name" value="{{ $school->name }}" required/><x-ui.input label="Email" name="email" type="email" value="{{ $school->email }}"/><x-ui.input label="Phone" name="phone" type="tel" value="{{ $school->phone }}"/><x-ui.input label="Slug" name="slug" value="{{ $school->slug }}"/><x-ui.input label="Address" name="address" value="{{ $school->address }}"/></div><label class="module-form-field">Status<select name="status"><option value="active" @selected($school->status === 'active')>Active</option><option value="inactive" @selected($school->status === 'inactive')>Inactive</option><option value="suspended" @selected($school->status === 'suspended')>Suspended</option><option value="pending" @selected($school->status === 'pending')>Pending</option><option value="approved" @selected($school->status === 'approved')>Approved</option><option value="rejected" @selected($school->status === 'rejected')>Rejected</option></select></label><div class="module-form-actions"><a class="ui-button ui-button--outline" href="{{ route('website.schools', ['workspace' => 'platform']) }}">Back to schools</a><button class="ui-button ui-button--primary" type="submit">Save changes</button></div></form><div class="module-card__heading"><div><h2>Branches</h2><p>{{ $schoolBranches->count() }} branch records connected to this school.</p></div></div><div class="super-admin-table-wrap"><table class="data-table super-admin-table"><thead><tr><th>Name</th><th>Code</th><th>Phone</th><th>Status</th></tr></thead><tbody>@forelse($schoolBranches as $branch)<tr><td>{{ $branch->name }}</td><td>{{ $branch->code }}</td><td>{{ $branch->phone ?: 'â€”' }}</td><td><x-ui.badge :status="$branch->is_active ? 'active' : 'inactive'">{{ $branch->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td></tr>@empty<tr><td colspan="4"><div class="listing-empty"><strong>No branches configured</strong><span>Add a branch from the Branches menu.</span></div></td></tr>@endforelse</tbody></table></div></section>
                @elseif ($module === 'vendor-approvals')
                    <section class="module-card super-admin-listing" data-super-admin-list>
                        <div class="module-card__heading"><div><h2>School catalogue access requests</h2><p>Approve vendor access before products can be published for a school.</p></div><span class="listing-live-indicator"><span></span> Live data</span></div>
                        <div class="super-admin-listing__meta"><strong>{{ $vendorAssignments->count() }} pending requests</strong><span>Approval creates an active vendor-school workspace assignment.</span></div>
                        <div class="super-admin-table-wrap"><table class="data-table super-admin-table"><thead><tr><th>Vendor</th><th>School</th><th>Contact</th><th>Requested</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                            @forelse ($vendorAssignments as $assignment)
                                <tr><td><strong>{{ $assignment->vendor->business_name }}</strong></td><td>{{ $assignment->school->name }}</td><td>{{ $assignment->vendor->email }}</td><td>{{ $assignment->created_at?->format('d M Y') ?: 'â€”' }}</td><td><x-ui.badge status="pending">Pending</x-ui.badge></td><td><div class="operations-row-actions"><form method="POST" action="{{ route('super-admin.vendor-school-assignments.approve', ['assignment' => $assignment]) }}" data-confirm="Approve {{ $assignment->vendor->business_name }} for {{ $assignment->school->name }}?">@csrf<button class="operations-row-button" type="submit">Approve</button></form><form method="POST" action="{{ route('super-admin.vendor-school-assignments.reject', ['assignment' => $assignment]) }}" data-confirm="Reject {{ $assignment->vendor->business_name }} for {{ $assignment->school->name }}?">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Reject</button></form></div></td></tr>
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
                                @php($allDocumentsVerified = $schoolApproval->documents->isNotEmpty() && $schoolApproval->documents->every(fn ($document): bool => $document->status === 'verified'))
                                <tr><td><strong>{{ $schoolApproval->name }}</strong><small>{{ $schoolApproval->email ?: 'No school email' }}</small></td><td>{{ $schoolApproval->contacts->firstWhere('contact_type', 'owner')?->name ?: 'â€”' }}<small>{{ $schoolApproval->contacts->firstWhere('contact_type', 'owner')?->email ?: 'â€”' }}</small></td><td><div class="operations-row-actions operations-row-actions--stacked">@forelse ($schoolApproval->documents as $document)<span><strong>{{ $document->original_name ?: $document->document_type }}</strong><small>{{ ucfirst($document->status) }}</small>@if ($document->review_note)<small>{{ $document->review_note }}</small>@endif @if ($document->status !== 'verified')<form method="POST" action="{{ route('super-admin.schools.documents.review', ['id' => $schoolApproval->id, 'document' => $document->id]) }}" data-confirm="Verify {{ $document->original_name ?: $document->document_type }}?">@csrf<input type="hidden" name="verified" value="1"><button class="operations-row-button" type="submit">Verify</button></form><form method="POST" action="{{ route('super-admin.schools.documents.review', ['id' => $schoolApproval->id, 'document' => $document->id]) }}" data-confirm="Reject {{ $document->original_name ?: $document->document_type }}?">@csrf<input type="hidden" name="verified" value="0"><input class="tenant-suspension-reason" type="text" name="note" maxlength="2000" placeholder="Rejection note" required><button class="operations-row-button operations-row-button--danger" type="submit">Reject</button></form>@endif</span>@empty<span><strong>No documents uploaded</strong><small>Approval is unavailable until a document is submitted and verified.</small></span>@endforelse</div></td><td>{{ $schoolApproval->created_at?->format('d M Y') ?: 'â€”' }}</td><td><div class="operations-row-actions">@if ($allDocumentsVerified)<form method="POST" action="{{ route('super-admin.schools.approve', ['id' => $schoolApproval->id]) }}" data-confirm="Approve {{ $schoolApproval->name }}?">@csrf<button class="operations-row-button" type="submit">Approve</button></form>@else<button class="operations-row-button" type="button" disabled title="Verify every school document before approval">Approve</button><small>Verify every document before approval.</small>@endif<form method="POST" action="{{ route('super-admin.schools.reject', ['id' => $schoolApproval->id]) }}" data-confirm="Reject {{ $schoolApproval->name }}?">@csrf<input class="tenant-suspension-reason" type="text" name="notes" maxlength="2000" placeholder="Reason for rejection" required><button class="operations-row-button operations-row-button--danger" type="submit">Reject</button></form></div></td></tr>
                            @empty
                                <tr><td colspan="5"><div class="listing-empty"><strong>No school applications pending</strong><span>New registrations will appear here after submission.</span></div></td></tr>
                            @endforelse
                        </tbody></table></div>
                    </section>
                @elseif ($module === 'settings')
                    <section class="operations-stat-grid" aria-label="Platform health summary">
                        @foreach ($settingsMetrics as $metric)
                            <article class="operations-stat-card">
                                <div class="operations-stat-icon"><svg class="icon icon-sm"><use href="#icon-chart"/></svg></div>
                                <strong>{{ number_format($metric['value']) }}</strong>
                                <span>{{ $metric['label'] }}</span>
                                <small>{{ $metric['detail'] }}</small>
                            </article>
                        @endforeach
                    </section>
                    <section class="module-card">
                        <div class="module-card__heading">
                            <div><h2>Platform configuration</h2><p>Safe runtime settings visible to administrators. Secrets remain in deployment configuration and are never shown here.</p></div>
                            <x-ui.badge status="information">Read-only overview</x-ui.badge>
                        </div>
                        <div class="super-admin-table-wrap">
                            <table class="data-table super-admin-table">
                                <thead><tr><th>Setting</th><th>Current value</th><th>Purpose</th></tr></thead>
                                <tbody>
                                    @foreach ($settingsOverview as $setting)
                                        <tr><td><strong>{{ $setting['label'] }}</strong></td><td><code>{{ $setting['value'] }}</code></td><td>{{ $setting['detail'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <section class="module-card super-admin-listing">
                        <div class="module-card__heading">
                            <div><h2>Feature catalogue</h2><p>These platform modules can be assigned to subscription plans and tenant workspaces.</p></div>
                            <div class="heading-actions"><a class="ui-button ui-button--outline" href="{{ route('super-admin.module', ['module' => 'plans']) }}">Manage plans</a><a class="ui-button ui-button--outline" href="{{ route('super-admin.module', ['module' => 'tenants']) }}">Manage workspaces</a></div>
                        </div>
                        <div class="super-admin-table-wrap">
                            <table class="data-table super-admin-table">
                                <thead><tr><th>Module</th><th>Description</th><th>Workspace adoption</th><th>Status</th></tr></thead>
                                <tbody>
                                    @forelse ($featureFlags as $featureFlag)
                                        <tr>
                                            <td><strong>{{ $featureFlag->label }}</strong><small>{{ $featureFlag->key }}</small></td>
                                            <td>{{ $featureFlag->description ?: 'No description provided.' }}</td>
                                            <td>{{ number_format($featureFlag->enabled_tenants_count) }} active workspaces</td>
                                            <td><x-ui.badge :status="$featureFlag->is_active ? 'active' : 'inactive'">{{ $featureFlag->is_active ? 'Available' : 'Disabled' }}</x-ui.badge></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4"><div class="listing-empty"><strong>No feature flags configured</strong><span>Run the platform feature configuration before assigning modules to plans.</span></div></td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <section class="module-card">
                        <div class="module-card__heading"><div><h2>Website content</h2><p>Public homepage, marketing pages and platform-owner copy. List and card fields are JSON â€” keep the brackets and quotes valid.</p></div><x-ui.badge status="active">Live</x-ui.badge></div>
                        @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
                        @if ($errors->any())<x-ui.error-summary class="vendor-error-notice" />@endif
                        <form method="POST" action="{{ route('super-admin.site-content.update') }}" class="listing-create-form">
                            @csrf
                            @method('PATCH')
                            <div class="module-form-grid">
                                @foreach ($siteContentFields as $field)
                                    <label class="module-form-field">{{ $field['label'] }}<small>{{ $field['key'] }}@if ($field['is_json']) Â· JSON @endif</small><textarea name="values[{{ $field['key'] }}]" rows="{{ $field['is_json'] ? 5 : 2 }}" maxlength="20000">{{ old('values.'.$field['key'], $field['value']) }}</textarea></label>
                                @endforeach
                            </div>
                            <div class="module-form-actions"><button class="ui-button ui-button--primary" type="submit">Save website content</button></div>
                        </form>
                    </section>
                    <section class="module-card">
                        <div class="module-card__heading"><div><h2>Administration shortcuts</h2><p>Jump directly to the platform areas that change operational state.</p></div></div>
                        <div class="module-form-actions">
                            <a class="ui-button ui-button--outline" href="{{ route('super-admin.module', ['module' => 'users']) }}">Manage users</a>
                            <a class="ui-button ui-button--outline" href="{{ route('super-admin.module', ['module' => 'audit-logs']) }}">Review audit logs</a>
                            <a class="ui-button ui-button--outline" href="{{ route('super-admin.module', ['module' => 'support-tickets']) }}">Open support tickets</a>
                        </div>
                    </section>
                @elseif (in_array($module, ['branches', 'plans', 'subscriptions', 'invoices', 'transactions', 'vendors', 'commissions', 'support-tickets', 'audit-logs', 'users', 'coupons', 'categories', 'settlements', 'products', 'orders', 'returns', 'refunds', 'roles-permissions', 'notifications'], true))
                    <section class="module-card super-admin-listing" data-super-admin-list>
                        <div class="module-card__heading"><div><h2>{{ $page['title'] }} records</h2><p>Live platform records with tenant-safe context and administrative status.</p></div><span class="listing-live-indicator"><span></span> Live data</span></div>
                        @if ($module === 'subscriptions')
                            <form class="row g-2 align-items-end mb-3" method="GET" action="{{ route('super-admin.module', ['module' => 'subscriptions']) }}">
                                <div class="col-12 col-md">
                                    <label class="form-label" for="subscription-search">Search subscriptions</label>
                                    <input class="form-control" id="subscription-search" type="search" name="search" value="{{ $subscriptionFilters['search'] ?? '' }}" maxlength="100" placeholder="School, workspace or plan">
                                </div>
                                <div class="col-12 col-sm-6 col-md-auto">
                                    <label class="form-label" for="subscription-status">Status</label>
                                    <select class="form-select" id="subscription-status" name="status">
                                        <option value="">All statuses</option>
                                        @foreach (['trialing' => 'Trialing', 'active' => 'Active', 'grace_period' => 'Grace period', 'past_due' => 'Past due', 'canceled' => 'Canceled', 'pending_activation' => 'Pending activation'] as $value => $label)
                                            <option value="{{ $value }}" @selected(($subscriptionFilters['status'] ?? null) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-auto"><button class="btn btn-primary" type="submit">Apply filters</button></div>
                                <div class="col-auto"><button class="btn btn-outline-secondary" id="module-export" type="button" data-module-export>Export this page</button></div>
                            </form>
                            <p class="small text-body-secondary">{{ $moduleRows->total() }} matching subscriptions</p>
                        @else
                        <div class="super-admin-listing__toolbar"><label class="listing-search"><svg class="ui-icon"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($page['title']) }}" data-module-search aria-label="Search {{ $page['title'] }}"><kbd>/</kbd></label><select data-module-status aria-label="Filter by status"><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="pending">Pending</option><option value="paid">Paid</option><option value="open">Open</option><option value="closed">Closed</option><option value="suspended">Suspended</option></select><button id="module-export" class="ui-button ui-button--outline" type="button" data-module-export><svg class="ui-icon"><use href="#icon-download"/></svg>Export CSV</button></div>
                            <div class="super-admin-listing__meta"><strong data-module-count>{{ $moduleRows->count() }} records</strong><span>Search and status filters apply to the live records below.</span></div>
                        @endif
                        <div class="super-admin-table-wrap"><table class="data-table super-admin-table"><thead><tr>
                            @if ($module === 'plans')<th>Plan</th><th>Pricing</th><th>Features</th><th>Schools</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'subscriptions')<th>School</th><th>Plan</th><th>Renewal</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'invoices')<th>Invoice</th><th>School</th><th>Amount</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'transactions')<th>Reference</th><th>Tenant</th><th>Amount</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'vendors')<th>Vendor</th><th>Products</th><th>Assignments</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'commissions')<th>Rule</th><th>Scope</th><th>Rate</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'support-tickets')<th>Ticket</th><th>Requester</th><th>Priority</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'audit-logs')<th>Action</th><th>User</th><th>Entity</th><th>Timestamp</th><th>Actions</th>
                            @elseif ($module === 'users')<th>User</th><th>Role</th><th>School</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'coupons')<th>Code</th><th>Discount</th><th>Redemptions</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'categories')<th>Category</th><th>Vendor</th><th>Products</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'settlements')<th>Settlement</th><th>Vendor</th><th>Net amount</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'products')<th>Product</th><th>Vendor</th><th>Category</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'orders')<th>Order</th><th>School</th><th>Total</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'returns')<th>Return</th><th>Requester</th><th>Reason</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'refunds')<th>Refund</th><th>School</th><th>Amount</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'roles-permissions')<th>Role</th><th>Tenant</th><th>Permissions</th><th>Status</th><th>Actions</th>
                            @elseif ($module === 'notifications')<th>Recipient</th><th>Channel</th><th>Sent at</th><th>Status</th><th>Actions</th>
                            @else<th>Branch</th><th>School</th><th>Contact</th><th>Status</th><th>Actions</th>@endif
                        </tr></thead><tbody>
                            @forelse ($moduleRows as $row)
                                <tr data-module-row data-status="{{ $row->status ?? ($row->is_active ? 'active' : 'inactive') }}">
                                    @if ($module === 'plans')<td><strong>{{ $row->name }}</strong><small>{{ $row->code }}</small></td><td>{{ $row->currency }} {{ number_format($row->monthly_price / 100, 2) }} / month<br><small>{{ number_format($row->annual_price / 100, 2) }} / year</small></td><td>{{ $row->features->where('enabled', true)->pluck('feature')->join(', ') ?: 'No modules' }}</td><td>{{ $row->subscriptions_count }}</td><td><x-ui.badge :status="$row->is_active ? 'active' : 'inactive'">{{ $row->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td><td><details><summary class="operations-row-button">Edit</summary><form class="module-form" method="POST" action="{{ route('super-admin.plans.update', ['plan' => $row->id]) }}">@csrf @method('PATCH')<input type="hidden" name="code" value="{{ $row->code }}"><label>Name<input type="text" name="name" value="{{ $row->name }}" maxlength="120" required></label><label>Monthly<input type="number" name="monthly_price" value="{{ number_format($row->monthly_price / 100, 2, '.', '') }}" min="0" step="0.01" required></label><label>Annual<input type="number" name="annual_price" value="{{ number_format($row->annual_price / 100, 2, '.', '') }}" min="0" step="0.01" required></label><label>Currency<input type="text" name="currency" value="{{ $row->currency }}" maxlength="3" required></label><label>Trial days<input type="number" name="trial_days" value="{{ $row->trial_days }}" min="0" max="365" required></label><fieldset><legend>Modules</legend>@foreach ($featureFlags as $featureFlag)<label><input type="checkbox" name="features[]" value="{{ $featureFlag->key }}" @checked($row->features->firstWhere('feature', $featureFlag->key)?->enabled)>{{ $featureFlag->label }}</label>@endforeach</fieldset><fieldset><legend>Resource limits</legend>@foreach (['students' => 'Students', 'users' => 'Users', 'branches' => 'Branches'] as $metric => $label)<label>{{ $label }}<input type="number" name="limits[{{ $metric }}]" value="{{ $row->limits->firstWhere('metric', $metric)?->quantity ?? 0 }}" min="0"></label>@endforeach</fieldset><button class="ui-button ui-button--primary" type="submit">Save plan</button></form><form method="POST" action="{{ route('super-admin.plans.destroy', ['plan' => $row->id]) }}" data-confirm="Delete {{ $row->name }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete plan</button></form></details></td>
                                    @elseif ($module === 'branches')<td><strong>{{ $row->name }}</strong><small>{{ $row->code }}</small></td><td>{{ $row->school?->name ?: 'â€”' }}</td><td>{{ $row->phone ?: 'â€”' }}</td><td><x-ui.badge :status="$row->is_active ? 'active' : 'inactive'">{{ $row->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td><td><details><summary class="operations-row-button">Edit</summary><form class="module-form" method="POST" action="{{ route('super-admin.branches.update', ['id' => $row->id]) }}">@csrf @method('PATCH')<label>Name<input type="text" name="name" value="{{ $row->name }}" required></label><label>Code<input type="text" name="code" value="{{ $row->code }}" required></label><label>Phone<input type="text" name="phone" value="{{ $row->phone }}"></label><label>Address<textarea name="address">{{ $row->address }}</textarea></label><input type="hidden" name="is_active" value="{{ $row->is_active ? 1 : 0 }}"><button class="ui-button ui-button--primary" type="submit">Save branch</button></form><form method="POST" action="{{ route('super-admin.branches.destroy', ['id' => $row->id]) }}" data-confirm="Delete {{ $row->name }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete branch</button></form></details></td>
                                    @elseif ($module === 'subscriptions')
                                        <td><strong>{{ $row->school?->name ?: 'â€”' }}</strong><small>{{ $row->tenant?->slug ?: 'â€”' }}</small></td>
                                        <td>
                                            {{ $row->plan?->name ?: 'â€”' }}
                                            @if ($row->pendingPlan)
                                                <small>Pending: {{ $row->pendingPlan->name }} ({{ $row->pending_billing_interval }})</small>
                                            @endif
                                        </td>
                                        <td>{{ $row->current_period_end?->format('d M Y') ?: 'â€”' }}</td>
                                        <td><x-ui.badge :status="$row->status">{{ str_replace('_', ' ', ucfirst($row->status)) }}</x-ui.badge></td>
                                        <td>
                                            @if (! $row->cancel_at_period_end && in_array($row->status, ['trialing', 'active', 'grace_period'], true) && $activePlanOptions->isNotEmpty())
                                                <details>
                                                    <summary class="operations-row-button">Change plan</summary>
                                                    <form class="grid gap-2 py-2" method="POST" action="{{ route('super-admin.subscriptions.plan.update', ['id' => $row->id]) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <label class="ui-field">
                                                            <span class="ui-field__label">Plan</span>
                                                            <select class="ui-field__input" name="plan_id" required>
                                                                @foreach ($activePlanOptions as $planOption)
                                                                    <option value="{{ $planOption->id }}" @selected($planOption->id === ($row->pending_plan_id ?? $row->subscription_plan_id))>{{ $planOption->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </label>
                                                        <label class="ui-field">
                                                            <span class="ui-field__label">Billing interval</span>
                                                            <select class="ui-field__input" name="billing_interval" required>
                                                                @foreach (['monthly' => 'Monthly', 'annual' => 'Annual'] as $interval => $label)
                                                                    <option value="{{ $interval }}" @selected($interval === ($row->pending_billing_interval ?? $row->billing_interval))>{{ $label }}</option>
                                                                @endforeach
                                                            </select>
                                                        </label>
                                                        <button class="operations-row-button" type="submit">Schedule plan change</button>
                                                    </form>
                                                </details>
                                            @endif
                                            @if (! $row->cancel_at_period_end && in_array($row->status, ['trialing', 'active', 'grace_period', 'past_due'], true))
                                                <form method="POST" action="{{ route('super-admin.subscriptions.cancel', ['id' => $row->id]) }}" data-confirm="Schedule cancellation for {{ $row->school?->name ?: 'this school' }}?">
                                                    @csrf
                                                    <button class="operations-row-button operations-row-button--danger" type="submit">Schedule cancel</button>
                                                </form>
                                            @else
                                                <span class="muted-text">{{ $row->cancel_at_period_end ? 'Cancellation scheduled' : 'No action' }}</span>
                                            @endif
                                        </td>
                                    @elseif ($module === 'invoices')<td><strong>{{ $row->number }}</strong><small>{{ $row->due_at?->format('d M Y') ?: 'â€”' }}</small></td><td>{{ $row->subscription?->school?->name ?: 'â€”' }}</td><td>{{ $row->currency }} {{ number_format($row->total / 100, 2) }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><span class="muted-text">Read only</span></td>
                                    @elseif ($module === 'transactions')<td><strong>{{ $row->reference ?: 'TX-'.$row->id }}</strong><small>{{ ucfirst($row->type) }}</small></td><td>{{ $row->tenant?->name ?: 'Platform' }}</td><td>{{ $row->currency }} {{ number_format($row->amount / 100, 2) }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><span class="muted-text">Read only</span></td>
                                    @elseif ($module === 'vendors')<td><strong>{{ $row->business_name }}</strong><small>{{ $row->email }}</small></td><td>{{ $row->products_count }}</td><td>{{ $row->school_assignments_count }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><span class="muted-text">Profile managed in vendor portal</span></td>
                                    @elseif ($module === 'commissions')<td><strong>{{ $row->name }}</strong><small>Priority {{ $row->priority }}</small></td><td>{{ $row->vendor?->business_name ?: 'All vendors' }}{{ $row->category ? ' Â· '.$row->category : '' }}</td><td>{{ $row->rate }}%</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><details><summary class="operations-row-button">Edit</summary><form class="module-form" method="POST" action="{{ route('super-admin.commissions.update', ['id' => $row->id]) }}">@csrf @method('PATCH')<label>Name<input type="text" name="name" value="{{ $row->name }}" required></label><label>Vendor<select name="vendor_id"><option value="">All vendors</option>@foreach($vendorOptions as $vendorOption)<option value="{{ $vendorOption->id }}" @selected($row->vendor_id === $vendorOption->id)>{{ $vendorOption->business_name }}</option>@endforeach</select></label><label>Category<input type="text" name="category" value="{{ $row->category }}"></label><label>Rate<input type="number" name="rate" value="{{ $row->rate }}" min="0" max="100" step="0.01" required></label><label>Priority<input type="number" name="priority" value="{{ $row->priority }}" min="0" required></label><label>Status<select name="status"><option value="active" @selected($row->status === 'active')>Active</option><option value="inactive" @selected($row->status === 'inactive')>Inactive</option></select></label><button class="ui-button ui-button--primary" type="submit">Save rule</button></form><form method="POST" action="{{ route('super-admin.commissions.destroy', ['id' => $row->id]) }}" data-confirm="Delete {{ $row->name }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete rule</button></form></details></td>
                                    @elseif ($module === 'support-tickets')<td><strong>#{{ $row->id }} Â· {{ $row->subject }}</strong><small>{{ $row->tenant?->name ?: 'Platform' }}</small></td><td>{{ $row->requester?->name ?: 'â€”' }}</td><td><x-ui.badge :status="$row->priority">{{ ucfirst($row->priority) }}</x-ui.badge></td><td><x-ui.badge :status="$row->status">{{ str_replace('_', ' ', ucfirst($row->status)) }}</x-ui.badge></td><td><span class="muted-text">Open support workspace</span></td>
                                    @elseif ($module === 'audit-logs')<td><strong>{{ $row->action }}</strong><small>{{ class_basename($row->entity_type ?: 'Platform') }} #{{ $row->entity_id ?: 'â€”' }}</small></td><td>{{ $row->user?->name ?: 'System' }}</td><td>{{ $row->school?->name ?: 'Platform' }}</td><td>{{ $row->created_at?->format('d M Y, H:i') ?: 'â€”' }}</td><td><span class="muted-text">Immutable</span></td>
                                    @elseif ($module === 'users')<td><strong>{{ $row->name }}</strong><small>{{ $row->email }}</small></td><td>{{ ucfirst(str_replace('_', ' ', $row->role ?: 'user')) }}</td><td>{{ $row->school?->name ?: 'Platform' }}</td><td><x-ui.badge :status="$row->is_active ? 'active' : 'inactive'">{{ $row->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td><td><form method="POST" action="{{ route('super-admin.users.status', ['id' => $row->id]) }}" data-confirm="{{ $row->is_active ? 'Deactivate' : 'Activate' }} {{ $row->name }}?">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $row->is_active ? 0 : 1 }}"><button class="operations-row-button {{ $row->is_active ? 'operations-row-button--danger' : '' }}" type="submit">{{ $row->is_active ? 'Deactivate' : 'Activate' }}</button></form></td>
                                    @elseif ($module === 'coupons')<td><strong>{{ $row->code }}</strong><small>{{ $row->discount_type }}</small></td><td>{{ $row->discount_type === 'percent' ? $row->discount_amount.'%' : number_format($row->discount_amount / 100, 2) }}</td><td>{{ $row->redemptions }}{{ $row->max_redemptions ? ' / '.$row->max_redemptions : '' }}</td><td><x-ui.badge :status="$row->is_active ? 'active' : 'inactive'">{{ $row->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td><td><details><summary class="operations-row-button">Edit</summary><form class="module-form" method="POST" action="{{ route('super-admin.coupons.update', ['id' => $row->id]) }}">@csrf @method('PATCH')<label>Code<input type="text" name="code" value="{{ $row->code }}" required></label><label>Type<select name="discount_type"><option value="percent" @selected($row->discount_type === 'percent')>Percent</option><option value="fixed" @selected($row->discount_type === 'fixed')>Fixed</option></select></label><label>Amount<input type="number" name="discount_amount" value="{{ $row->discount_amount }}" min="1" required></label><label>Max redemptions<input type="number" name="max_redemptions" value="{{ $row->max_redemptions }}" min="1"></label><input type="hidden" name="is_active" value="{{ $row->is_active ? 1 : 0 }}"><button class="ui-button ui-button--primary" type="submit">Save coupon</button></form><form method="POST" action="{{ route('super-admin.coupons.destroy', ['id' => $row->id]) }}" data-confirm="Delete {{ $row->code }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete coupon</button></form></details></td>
                                    @elseif ($module === 'categories')<td><strong>{{ $row->name }}</strong><small>{{ $row->slug }}</small></td><td>{{ $row->vendor?->business_name ?: 'All vendors' }}</td><td>{{ $row->products_count }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><details><summary class="operations-row-button">Edit</summary><form class="module-form" method="POST" action="{{ route('super-admin.categories.update', ['id' => $row->id]) }}">@csrf @method('PATCH')<label>Name<input type="text" name="name" value="{{ $row->name }}" required></label><label>Slug<input type="text" name="slug" value="{{ $row->slug }}"></label><label>Vendor<select name="vendor_id"><option value="">All vendors</option>@foreach($vendorOptions as $vendorOption)<option value="{{ $vendorOption->id }}" @selected($row->vendor_id === $vendorOption->id)>{{ $vendorOption->business_name }}</option>@endforeach</select></label><label>Status<select name="status"><option value="active" @selected($row->status === 'active')>Active</option><option value="inactive" @selected($row->status === 'inactive')>Inactive</option></select></label><textarea name="description">{{ $row->description }}</textarea><button class="ui-button ui-button--primary" type="submit">Save category</button></form><form method="POST" action="{{ route('super-admin.categories.destroy', ['id' => $row->id]) }}" data-confirm="Delete {{ $row->name }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete category</button></form></details></td>
                                    @elseif ($module === 'settlements')<td><strong>{{ $row->settlement_number }}</strong><small>{{ $row->period_ends_on?->format('d M Y') }}</small></td><td>{{ $row->vendor?->business_name ?: 'â€”' }}</td><td>{{ number_format($row->net_minor / 100, 2) }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><span class="muted-text">Settlement-managed</span></td>
                                    @elseif ($module === 'products')<td><strong>{{ $row->name }}</strong><small>{{ $row->sku }}</small></td><td>{{ $row->vendor?->business_name ?: 'â€”' }}</td><td>{{ $row->categoryRecord?->name ?: ($row->category ?: 'â€”') }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><span class="muted-text">Vendor-managed</span></td>
                                    @elseif ($module === 'orders')<td><strong>{{ $row->order_number }}</strong></td><td>{{ $row->school?->name ?: 'â€”' }}</td><td>{{ number_format((float) $row->total, 2) }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><span class="muted-text">Order-managed</span></td>
                                    @elseif ($module === 'returns')<td><strong>#{{ $row->id }}</strong><small>{{ $row->reason }}</small></td><td>{{ $row->requester?->name ?: 'â€”' }}</td><td>{{ $row->reason }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><span class="muted-text">Return-managed</span></td>
                                    @elseif ($module === 'refunds')<td><strong>#{{ $row->id }}</strong><small>{{ $row->reason }}</small></td><td>{{ $row->school?->name ?: 'â€”' }}</td><td>{{ $row->currency }} {{ number_format($row->amount_minor / 100, 2) }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><span class="muted-text">Refund-managed</span></td>
                                    @elseif ($module === 'roles-permissions')<td><strong>{{ $row->name }}</strong><small>{{ $row->slug }}</small></td><td>{{ $row->tenant?->name ?: 'Platform' }}</td><td>{{ $row->permissions_count }}</td><td><x-ui.badge status="active">{{ $row->is_system ? 'System' : 'Custom' }}</x-ui.badge></td><td><span class="muted-text">RBAC-managed</span></td>
                                    @elseif ($module === 'notifications')<td><strong>{{ $row->recipient ?: 'Unknown recipient' }}</strong><small>Attendance notification #{{ $row->id }}</small></td><td>{{ ucfirst($row->channel) }}</td><td>{{ $row->sent_at?->format('d M Y, H:i') ?: 'â€”' }}</td><td><x-ui.badge :status="$row->status">{{ ucfirst($row->status) }}</x-ui.badge></td><td><span class="muted-text">Delivery log</span></td>
                                    @else<td><strong>{{ $row->name }}</strong></td><td>{{ $row->school?->name ?: 'â€”' }}</td><td>{{ $row->phone ?: 'â€”' }}</td><td><x-ui.badge :status="$row->is_active ? 'active' : 'inactive'">{{ $row->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td><td><span class="muted-text">Read only</span></td>@endif
                                </tr>
                            @empty
                                <tr><td colspan="{{ $module === 'plans' ? 6 : 5 }}"><x-ui.empty-state title="No records available" :description="$module === 'subscriptions' ? 'Try another search or change the status filter.' : 'Records will appear after this platform module is configured.'" /></td></tr>
                            @endforelse
                        </tbody></table></div>
                        @if ($module === 'subscriptions')
                            <div class="mt-3">{{ $moduleRows->links('pagination::bootstrap-5') }}</div>
                        @endif
                    </section>
                @elseif ($module === 'tenants')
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
                        <div class="tenant-directory-pagination">{{ $tenantRows->links('pagination::bootstrap-5') }}</div>
                    </section>
                @else
                    <section class="module-card super-admin-listing" data-super-admin-list>
                        <div class="module-card__heading"><div><h2>{{ $page['title'] }} records</h2><p>This module has no persistent record source configured yet. No sample records are shown.</p></div><span class="listing-live-indicator"><span></span> Awaiting data source</span></div>
                        <div class="listing-empty"><strong>No records available</strong><span>Connect this module to a platform data source before enabling create, import, filters, or bulk actions.</span></div>
                    </section>
                @endif
            </div>
</div>

        @if ($module === 'school-details')
            <div class="ui-modal" id="school-edit-modal" data-super-admin-modal aria-hidden="true">
                <div class="ui-modal__backdrop" data-modal-close></div>
                <div class="ui-modal__dialog ui-modal__dialog--wide" role="dialog" aria-modal="true" aria-labelledby="school-edit-title">
                    <div class="ui-modal__header"><div><p class="eyebrow">School management</p><h2 id="school-edit-title">Edit school profile</h2></div><button class="ui-button ui-button--icon" type="button" data-modal-close aria-label="Close form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                    <p class="modal-copy">Update the school profile and operational status without leaving the workspace.</p>
                    <div data-modal-target="school-edit"></div>
                </div>
            </div>
        @elseif ($module === 'tenants')
            <div class="ui-modal" id="tenant-create-modal" data-super-admin-modal aria-hidden="true">
                <div class="ui-modal__backdrop" data-modal-close></div>
                <div class="ui-modal__dialog ui-modal__dialog--wide" role="dialog" aria-modal="true" aria-labelledby="tenant-create-title">
                    <div class="ui-modal__header"><div><p class="eyebrow">Platform management</p><h2 id="tenant-create-title">Create workspace</h2></div><button class="ui-button ui-button--icon" type="button" data-modal-close aria-label="Close form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                    <p class="modal-copy">Provision a tenant, default school, subscription, features and platform membership together.</p>
                    <form class="listing-create-form" method="POST" action="{{ route('super-admin.tenants.store') }}">
                        @csrf
                        <div class="module-form-grid"><x-ui.input label="Workspace name" name="name" value="{{ old('name') }}" required/><x-ui.input label="Workspace slug" name="slug" value="{{ old('slug') }}" help="Leave blank to generate one from the name."/><x-ui.input label="Student limit" name="limits[students]" type="number" min="0" value="{{ old('limits.students', 500) }}" required/><x-ui.input label="User limit" name="limits[users]" type="number" min="0" value="{{ old('limits.users', 25) }}" required/><x-ui.input label="Branch limit" name="limits[branches]" type="number" min="0" value="{{ old('limits.branches', 1) }}" required/></div>
                        <div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Provision tenant</button></div>
                    </form>
                </div>
            </div>
        @elseif ($module === 'plans')
            <div class="ui-modal" id="plan-create-modal" data-super-admin-modal aria-hidden="true">
                <div class="ui-modal__backdrop" data-modal-close></div>
                <div class="ui-modal__dialog ui-modal__dialog--wide" role="dialog" aria-modal="true" aria-labelledby="plan-create-title">
                    <div class="ui-modal__header"><div><p class="eyebrow">Subscription management</p><h2 id="plan-create-title">Create subscription plan</h2></div><button class="ui-button ui-button--icon" type="button" data-modal-close aria-label="Close form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                    <p class="modal-copy">Set pricing in major currency units, map ERP modules, and define resource limits.</p>
                    <form class="listing-create-form" method="POST" action="{{ route('super-admin.plans.store') }}">
                        @csrf
                        <div class="module-form-grid"><label class="module-form-field">Plan code<input type="text" name="code" maxlength="60" pattern="[A-Za-z0-9_-]+" value="{{ old('code') }}" required><small>Stable identifier used by billing integrations.</small></label><label class="module-form-field">Plan name<input type="text" name="name" maxlength="120" value="{{ old('name') }}" required></label><label class="module-form-field">Monthly price<input type="number" name="monthly_price" min="0" step="0.01" value="{{ old('monthly_price', 0) }}" required></label><label class="module-form-field">Annual price<input type="number" name="annual_price" min="0" step="0.01" value="{{ old('annual_price', 0) }}" required></label><label class="module-form-field">Currency<input type="text" name="currency" maxlength="3" value="{{ old('currency', 'USD') }}" required></label><label class="module-form-field">Trial days<input type="number" name="trial_days" min="0" max="365" value="{{ old('trial_days', 0) }}" required></label></div>
                        <label class="module-form-field">Description<textarea name="description" maxlength="2000" rows="2">{{ old('description') }}</textarea></label>
                        <fieldset class="module-form-field"><legend>Available ERP modules</legend><div class="module-form-grid">@foreach ($featureFlags as $featureFlag)<label><input type="checkbox" name="features[]" value="{{ $featureFlag->key }}" @checked(in_array($featureFlag->key, old('features', []), true))>{{ $featureFlag->label }}</label>@endforeach</div></fieldset>
                        <fieldset class="module-form-field"><legend>Resource limits</legend><div class="module-form-grid">@foreach (['students' => 'Students', 'users' => 'Users', 'branches' => 'Branches'] as $metric => $label)<label>{{ $label }}<input type="number" name="limits[{{ $metric }}]" min="0" value="{{ old('limits.'.$metric, 0) }}"></label>@endforeach</div></fieldset>
                        <div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Create plan</button></div>
                    </form>
                </div>
            </div>
        @elseif ($module === 'coupons')
            <div class="ui-modal" id="coupon-create-modal" data-super-admin-modal aria-hidden="true">
                <div class="ui-modal__backdrop" data-modal-close></div>
                <div class="ui-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="coupon-create-title">
                    <div class="ui-modal__header"><div><p class="eyebrow">Subscription management</p><h2 id="coupon-create-title">Create coupon</h2></div><button class="ui-button ui-button--icon" type="button" data-modal-close aria-label="Close form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                    <p class="modal-copy">Discount amounts are stored in minor currency units for fixed discounts.</p>
                    <form class="listing-create-form" method="POST" action="{{ route('super-admin.coupons.store') }}">
                        @csrf
                        <div class="module-form-grid"><x-ui.input label="Code" name="code" value="{{ old('code') }}" required/><label class="module-form-field">Discount type<select name="discount_type" required><option value="percent" @selected(old('discount_type', 'percent') === 'percent')>Percent</option><option value="fixed" @selected(old('discount_type') === 'fixed')>Fixed amount</option></select></label><x-ui.input label="Discount amount" name="discount_amount" type="number" min="1" value="{{ old('discount_amount') }}" required/><x-ui.input label="Max redemptions" name="max_redemptions" type="number" min="1" value="{{ old('max_redemptions') }}"/><x-ui.input label="Starts at" name="starts_at" type="datetime-local" value="{{ old('starts_at') }}"/><x-ui.input label="Expires at" name="expires_at" type="datetime-local" value="{{ old('expires_at') }}"/></div>
                        <div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Create coupon</button></div>
                    </form>
                </div>
            </div>
        @elseif ($module === 'categories')
            <div class="ui-modal" id="category-create-modal" data-super-admin-modal aria-hidden="true">
                <div class="ui-modal__backdrop" data-modal-close></div>
                <div class="ui-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="category-create-title">
                    <div class="ui-modal__header"><div><p class="eyebrow">Vendor management</p><h2 id="category-create-title">Create category</h2></div><button class="ui-button ui-button--icon" type="button" data-modal-close aria-label="Close form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                    <p class="modal-copy">Categories can be global or assigned to one vendor.</p>
                    <form class="listing-create-form" method="POST" action="{{ route('super-admin.categories.store') }}">
                        @csrf
                        <div class="module-form-grid"><label class="module-form-field">Vendor<select name="vendor_id"><option value="">All vendors</option>@foreach($vendorOptions as $vendorOption)<option value="{{ $vendorOption->id }}" @selected((string) old('vendor_id') === (string) $vendorOption->id)>{{ $vendorOption->business_name }}</option>@endforeach</select></label><x-ui.input label="Category name" name="name" value="{{ old('name') }}" required/><x-ui.input label="Slug" name="slug" value="{{ old('slug') }}"/><label class="module-form-field">Status<select name="status" required><option value="active" @selected(old('status', 'active') === 'active')>Active</option><option value="inactive" @selected(old('status') === 'inactive')>Inactive</option></select></label></div><label class="module-form-field">Description<textarea name="description" rows="2">{{ old('description') }}</textarea></label>
                        <div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Create category</button></div>
                    </form>
                </div>
            </div>
        @elseif ($module === 'commissions')
            <div class="ui-modal" id="commission-create-modal" data-super-admin-modal aria-hidden="true">
                <div class="ui-modal__backdrop" data-modal-close></div>
                <div class="ui-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="commission-create-title">
                    <div class="ui-modal__header"><div><p class="eyebrow">Vendor management</p><h2 id="commission-create-title">Create commission rule</h2></div><button class="ui-button ui-button--icon" type="button" data-modal-close aria-label="Close form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                    <p class="modal-copy">Set the rate and priority applied to marketplace sales.</p>
                    <form class="listing-create-form" method="POST" action="{{ route('super-admin.commissions.store') }}">
                        @csrf
                        <div class="module-form-grid"><x-ui.input label="Rule name" name="name" value="{{ old('name') }}" required/><label class="module-form-field">Vendor<select name="vendor_id"><option value="">All vendors</option>@foreach($vendorOptions as $vendorOption)<option value="{{ $vendorOption->id }}" @selected((string) old('vendor_id') === (string) $vendorOption->id)>{{ $vendorOption->business_name }}</option>@endforeach</select></label><x-ui.input label="Category" name="category" value="{{ old('category') }}"/><x-ui.input label="Rate (%)" name="rate" type="number" min="0" max="100" step="0.01" value="{{ old('rate') }}" required/><x-ui.input label="Priority" name="priority" type="number" min="0" value="{{ old('priority', 100) }}" required/><label class="module-form-field">Status<select name="status" required><option value="active" @selected(old('status', 'active') === 'active')>Active</option><option value="inactive" @selected(old('status') === 'inactive')>Inactive</option></select></label></div>
                        <div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Create rule</button></div>
                    </form>
                </div>
            </div>
        @elseif ($module === 'users')
            <div class="ui-modal" id="user-create-modal" data-super-admin-modal aria-hidden="true">
                <div class="ui-modal__backdrop" data-modal-close></div>
                <div class="ui-modal__dialog ui-modal__dialog--wide" role="dialog" aria-modal="true" aria-labelledby="user-create-title">
                    <div class="ui-modal__header"><div><p class="eyebrow">Administration</p><h2 id="user-create-title">Create workspace user</h2></div><button class="ui-button ui-button--icon" type="button" data-modal-close aria-label="Close form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                    <p class="modal-copy">Select the school workspace first. School users are connected to that school and tenant when the account is created.</p>
                    <form class="listing-create-form" method="POST" action="{{ route('super-admin.users.store') }}">
                        @csrf
                        <div class="module-form-grid">
                            <x-ui.input label="Full name" name="name" value="{{ old('name') }}" required/>
                            <x-ui.input label="Email" name="email" type="email" value="{{ old('email') }}" required/>
                            <label class="module-form-field">Role<select name="role" required data-user-role><option value="">Select role</option>@foreach(\App\Support\WorkspaceRegistry::invitationWorkspaces() as $roleDefinition)<option value="{{ $roleDefinition['role'] }}" @selected(old('role') === $roleDefinition['role'])>{{ $roleDefinition['label'] ?? ucfirst(str_replace('_', ' ', $roleDefinition['role'])) }}</option>@endforeach</select></label>
                            <label class="module-form-field">School workspace<select name="school_id" required data-user-school><option value="">Select school</option>@foreach($schoolOptions as $schoolOption)<option value="{{ $schoolOption->id }}" @selected((string) old('school_id') === (string) $schoolOption->id)>{{ $schoolOption->name }} ({{ $schoolOption->slug }})</option>@endforeach</select><small data-user-school-help>Required for school roles. Super Admin accounts remain platform-scoped.</small></label>
                            <x-ui.input label="Password" name="password" type="password" required/>
                            <x-ui.input label="Confirm password" name="password_confirmation" type="password" required/>
                        </div>
                        <div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-modal-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Create user</button></div>
                    </form>
                </div>
            </div>
        @endif
        @if ($module === 'branches')
            <div class="ui-modal" id="branch-create" data-super-admin-modal data-branch-create-modal aria-hidden="true">
                <div class="ui-modal__backdrop" data-modal-close data-branch-create-close></div>
                <div class="ui-modal__dialog ui-modal__dialog--wide" role="dialog" aria-modal="true" aria-labelledby="branch-create-title">
                    <div class="ui-modal__header"><div><p class="eyebrow">School management</p><h2 id="branch-create-title">Create branch</h2></div><button class="ui-button ui-button--icon" type="button" data-modal-close data-branch-create-close aria-label="Close form"><svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg></button></div>
                    <p class="modal-copy">Add a branch to an existing school directory record.</p>
                    <form class="listing-create-form" method="POST" action="{{ route('super-admin.branches.store') }}">
                        @csrf
                        <div class="module-form-grid">
                            <label class="module-form-field">School<select name="school_id" required><option value="">Select school</option>@foreach($schoolOptions as $schoolOption)<option value="{{ $schoolOption->id }}" @selected((string) old('school_id') === (string) $schoolOption->id)>{{ $schoolOption->name }}</option>@endforeach</select></label>
                            <x-ui.input label="Branch name" name="name" value="{{ old('name') }}" required/>
                            <x-ui.input label="Branch code" name="code" value="{{ old('code') }}" required/>
                            <x-ui.input label="Phone" name="phone" type="tel" value="{{ old('phone') }}"/>
                            <x-ui.input label="Address" name="address" value="{{ old('address') }}"/>
                        </div>
                        <div class="ui-modal__actions"><button class="ui-button ui-button--outline" type="button" data-modal-close data-branch-create-close>Cancel</button><button class="ui-button ui-button--primary" type="submit">Create branch</button></div>
                    </form>
                </div>
            </div>
        @endif
@endsection

@push('scripts')
        @include('super-admin.partials.scripts')
        <script>
            (() => {
                document.querySelectorAll('[data-modal-source]').forEach((source) => {
                    const target = document.querySelector(`[data-modal-target="${source.dataset.modalSource}"]`);
                    if (target) {
                        source.hidden = false;
                        target.append(source);
                    }
                });

                const openButtons = [...document.querySelectorAll('[data-modal-open]')];
                const modals = [...document.querySelectorAll('[data-super-admin-modal]')];
                let activeTrigger = null;

                if (!openButtons.length || !modals.length) {
                    return;
                }

                const closeModal = (modal) => {
                    modal?.classList.remove('is-open');
                    modal?.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('modal-open');
                    activeTrigger?.focus();
                    activeTrigger = null;
                };

                const openModal = (modal, trigger) => {
                    if (!modal) {
                        return;
                    }

                    activeTrigger = trigger;
                    modal.classList.add('is-open');
                    modal.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('modal-open');
                    modal.querySelector('select, input, textarea, button')?.focus();
                };


                document.querySelectorAll('details').forEach((details, index) => {
                    const summary = [...details.children].find((child) => child.tagName === 'SUMMARY');
                    const forms = [...details.children].filter((child) => child.tagName === 'FORM');

                    if (!summary || !forms.length) {
                        return;
                    }

                    const recordName = details.closest('tr')?.querySelector('strong')?.textContent.trim() || '';
                    const summaryText = summary.textContent.trim();
                    const modalTitle = summaryText === 'Settings' ? `Workspace settings${recordName ? ` â€” ${recordName}` : ''}` : `${summaryText}${recordName ? ` ${recordName}` : ''}`;
                    const titleId = `super-admin-edit-title-${index}`;
                    const modal = document.createElement('div');
                    const backdrop = document.createElement('div');
                    const dialog = document.createElement('div');
                    const header = document.createElement('div');
                    const heading = document.createElement('div');
                    const eyebrow = document.createElement('p');
                    const title = document.createElement('h2');
                    const closeButton = document.createElement('button');
                    const formContent = document.createElement('div');

                    modal.className = 'ui-modal';
                    modal.dataset.superAdminModal = '';
                    modal.setAttribute('aria-hidden', 'true');
                    backdrop.className = 'ui-modal__backdrop';
                    backdrop.dataset.modalClose = '';
                    dialog.className = 'ui-modal__dialog ui-modal__dialog--wide';
                    dialog.setAttribute('role', 'dialog');
                    dialog.setAttribute('aria-modal', 'true');
                    dialog.setAttribute('aria-labelledby', titleId);
                    header.className = 'ui-modal__header';
                    heading.append(eyebrow, title);
                    eyebrow.className = 'eyebrow';
                    eyebrow.textContent = 'Quick edit';
                    title.id = titleId;
                    title.textContent = modalTitle;
                    closeButton.className = 'ui-button ui-button--icon';
                    closeButton.type = 'button';
                    closeButton.setAttribute('aria-label', 'Close form');
                    closeButton.dataset.modalClose = '';
                    closeButton.innerHTML = '<svg class="ui-icon" aria-hidden="true"><use href="#icon-close"/></svg>';
                    header.append(heading, closeButton);
                    formContent.className = 'listing-create-form';
                    forms.forEach((form) => formContent.append(form));
                    dialog.append(header, formContent);
                    modal.append(backdrop, dialog);
                    document.body.append(modal);
                    details.open = false;
                    summary.addEventListener('click', (event) => {
                        event.preventDefault();
                        openModal(modal, summary);
                    });
                    modals.push(modal);
                });

                openButtons.forEach((button) => button.addEventListener('click', () => openModal(document.getElementById(button.dataset.modalOpen), button)));
                modals.forEach((modal) => modal.querySelectorAll('[data-modal-close]').forEach((button) => button.addEventListener('click', () => closeModal(modal))));
                const userRole = document.querySelector('[data-user-role]');
                const userSchool = document.querySelector('[data-user-school]');
                const userSchoolHelp = document.querySelector('[data-user-school-help]');
                const syncUserSchool = () => {
                    if (!userRole || !userSchool) {
                        return;
                    }

                    const isPlatformUser = userRole.value === 'super_admin';
                    userSchool.disabled = isPlatformUser;
                    userSchool.required = !isPlatformUser;
                    if (isPlatformUser) {
                        userSchool.value = '';
                    }
                    if (userSchoolHelp) {
                        userSchoolHelp.textContent = isPlatformUser ? 'This account is connected to the platform, not a school.' : 'Required for school roles.';
                    }
                };
                userRole?.addEventListener('change', syncUserSchool);
                syncUserSchool();
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        closeModal(document.querySelector('.ui-modal.is-open'));
                    }
                });
            })();
        </script>
@endpush

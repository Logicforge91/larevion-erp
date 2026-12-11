@php
    $activeSidebarKey = $activeSidebarKey ?? (request()->routeIs('super-admin.schools') ? 'schools' : (request()->route('module') ?: 'dashboard'));
    $sidebarUser = auth()->user();
    $sidebarName = $sidebarUser?->name ?: 'Signed out';
    $sidebarInitials = collect(explode(' ', $sidebarName))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    $sidebarGroups = [
        [
            'label' => 'Overview',
            'items' => [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'grid', 'href' => route('dashboard')],
            ],
        ],
        [
            'label' => 'School management',
            'items' => [
                ['key' => 'schools', 'label' => 'All schools', 'icon' => 'school', 'href' => route('super-admin.schools')],
                ['key' => 'create-school', 'label' => 'Add school', 'icon' => 'plus', 'href' => route('super-admin.module', ['module' => 'create-school'])],
                ['key' => 'branches', 'label' => 'Branches', 'icon' => 'branch', 'href' => route('super-admin.module', ['module' => 'branches'])],
                ['key' => 'tenants', 'label' => 'Tenant workspaces', 'icon' => 'settings', 'href' => route('super-admin.module', ['module' => 'tenants'])],
                ['key' => 'school-approvals', 'label' => 'School approvals', 'icon' => 'check', 'href' => route('super-admin.module', ['module' => 'school-approvals'])],
            ],
        ],
        [
            'label' => 'Subscriptions',
            'items' => [
                ['key' => 'plans', 'label' => 'Plans', 'icon' => 'report', 'href' => route('super-admin.module', ['module' => 'plans'])],
                ['key' => 'subscriptions', 'label' => 'Subscriptions', 'icon' => 'calendar', 'href' => route('super-admin.module', ['module' => 'subscriptions'])],
                ['key' => 'invoices', 'label' => 'Invoices', 'icon' => 'calculator', 'href' => route('super-admin.module', ['module' => 'invoices'])],
                ['key' => 'transactions', 'label' => 'Transactions', 'icon' => 'chart', 'href' => route('super-admin.module', ['module' => 'transactions'])],
                ['key' => 'coupons', 'label' => 'Coupons', 'icon' => 'tag', 'href' => route('super-admin.module', ['module' => 'coupons'])],
            ],
        ],
        [
            'label' => 'Vendors & marketplace',
            'items' => [
                ['key' => 'vendors', 'label' => 'All vendors', 'icon' => 'users', 'href' => route('super-admin.module', ['module' => 'vendors'])],
                ['key' => 'vendor-approvals', 'label' => 'Vendor approvals', 'icon' => 'check', 'href' => route('super-admin.module', ['module' => 'vendor-approvals'])],
                ['key' => 'categories', 'label' => 'Categories', 'icon' => 'store', 'href' => route('super-admin.module', ['module' => 'categories'])],
                ['key' => 'commissions', 'label' => 'Commissions', 'icon' => 'calculator', 'href' => route('super-admin.module', ['module' => 'commissions'])],
                ['key' => 'settlements', 'label' => 'Settlements', 'icon' => 'report', 'href' => route('super-admin.module', ['module' => 'settlements'])],
                ['key' => 'products', 'label' => 'Products', 'icon' => 'store', 'href' => route('super-admin.module', ['module' => 'products'])],
                ['key' => 'orders', 'label' => 'Orders', 'icon' => 'report', 'href' => route('super-admin.module', ['module' => 'orders'])],
                ['key' => 'returns', 'label' => 'Returns & refunds', 'icon' => 'arrow', 'href' => route('super-admin.module', ['module' => 'returns'])],
            ],
        ],
        [
            'label' => 'Administration',
            'items' => [
                ['key' => 'users', 'label' => 'Users', 'icon' => 'users', 'href' => route('super-admin.module', ['module' => 'users'])],
                ['key' => 'roles-permissions', 'label' => 'Roles & permissions', 'icon' => 'settings', 'href' => route('super-admin.module', ['module' => 'roles-permissions'])],
                ['key' => 'support-tickets', 'label' => 'Support tickets', 'icon' => 'question', 'href' => route('super-admin.module', ['module' => 'support-tickets'])],
                ['key' => 'audit-logs', 'label' => 'Audit logs', 'icon' => 'clock', 'href' => route('super-admin.module', ['module' => 'audit-logs'])],
                ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'href' => route('super-admin.module', ['module' => 'notifications'])],
                ['key' => 'settings', 'label' => 'System settings', 'icon' => 'settings', 'href' => route('super-admin.module', ['module' => 'settings'])],
            ],
        ],
        [
            'label' => 'Portals',
            'items' => [
                ['key' => 'school-admin-portal', 'label' => 'School admin', 'icon' => 'school', 'href' => route('school-admin.dashboard')],
                ['key' => 'marketplace', 'label' => 'Marketplace', 'icon' => 'store', 'href' => route('marketplace.home')],
                ['key' => 'vendor-portal', 'label' => 'Vendor portal', 'icon' => 'users', 'href' => route('vendor.dashboard')],
            ],
        ],
    ];
@endphp

<aside class="sidebar super-admin-sidebar admin-sidebar" id="superAdminSidebar" aria-label="Super Admin navigation">
    <div class="admin-sidebar__brand">
        <a class="admin-brand" href="{{ route('dashboard') }}" aria-label="{{ config('app.name', 'Larevion') }} platform dashboard">
            <span class="admin-brand__mark"><svg class="icon"><use href="#icon-school"/></svg></span>
            <span class="admin-brand__copy"><strong>Larevion</strong><small>ERP CONTROL CENTER</small></span>
        </a>
        <button class="sidebar-collapse" id="superAdminCollapse" type="button" aria-label="Collapse sidebar" aria-expanded="true"><svg class="icon icon-sm"><use href="#icon-sidebar"/></svg></button>
        <button class="sidebar-close" id="superAdminClose" type="button" aria-label="Close navigation"><svg class="icon icon-sm"><use href="#icon-close"/></svg></button>
    </div>

    <div class="workspace-switcher super-admin-workspace admin-workspace-card">
        <div class="workspace-logo" style="--school-brand: #c4b5fd; --school-brand-ink: #312e81;"><svg class="icon icon-sm"><use href="#icon-shield"/></svg></div>
        <div class="workspace-copy"><strong>Platform workspace</strong><span>Super Admin portal</span></div>
        <span class="admin-workspace-card__status" aria-label="Workspace online"></span>
    </div>

    <div class="admin-sidebar__section-title"><span>Workspace navigation</span><span>⌘K</span></div>
    <div class="sidebar-nav-scroll">
        @foreach ($sidebarGroups as $group)
            <div class="sidebar-group">
                <div class="sidebar-label">{{ $group['label'] }}</div>
                <nav class="side-nav" aria-label="{{ $group['label'] }} navigation">
                    @foreach ($group['items'] as $item)
                        @php($isActive = $activeSidebarKey === $item['key'])
                        <a class="side-link admin-nav-link {{ $isActive ? 'active' : '' }}" href="{{ $item['href'] }}" @if($isActive) aria-current="page" @endif>
                            <span class="admin-nav-link__icon"><svg class="icon"><use href="#icon-{{ $item['icon'] }}"/></svg></span>
                            <span>{{ $item['label'] }}</span>
                            @if ($isActive)<span class="admin-nav-link__active-dot" aria-hidden="true"></span>@endif
                        </a>
                    @endforeach
                </nav>
            </div>
        @endforeach
    </div>

    <div class="sidebar-bottom admin-sidebar__footer">
        <a class="admin-help-card" href="{{ route('super-admin.module', ['module' => 'support-tickets']) }}">
            <span class="admin-help-card__icon"><svg class="icon icon-sm"><use href="#icon-question"/></svg></span>
            <span><strong>Need a hand?</strong><small>Open support workspace</small></span>
            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-arrow"/></svg>
        </a>
        <div class="side-user admin-user-card">
            <div class="avatar admin-user-card__avatar">{{ $sidebarInitials }}</div>
            <div class="side-user-copy"><strong>{{ $sidebarName }}</strong><span>Platform administrator</span></div>
            <form method="POST" action="{{ route('account.logout') }}">
                @csrf
                <button type="submit" aria-label="Sign out" title="Sign out"><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button>
            </form>
        </div>
    </div>
</aside>

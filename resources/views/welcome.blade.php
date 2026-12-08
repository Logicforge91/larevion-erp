@php
    $portals = [
        [
            'icon' => 'shield',
            'tone' => 'purple',
            'name' => 'Super Admin Portal',
            'description' => 'Manage the full network, policies and platform governance.',
            'platforms' => ['Web'],
        ],
        [
            'icon' => 'school',
            'tone' => 'blue',
            'name' => 'School Admin Portal',
            'description' => 'Run schools, branches, users, admissions and operations.',
            'platforms' => ['Web'],
        ],
        [
            'icon' => 'graduation',
            'tone' => 'green',
            'name' => 'Principal Portal',
            'description' => 'Lead academic performance, staff and school-wide outcomes.',
            'platforms' => ['Web'],
        ],
        [
            'icon' => 'book',
            'tone' => 'blue',
            'name' => 'Teacher Portal',
            'description' => 'Plan lessons, attendance, assessments and communication.',
            'platforms' => ['Web', 'Mobile'],
        ],
        [
            'icon' => 'student',
            'tone' => 'orange',
            'name' => 'Student Portal',
            'description' => 'Give learners one place for classes, work and progress.',
            'platforms' => ['Web', 'Mobile'],
        ],
        [
            'icon' => 'heart',
            'tone' => 'pink',
            'name' => 'Parent Portal',
            'description' => 'Keep families connected to learning, updates and payments.',
            'platforms' => ['Web', 'Mobile'],
        ],
        [
            'icon' => 'calculator',
            'tone' => 'green',
            'name' => 'Accountant Portal',
            'description' => 'Control fees, payroll, invoices and financial reporting.',
            'platforms' => ['Web'],
        ],
        [
            'icon' => 'briefcase',
            'tone' => 'purple',
            'name' => 'HR Portal',
            'description' => 'Support people operations, leave, hiring and compliance.',
            'platforms' => ['Web'],
        ],
        [
            'icon' => 'store',
            'tone' => 'orange',
            'name' => 'Vendor Portal',
            'description' => 'Connect approved suppliers to schools and purchase workflows.',
            'platforms' => ['Web', 'Mobile'],
        ],
        [
            'icon' => 'marketplace',
            'tone' => 'blue',
            'name' => 'Marketplace',
            'description' => 'Discover trusted services, resources and school partners.',
            'platforms' => ['Web', 'Mobile'],
        ],
    ];

    $userPermissions = [
        'dashboard.view', 'analytics.view',
        'school.view', 'school.create', 'branch.view', 'school.approval',
        'plan.view', 'subscription.view', 'invoice.view', 'transaction.view', 'coupon.view',
        'vendor.view', 'vendor.approval', 'category.view', 'commission.view', 'settlement.view',
        'product.view', 'order.view', 'return.view', 'refund.view',
        'user.view', 'roles.manage', 'support.view', 'audit.view', 'notifications.view', 'settings.manage',
    ];
    $subscriptionModules = [
        'core', 'school-management', 'subscription', 'vendor-management', 'marketplace', 'administration',
    ];
    $canViewNavItem = static function (array $item) use ($userPermissions, $subscriptionModules): bool {
        $permission = $item['permission'] ?? null;
        $module = $item['module'] ?? 'core';

        return (!$permission || in_array($permission, $userPermissions, true))
            && in_array($module, $subscriptionModules, true);
    };
    $sidebarGroups = [
        [
            'label' => 'Overview',
            'items' => [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'grid', 'href' => route('dashboard', ['section' => 'overview']), 'permission' => 'dashboard.view', 'module' => 'core'],
                ['key' => 'revenue-trend', 'label' => 'Revenue trend', 'icon' => 'chart', 'href' => route('dashboard', ['section' => 'revenue-trend']), 'permission' => 'analytics.view', 'module' => 'core'],
            ],
        ],
        [
            'label' => 'School Management',
            'items' => [
                ['key' => 'all-schools', 'label' => 'All Schools', 'icon' => 'school', 'href' => route('schools.index'), 'permission' => 'school.view', 'module' => 'school-management'],
                ['key' => 'add-school', 'label' => 'Add School', 'icon' => 'plus', 'href' => route('super-admin.module', ['module' => 'create-school']), 'permission' => 'school.create', 'module' => 'school-management'],
                ['key' => 'branches', 'label' => 'Branches', 'icon' => 'branch', 'href' => route('dashboard', ['section' => 'branches']), 'permission' => 'branch.view', 'module' => 'school-management'],
                ['key' => 'school-approvals', 'label' => 'School Approvals', 'icon' => 'shield', 'href' => route('super-admin.module', ['module' => 'school-approvals']), 'permission' => 'school.approval', 'module' => 'school-management'],
            ],
        ],
        [
            'label' => 'Subscription',
            'items' => [
                ['key' => 'plans', 'label' => 'Plans', 'icon' => 'report', 'href' => route('super-admin.module', ['module' => 'plans']), 'permission' => 'plan.view', 'module' => 'subscription'],
                ['key' => 'subscriptions', 'label' => 'Subscriptions', 'icon' => 'shield', 'href' => route('super-admin.module', ['module' => 'subscriptions']), 'permission' => 'subscription.view', 'module' => 'subscription'],
                ['key' => 'invoices', 'label' => 'Invoices', 'icon' => 'calculator', 'href' => route('dashboard', ['section' => 'invoices']), 'permission' => 'invoice.view', 'module' => 'subscription'],
                ['key' => 'transactions', 'label' => 'Transactions', 'icon' => 'chart', 'href' => route('super-admin.module', ['module' => 'transactions']), 'permission' => 'transaction.view', 'module' => 'subscription'],
                ['key' => 'coupons', 'label' => 'Coupons', 'icon' => 'plus', 'href' => route('dashboard', ['section' => 'coupons']), 'permission' => 'coupon.view', 'module' => 'subscription'],
            ],
        ],
        [
            'label' => 'Vendor Management',
            'items' => [
                ['key' => 'all-vendors', 'label' => 'All Vendors', 'icon' => 'store', 'href' => route('super-admin.module', ['module' => 'vendors']), 'permission' => 'vendor.view', 'module' => 'vendor-management'],
                ['key' => 'vendor-approvals', 'label' => 'Vendor Approvals', 'icon' => 'shield', 'href' => route('dashboard', ['section' => 'vendor-approvals']), 'permission' => 'vendor.approval', 'module' => 'vendor-management'],
                ['key' => 'categories', 'label' => 'Categories', 'icon' => 'grid', 'href' => route('dashboard', ['section' => 'categories']), 'permission' => 'category.view', 'module' => 'vendor-management'],
                ['key' => 'commissions', 'label' => 'Commissions', 'icon' => 'chart', 'href' => route('super-admin.module', ['module' => 'commissions']), 'permission' => 'commission.view', 'module' => 'vendor-management'],
                ['key' => 'settlements', 'label' => 'Settlements', 'icon' => 'calculator', 'href' => route('super-admin.module', ['module' => 'settlements']), 'permission' => 'settlement.view', 'module' => 'vendor-management'],
            ],
        ],
        [
            'label' => 'Marketplace',
            'items' => [
                ['key' => 'products', 'label' => 'Products', 'icon' => 'marketplace', 'href' => route('dashboard', ['section' => 'products']), 'permission' => 'product.view', 'module' => 'marketplace'],
                ['key' => 'orders', 'label' => 'Orders', 'icon' => 'report', 'href' => route('dashboard', ['section' => 'orders']), 'permission' => 'order.view', 'module' => 'marketplace'],
                ['key' => 'returns', 'label' => 'Returns', 'icon' => 'arrow', 'href' => route('dashboard', ['section' => 'returns']), 'permission' => 'return.view', 'module' => 'marketplace'],
                ['key' => 'refunds', 'label' => 'Refunds', 'icon' => 'calculator', 'href' => route('dashboard', ['section' => 'refunds']), 'permission' => 'refund.view', 'module' => 'marketplace'],
            ],
        ],
        [
            'label' => 'Administration',
            'items' => [
                ['key' => 'users', 'label' => 'Users', 'icon' => 'users', 'href' => route('dashboard', ['section' => 'users']), 'permission' => 'user.view', 'module' => 'administration'],
                ['key' => 'roles-permissions', 'label' => 'Roles & Permissions', 'icon' => 'shield', 'href' => route('dashboard', ['section' => 'roles-permissions']), 'permission' => 'roles.manage', 'module' => 'administration'],
                ['key' => 'support-tickets', 'label' => 'Support Tickets', 'icon' => 'question', 'href' => route('super-admin.module', ['module' => 'support-tickets']), 'permission' => 'support.view', 'module' => 'administration'],
                ['key' => 'audit-logs', 'label' => 'Audit Logs', 'icon' => 'report', 'href' => route('super-admin.module', ['module' => 'audit-logs']), 'permission' => 'audit.view', 'module' => 'administration'],
                ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'href' => route('dashboard', ['section' => 'notifications']), 'permission' => 'notifications.view', 'module' => 'administration'],
                ['key' => 'system-settings', 'label' => 'System Settings', 'icon' => 'settings', 'href' => route('super-admin.module', ['module' => 'settings']), 'permission' => 'settings.manage', 'module' => 'administration'],
            ],
        ],
    ];
    $activeSidebarKey = 'dashboard';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#10243d">
        <title>Larevion ERP — School operations, beautifully connected</title>

        <script>
            (() => {
                try {
                    const savedTheme = localStorage.getItem('larevion-theme');
                    const preferredTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                    document.documentElement.dataset.theme = savedTheme || preferredTheme;
                } catch (error) {
                    document.documentElement.dataset.theme = 'light';
                }
            })();
        </script>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
        @endif
    </head>
    <body>
        <a class="skip-link" href="#main-content">Skip to main content</a>
        <svg class="icon-sprite" aria-hidden="true">
            <symbol id="icon-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
            <symbol id="icon-school" viewBox="0 0 24 24"><path d="m3 10 9-6 9 6"/><path d="M5 10v9h14v-9"/><path d="M9 19v-5h6v5"/><path d="M2 20h20"/></symbol>
            <symbol id="icon-users" viewBox="0 0 24 24"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="8" r="3"/><path d="M16 11a3 3 0 1 0-1.4-5.65M20 20v-1.5a3.5 3.5 0 0 0-2.5-3.35"/></symbol>
            <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5.1-3.4 8.4-8 10-4.6-1.6-8-4.9-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></symbol>
            <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M4 19V5M4 19h16"/><path d="m7 15 3-3 3 2 5-6"/></symbol>
            <symbol id="icon-store" viewBox="0 0 24 24"><path d="M4 10v10h16V10"/><path d="M3 10 5 4h14l2 6"/><path d="M3 10c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3"/><path d="M9 20v-4h6v4"/></symbol>
            <symbol id="icon-report" viewBox="0 0 24 24"><path d="M5 3h10l4 4v14H5z"/><path d="M14 3v5h5M8 13h8M8 17h5"/></symbol>
            <symbol id="icon-settings" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.7 1.7-.06-.06a1.7 1.7 0 0 0-1.88-.34 1.7 1.7 0 0 0-1.03 1.56V20h-2.4v-.2a1.7 1.7 0 0 0-1.03-1.56 1.7 1.7 0 0 0-1.88.34l-.06.06-1.7-1.7.06-.06A1.7 1.7 0 0 0 8.4 15a1.7 1.7 0 0 0-1.56-1.03H6v-2.4h.84A1.7 1.7 0 0 0 8.4 10a1.7 1.7 0 0 0-.34-1.88L8 8.06l1.7-1.7.06.06a1.7 1.7 0 0 0 1.88.34A1.7 1.7 0 0 0 12.67 5V4h2.4v1a1.7 1.7 0 0 0 1.03 1.56 1.7 1.7 0 0 0 1.88-.34l.06-.06 1.7 1.7-.06.06a1.7 1.7 0 0 0-.34 1.88 1.7 1.7 0 0 0 1.56 1.03H22v2.4h-.2A1.7 1.7 0 0 0 19.4 15Z"/></symbol>
            <symbol id="icon-question" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9.7 9a2.4 2.4 0 0 1 4.6 1c0 1.7-2.3 2-2.3 3.5M12 16.5h.01"/></symbol>
            <symbol id="icon-chevron" viewBox="0 0 24 24"><path d="m8 10 4 4 4-4"/></symbol>
            <symbol id="icon-chevron-right" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></symbol>
            <symbol id="icon-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
            <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></symbol>
            <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></symbol>
            <symbol id="icon-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
            <symbol id="icon-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
            <symbol id="icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
            <symbol id="icon-sidebar" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M6 8h.01M6 12h.01M6 16h.01"/></symbol>
            <symbol id="icon-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.65 17.65l1.42 1.42M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.65 6.35l1.42-1.42"/></symbol>
            <symbol id="icon-moon" viewBox="0 0 24 24"><path d="M20 15.3A8.5 8.5 0 0 1 8.7 4 8.5 8.5 0 1 0 20 15.3Z"/></symbol>
            <symbol id="icon-palette" viewBox="0 0 24 24"><path d="M12 3a9 9 0 0 0 0 18h1.5a2 2 0 0 0 0-4H12a2 2 0 0 1 0-4h4.5A4.5 4.5 0 0 0 21 8.5C19.5 5.2 16.1 3 12 3Z"/><circle cx="7.5" cy="9" r=".7" fill="currentColor"/><circle cx="10" cy="6.7" r=".7" fill="currentColor"/><circle cx="14" cy="6.7" r=".7" fill="currentColor"/></symbol>
            <symbol id="icon-branch" viewBox="0 0 24 24"><path d="M5 20V8M5 8h14M19 8v12M12 8v12"/><circle cx="5" cy="5" r="2"/><circle cx="19" cy="5" r="2"/><circle cx="12" cy="20" r="2"/></symbol>
            <symbol id="icon-graduation" viewBox="0 0 24 24"><path d="m3 9 9-4 9 4-9 4-9-4Z"/><path d="M7 11v5c2.8 2.5 7.2 2.5 10 0v-5M21 9v6"/></symbol>
            <symbol id="icon-book" viewBox="0 0 24 24"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21V5.5Z"/><path d="M4 5.5V21M8 7h8M8 11h7"/></symbol>
            <symbol id="icon-student" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3"/><path d="M6 20a6 6 0 0 1 12 0M3 5v6M3 11a3 3 0 0 0 3 3"/></symbol>
            <symbol id="icon-heart" viewBox="0 0 24 24"><path d="M20.8 8.7c0 5.5-8.8 10.3-8.8 10.3S3.2 14.2 3.2 8.7A4.7 4.7 0 0 1 12 6.1a4.7 4.7 0 0 1 8.8 2.6Z"/></symbol>
            <symbol id="icon-calculator" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M14 11h2M8 15h2M14 15h2M8 18h2M14 18h2"/></symbol>
            <symbol id="icon-briefcase" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"/></symbol>
            <symbol id="icon-marketplace" viewBox="0 0 24 24"><path d="M4 10v10h16V10M3 10l2-6h14l2 6"/><path d="M3 10c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3M9 20v-5h6v5"/></symbol>
            <symbol id="icon-trend" viewBox="0 0 24 24"><path d="m4 16 5-5 4 3 7-8"/><path d="M15 6h5v5"/></symbol>
            <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/></symbol>
            <symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
        </svg>

        <div class="app-shell">
            <aside class="sidebar" id="sidebar" aria-label="Primary navigation">
                <div class="brand">
                    <div class="brand-mark"><svg class="icon"><use href="#icon-grid"/></svg></div>
                    <div class="brand-name">larevion<span>erp</span></div>
                    <button class="sidebar-collapse" id="collapseSidebar" type="button" aria-label="Collapse sidebar" aria-expanded="true" title="Collapse sidebar">
                        <svg class="icon icon-sm"><use href="#icon-sidebar"/></svg>
                    </button>
                    <button class="sidebar-close" id="closeSidebar" type="button" aria-controls="sidebar" aria-label="Close navigation">
                        <svg class="icon icon-sm"><use href="#icon-close"/></svg>
                    </button>
                </div>

                <button class="workspace-switcher" type="button" aria-label="Switch school workspace">
                    <div class="workspace-logo" style="--school-brand: #b9e5da; --school-brand-ink: #193653;">LE</div>
                    <div class="workspace-copy">
                        <strong>Larevion Education</strong>
                        <span>18 schools · Global workspace</span>
                    </div>
                    <svg class="icon icon-sm"><use href="#icon-chevron"/></svg>
                </button>

                <div class="sidebar-nav-scroll" aria-label="Module navigation">
                    @foreach ($sidebarGroups as $group)
                        @php
                            $visibleItems = array_values(array_filter($group['items'], $canViewNavItem));
                        @endphp
                        @if ($visibleItems)
                            <div class="sidebar-group">
                                <div class="sidebar-label">{{ $group['label'] }}</div>
                                <nav class="side-nav" aria-label="{{ $group['label'] }} navigation">
                                    @foreach ($visibleItems as $item)
                                        @php
                                            $visibleChildren = array_values(array_filter($item['children'] ?? [], $canViewNavItem));
                                            $hasChildren = count($visibleChildren) > 0;
                                            $isActive = $item['key'] === $activeSidebarKey;
                                        @endphp
                                        <div class="side-nav-item {{ $hasChildren ? 'has-submenu' : '' }} {{ $isActive ? 'is-active' : '' }}" data-nav-item data-nav-key="{{ $item['key'] }}">
                                            <div class="side-link-row">
                                                <a class="side-link {{ $isActive ? 'active' : '' }}" href="{{ $item['href'] }}" data-nav-link @if($isActive) aria-current="page" @endif>
                                                    <svg class="icon"><use href="#icon-{{ $item['icon'] }}"/></svg>
                                                    <span>{{ $item['label'] }}</span>
                                                    @if (isset($item['count']))<span class="nav-count">{{ $item['count'] }}</span>@endif
                                                </a>
                                                @if ($hasChildren)
                                                    <button class="submenu-toggle" type="button" data-submenu-toggle aria-controls="submenu-{{ $item['key'] }}" aria-expanded="{{ $isActive ? 'true' : 'false' }}" aria-label="Toggle {{ $item['label'] }} submenu">
                                                        <svg class="icon icon-sm"><use href="#icon-chevron"/></svg>
                                                    </button>
                                                @endif
                                            </div>
                                            @if ($hasChildren)
                                                <div class="side-subnav {{ $isActive ? 'is-open' : '' }}" id="submenu-{{ $item['key'] }}" data-submenu>
                                                    @foreach ($visibleChildren as $child)
                                                        <a class="side-sub-link" href="{{ $child['href'] }}" data-nav-link>
                                                            <span class="side-sub-link__dot"></span>
                                                            <span>{{ $child['label'] }}</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </nav>
                            </div>
                        @endif
                    @endforeach
                    <a class="side-link side-link--external" href="{{ route('ui-kit') }}">
                        <svg class="icon"><use href="#icon-grid"/></svg>
                        <span>UI components</span>
                    </a>
                </div>

                <div class="sidebar-bottom">
                    <div class="help-card">
                        <div class="help-icon"><svg class="icon icon-sm"><use href="#icon-question"/></svg></div>
                        <strong>Need a hand?</strong>
                        <p>Explore the admin guide and onboarding checklist.</p>
                        <a href="{{ route('dashboard', ['section' => 'help']) }}">Open help centre <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                    </div>
                    <div class="side-user">
                        <div class="avatar">AS</div>
                        <div class="side-user-copy">
                            <strong>Alex Silva</strong>
                            <span>Super administrator</span>
                        </div>
                        <svg class="icon icon-sm"><use href="#icon-settings"/></svg>
                    </div>
                </div>
            </aside>

            <div class="overlay" id="overlay"></div>

            <div class="main-panel">
                <header class="topbar">
                    <button class="mobile-menu" id="openSidebar" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Open navigation">
                        <svg class="icon"><use href="#icon-menu"/></svg>
                    </button>
                    <div class="topbar-context" aria-label="Current school context">
                        <div class="header-school-logo" id="headerSchoolLogo" style="--school-brand: #4F46E5; --school-brand-ink: #FFFFFF;">LE</div>
                        <div class="header-menu" data-header-menu>
                            <button class="header-switcher header-switcher--school" type="button" data-menu-trigger aria-expanded="false" aria-haspopup="true">
                                <span class="header-switcher-copy"><small>School</small><strong data-menu-label>Larevion Education</strong></span>
                                <svg class="icon icon-sm"><use href="#icon-chevron"/></svg>
                            </button>
                            <div class="header-menu-panel" role="menu">
                                <button type="button" data-select-value="Larevion Education"><strong>Larevion Education</strong><small>18 schools · Global workspace</small></button>
                                <button type="button" data-select-value="Larevion International"><strong>Larevion International</strong><small>6 schools · Regional workspace</small></button>
                            </div>
                        </div>
                        <div class="header-menu" data-header-menu>
                            <button class="header-switcher header-switcher--branch" type="button" data-menu-trigger aria-expanded="false" aria-haspopup="true">
                                <span class="header-switcher-copy"><small>Branch</small><strong data-menu-label>All branches</strong></span>
                                <svg class="icon icon-sm"><use href="#icon-chevron"/></svg>
                            </button>
                            <div class="header-menu-panel" role="menu">
                                <button type="button" data-select-value="All branches"><strong>All branches</strong><small>Network view</small></button>
                                <button type="button" data-select-value="Northbridge campus"><strong>Northbridge campus</strong><small>Northbridge Academy</small></button>
                                <button type="button" data-select-value="Riverside campus"><strong>Riverside campus</strong><small>Riverside College</small></button>
                            </div>
                        </div>
                        <div class="header-menu" data-header-menu>
                            <button class="header-switcher header-switcher--year" type="button" data-menu-trigger aria-expanded="false" aria-haspopup="true">
                                <span class="header-switcher-copy"><small>Academic year</small><strong data-menu-label>2026 / 27</strong></span>
                                <svg class="icon icon-sm"><use href="#icon-chevron"/></svg>
                            </button>
                            <div class="header-menu-panel" role="menu">
                                <button type="button" data-select-value="2026 / 27"><strong>2026 / 27</strong><small>Current year</small></button>
                                <button type="button" data-select-value="2025 / 26"><strong>2025 / 26</strong><small>Previous year</small></button>
                            </div>
                        </div>
                    </div>
                    <div class="topbar-actions">
                        <label class="search-box">
                            <svg class="icon icon-sm"><use href="#icon-search"/></svg>
                            <input id="globalSearch" type="search" placeholder="Search workspace" aria-label="Search workspace">
                        </label>
                        <div class="header-menu" data-header-menu>
                            <button class="notification" type="button" data-menu-trigger aria-expanded="false" aria-haspopup="true" aria-label="View notifications">
                                <svg class="icon icon-sm"><use href="#icon-bell"/></svg>
                            </button>
                            <div class="header-menu-panel header-menu-panel--notifications" role="menu">
                                <div class="header-menu-heading"><strong>Notifications</strong><span>3 new</span></div>
                                <button type="button"><strong>Teacher accounts ready</strong><small>24 accounts need review · 48 min ago</small></button>
                                <button type="button"><strong>Finance report published</strong><small>October report is available · 2 hrs ago</small></button>
                                <a href="{{ route('dashboard', ['section' => 'notifications']) }}">View all notifications <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                            </div>
                        </div>
                        <div class="header-menu" data-header-menu>
                            <button class="quick-create" type="button" data-menu-trigger aria-expanded="false" aria-haspopup="true" aria-label="Quick create" title="Quick create">
                                <svg class="icon icon-sm"><use href="#icon-plus"/></svg>
                            </button>
                            <div class="header-menu-panel header-menu-panel--quick-create" role="menu">
                                <div class="header-menu-heading"><strong>Quick create</strong><span>New</span></div>
                                <a href="{{ route('dashboard', ['section' => 'invite']) }}"><svg class="icon icon-sm"><use href="#icon-users"/></svg><span><strong>Invite user</strong><small>Add a staff, parent or student account</small></span></a>
                                <a href="{{ route('super-admin.module', ['module' => 'create-school']) }}"><svg class="icon icon-sm"><use href="#icon-school"/></svg><span><strong>Add school</strong><small>Set up a new school or branch</small></span></a>
                                <a href="{{ route('super-admin.module', ['module' => 'vendors']) }}"><svg class="icon icon-sm"><use href="#icon-store"/></svg><span><strong>Add vendor</strong><small>Connect an approved partner</small></span></a>
                            </div>
                        </div>
                        <div class="header-menu" data-header-menu>
                            <button class="language-selector" type="button" data-menu-trigger aria-expanded="false" aria-haspopup="true" aria-label="Select language">
                                <span data-menu-label>EN</span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg>
                            </button>
                            <div class="header-menu-panel header-menu-panel--language" role="menu">
                                <button type="button" data-select-value="EN">English <span>✓</span></button>
                                <button type="button" data-select-value="SI">සිංහල</button>
                                <button type="button" data-select-value="TA">தமிழ்</button>
                            </div>
                        </div>
                        <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode">
                            <svg class="icon theme-icon-sun" aria-hidden="true"><use href="#icon-sun"/></svg>
                            <svg class="icon theme-icon-moon" aria-hidden="true"><use href="#icon-moon"/></svg>
                        </button>
                        <div class="header-menu header-menu--user" data-header-menu>
                            <button class="top-user" type="button" data-menu-trigger aria-expanded="false" aria-haspopup="true" aria-label="Open user profile menu">
                            <div class="avatar">AS</div>
                            <div class="top-user-copy">
                                <strong>Alex Silva</strong>
                                <span>Super admin</span>
                            </div>
                            <svg class="icon icon-sm" style="color: #98a7b7;"><use href="#icon-chevron"/></svg>
                            </button>
                            <div class="header-menu-panel header-menu-panel--user" role="menu">
                                <div class="header-profile-summary"><div class="avatar">AS</div><span><strong>Alex Silva</strong><small>alex@larevion.edu</small></span></div>
                                <a href="{{ route('dashboard', ['section' => 'profile']) }}">My profile</a>
                                <a href="{{ route('super-admin.module', ['module' => 'settings']) }}">Account settings</a>
                                <button type="button" class="header-logout" data-logout>Log out <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="content" id="main-content" tabindex="-1">
                    <section class="page-heading super-admin-heading" id="overview">
                        <div>
                            <div class="eyebrow"><i></i> Super Admin Portal</div>
                            <h1>Platform Overview</h1>
                            <p>Monitor the full school network, subscription health, marketplace activity and platform revenue from one view.</p>
                        </div>
                        <div class="heading-actions">
                            <span class="demo-data-badge"><span></span> Demo data</span>
                            <a class="btn btn-quiet" href="{{ route('dashboard', ['section' => 'reports']) }}"><svg class="icon icon-sm"><use href="#icon-report"/></svg> Export report</a>
                        </div>
                    </section>

                    <section class="metrics super-admin-metrics" aria-label="Platform overview metrics">
                        <div class="metric">
                            <div class="metric-icon blue"><svg class="icon"><use href="#icon-school"/></svg></div>
                            <div class="metric-copy"><strong>248</strong><span>Total schools</span></div>
                        </div>
                        <div class="metric">
                            <div class="metric-icon green"><svg class="icon"><use href="#icon-shield"/></svg></div>
                            <div class="metric-copy"><strong>216</strong><span>Active subscriptions</span></div>
                        </div>
                        <div class="metric">
                            <div class="metric-icon purple"><svg class="icon"><use href="#icon-graduation"/></svg></div>
                            <div class="metric-copy"><strong>86,420</strong><span>Total students</span></div>
                        </div>
                        <div class="metric">
                            <div class="metric-icon orange"><svg class="icon"><use href="#icon-store"/></svg></div>
                            <div class="metric-copy"><strong>185</strong><span>Active vendors</span></div>
                        </div>
                        <div class="metric">
                            <div class="metric-icon teal"><svg class="icon"><use href="#icon-chart"/></svg></div>
                            <div class="metric-copy"><strong>₹18.4L</strong><span>Monthly revenue</span></div>
                        </div>
                        <div class="metric">
                            <div class="metric-icon red"><svg class="icon"><use href="#icon-clock"/></svg></div>
                            <div class="metric-copy"><strong>24</strong><span>Pending approvals</span></div>
                        </div>
                    </section>

                    <section class="super-admin-analytics-grid" aria-label="Platform analytics">
                        <div class="panel revenue-panel" id="revenue-trend">
                            <div class="panel-heading">
                                <div><h2>Platform revenue trend</h2><p class="panel-subtitle">Monthly recurring revenue</p></div>
                                <span class="demo-data-badge demo-data-badge--compact"><span></span> Demo data</span>
                            </div>
                            <div class="revenue-chart" role="img" aria-label="Platform revenue trend rising from June to November">
                                <div class="revenue-y-axis"><span>₹20L</span><span>₹16L</span><span>₹12L</span><span>₹8L</span><span>₹4L</span></div>
                                <div class="revenue-plot">
                                    <div class="revenue-grid-lines"><i></i><i></i><i></i><i></i><i></i></div>
                                    <svg viewBox="0 0 720 220" preserveAspectRatio="none" aria-hidden="true">
                                        <defs><linearGradient id="revenueFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#4F46E5" stop-opacity=".22"/><stop offset="1" stop-color="#4F46E5" stop-opacity="0"/></linearGradient></defs>
                                        <path class="revenue-area" d="M0 190 L120 164 L240 139 L360 115 L480 84 L600 50 L720 29 L720 220 L0 220 Z"/>
                                        <path class="revenue-line" d="M0 190 L120 164 L240 139 L360 115 L480 84 L600 50 L720 29"/>
                                        <circle cx="720" cy="29" r="5"/>
                                    </svg>
                                    <div class="revenue-x-axis"><span>Jun</span><span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span><span>Nov</span></div>
                                </div>
                            </div>
                            <div class="revenue-summary"><span><i></i>Revenue is up 18.6% from June</span><strong>₹18.4L <small>this month</small></strong></div>
                        </div>

                        <div class="panel subscription-panel">
                            <div class="panel-heading">
                                <div><h2>School subscription status</h2><p class="panel-subtitle">248 schools in the network</p></div>
                                <a href="{{ route('super-admin.module', ['module' => 'subscriptions']) }}">View all</a>
                            </div>
                            <div class="subscription-summary">
                                <div class="subscription-donut" aria-label="216 active, 20 trial and 12 expired subscriptions"><span><strong>248</strong><small>Total schools</small></span></div>
                                <div class="subscription-legend">
                                    <div><span class="legend-dot active"></span><span>Active</span><strong>216</strong></div>
                                    <div><span class="legend-dot trial"></span><span>Trial</span><strong>20</strong></div>
                                    <div><span class="legend-dot expired"></span><span>Expired</span><strong>12</strong></div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="portals" id="portals" aria-labelledby="portals-title">
                        <div class="section-heading">
                            <div>
                                <h2 id="portals-title">Role-based portals</h2>
                                <p>Every person gets a focused experience for the work they own.</p>
                            </div>
                            <a class="section-link" href="{{ route('dashboard', ['section' => 'portals']) }}">View architecture <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                        </div>
                        <div class="portal-grid">
                            @foreach ($portals as $portal)
                                <x-portal-card :portal="$portal" />
                            @endforeach
                        </div>
                    </section>

                    <section class="bottom-grid" id="insights">
                        <div class="panel">
                            <div class="panel-heading">
                                <h2>Recent workspace activity</h2>
                                <a href="{{ route('dashboard', ['section' => 'activity']) }}">View all</a>
                            </div>
                            <div class="activity-list">
                                <div class="activity-item">
                                    <div class="activity-symbol green"><svg class="icon icon-sm"><use href="#icon-check"/></svg></div>
                                    <div class="activity-copy"><strong>Northbridge Academy was added to the network</strong><span>School administration · Completed</span></div>
                                    <div class="activity-time">12 min ago</div>
                                </div>
                                <div class="activity-item">
                                    <div class="activity-symbol"><svg class="icon icon-sm"><use href="#icon-users"/></svg></div>
                                    <div class="activity-copy"><strong>24 new teacher accounts are ready for review</strong><span>People & roles · Action needed</span></div>
                                    <div class="activity-time">48 min ago</div>
                                </div>
                                <div class="activity-item">
                                    <div class="activity-symbol orange"><svg class="icon icon-sm"><use href="#icon-report"/></svg></div>
                                    <div class="activity-copy"><strong>Monthly finance report has been published</strong><span>Finance & accounting · October</span></div>
                                    <div class="activity-time">2 hrs ago</div>
                                </div>
                            </div>
                        </div>
                        <div class="panel">
                            <div class="panel-heading">
                                <h2>Portal adoption</h2>
                                <a href="{{ route('dashboard', ['section' => 'reports']) }}">Details</a>
                            </div>
                            <div class="coverage">
                                <div class="coverage-row">
                                    <div class="coverage-meta"><span>School administration</span><strong>88%</strong></div>
                                    <div class="coverage-bar"><span class="blue"></span></div>
                                </div>
                                <div class="coverage-row">
                                    <div class="coverage-meta"><span>Teaching & learning</span><strong>76%</strong></div>
                                    <div class="coverage-bar"><span class="green"></span></div>
                                </div>
                                <div class="coverage-row">
                                    <div class="coverage-meta"><span>Family engagement</span><strong>64%</strong></div>
                                    <div class="coverage-bar"><span class="purple"></span></div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="branding-section" id="branding" aria-labelledby="branding-title">
                        <div class="section-heading">
                            <div>
                                <h2 id="branding-title">School branding</h2>
                                <p>Make every touchpoint feel like your school while keeping contrast accessible.</p>
                            </div>
                            <span class="branding-scope" id="brandingSaveStatus">Admin-only settings</span>
                        </div>
                        <div class="panel branding-panel">
                            <div class="branding-layout">
                                <div class="branding-preview" aria-label="Branding preview">
                                    <div class="preview-label">Portal preview</div>
                                    <div class="login-preview" id="loginPreview">
                                        <div class="preview-brand-row">
                                            <div class="preview-logo" id="previewLogo">LE</div>
                                            <span>Larevion ERP</span>
                                        </div>
                                        <div class="preview-login-copy">
                                            <strong>Welcome back</strong>
                                            <span>Sign in to Larevion Education</span>
                                        </div>
                                        <div class="preview-input"></div>
                                        <div class="preview-cta" id="previewCta">Continue</div>
                                    </div>
                                </div>
                                <form class="branding-controls" id="brandingForm">
                                    <div class="branding-control-row">
                                        <label class="branding-label" for="brandPrimaryColor">
                                            <span>Primary color</span>
                                            <small>Buttons, links and active states</small>
                                        </label>
                                        <div class="color-control">
                                            <input id="brandPrimaryColor" type="color" value="#4F46E5" aria-describedby="primaryColorHelp">
                                            <output id="brandPrimaryValue" for="brandPrimaryColor">#4F46E5</output>
                                        </div>
                                    </div>
                                    <div class="contrast-status" id="contrastStatus" role="status" aria-live="polite">
                                        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-check"/></svg>
                                        <span id="primaryColorHelp">AA contrast ready for white text</span>
                                    </div>
                                    <div class="branding-control-row">
                                        <label class="branding-label" for="loginBackgroundColor">
                                            <span>Login background</span>
                                            <small>Default: dark background for clear entry</small>
                                        </label>
                                        <div class="color-control">
                                            <input id="loginBackgroundColor" type="color" value="#0F172A">
                                            <output id="loginBackgroundValue" for="loginBackgroundColor">#0F172A</output>
                                        </div>
                                    </div>
                                    <div class="branding-upload-row">
                                        <label class="branding-label" for="brandLogo">
                                            <span>School logo</span>
                                            <small>PNG, JPG or SVG · 2 MB max</small>
                                        </label>
                                        <label class="upload-button">
                                            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-plus"/></svg>
                                            <span>Upload logo</span>
                                            <input id="brandLogo" type="file" accept="image/png,image/jpeg,image/svg+xml">
                                        </label>
                                    </div>
                                    <div class="branding-upload-row">
                                        <label class="branding-label" for="loginBackgroundImage">
                                            <span>Login background image</span>
                                            <small>Optional · used with a color overlay</small>
                                        </label>
                                        <label class="upload-button">
                                            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-plus"/></svg>
                                            <span>Upload image</span>
                                            <input id="loginBackgroundImage" type="file" accept="image/png,image/jpeg,image/webp">
                                        </label>
                                    </div>
                                    <div class="branding-footer">
                                        <span class="branding-note"><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-shield"/></svg> Contrast is checked before applying</span>
                                        <button class="btn btn-primary" type="submit"><svg class="icon icon-sm"><use href="#icon-check"/></svg> Apply branding</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </section>
                </main>
            </div>
        </div>

        <script>
            (() => {
                const root = document.documentElement;
                const body = document.body;
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('overlay');
                const openButton = document.getElementById('openSidebar');
                const closeButton = document.getElementById('closeSidebar');
                const collapseButton = document.getElementById('collapseSidebar');
                const themeToggle = document.getElementById('themeToggle');
                const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
                const brandingForm = document.getElementById('brandingForm');
                const primaryColor = document.getElementById('brandPrimaryColor');
                const loginBackgroundColor = document.getElementById('loginBackgroundColor');
                const primaryColorValue = document.getElementById('brandPrimaryValue');
                const loginBackgroundValue = document.getElementById('loginBackgroundValue');
                const contrastStatus = document.getElementById('contrastStatus');
                const contrastStatusText = document.getElementById('primaryColorHelp');
                const previewLogo = document.getElementById('previewLogo');
                const previewCta = document.getElementById('previewCta');
                const loginPreview = document.getElementById('loginPreview');
                const logoInput = document.getElementById('brandLogo');
                const loginBackgroundInput = document.getElementById('loginBackgroundImage');
                const saveStatus = document.getElementById('brandingSaveStatus');
                const workspaceLogo = document.querySelector('.workspace-logo');
                const headerSchoolLogo = document.getElementById('headerSchoolLogo');
                const globalSearch = document.getElementById('globalSearch');
                let logoData = '';
                let loginBackgroundData = '';

                const readStorage = (key) => {
                    try {
                        return localStorage.getItem(key);
                    } catch (error) {
                        return null;
                    }
                };

                const writeStorage = (key, value) => {
                    try {
                        localStorage.setItem(key, value);
                    } catch (error) {
                        return false;
                    }
                    return true;
                };

                const setSidebar = (isOpen) => {
                    sidebar.classList.toggle('is-open', isOpen);
                    overlay.classList.toggle('is-visible', isOpen);
                    openButton?.setAttribute('aria-expanded', String(isOpen));
                };

                const setCollapsed = (isCollapsed, persist = true) => {
                    body.classList.toggle('sidebar-collapsed', isCollapsed);
                    collapseButton?.setAttribute('aria-expanded', String(!isCollapsed));
                    collapseButton?.setAttribute('aria-label', isCollapsed ? 'Expand sidebar' : 'Collapse sidebar');
                    collapseButton?.setAttribute('title', isCollapsed ? 'Expand sidebar' : 'Collapse sidebar');

                    if (persist) {
                        writeStorage('larevion-sidebar-collapsed', String(isCollapsed));
                    }
                };

                const setTheme = (theme, persist = true) => {
                    const isDark = theme === 'dark';
                    root.dataset.theme = isDark ? 'dark' : 'light';
                    themeToggle?.setAttribute('aria-pressed', String(isDark));
                    themeToggle?.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
                    themeToggle?.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');

                    if (persist) {
                        writeStorage('larevion-theme', isDark ? 'dark' : 'light');
                    }
                };

                const hexToRgb = (hex) => {
                    const value = hex.replace('#', '');
                    const normalized = value.length === 3 ? value.split('').map((part) => part + part).join('') : value;
                    return {
                        r: parseInt(normalized.slice(0, 2), 16),
                        g: parseInt(normalized.slice(2, 4), 16),
                        b: parseInt(normalized.slice(4, 6), 16),
                    };
                };

                const relativeLuminance = (hex) => {
                    const rgb = hexToRgb(hex);
                    const channel = (value) => {
                        const normalized = value / 255;
                        return normalized <= .03928 ? normalized / 12.92 : Math.pow((normalized + .055) / 1.055, 2.4);
                    };

                    return (.2126 * channel(rgb.r)) + (.7152 * channel(rgb.g)) + (.0722 * channel(rgb.b));
                };

                const contrastRatio = (foreground, background) => {
                    const first = relativeLuminance(foreground);
                    const second = relativeLuminance(background);
                    const lighter = Math.max(first, second);
                    const darker = Math.min(first, second);
                    return (lighter + .05) / (darker + .05);
                };

                const accessiblePrimary = (color) => contrastRatio(color, '#FFFFFF') >= 4.5 || contrastRatio(color, '#334155') >= 4.5;
                const readableText = (color) => contrastRatio(color, '#FFFFFF') >= 4.5 ? '#FFFFFF' : '#334155';

                const updateBrandingPreview = () => {
                    const primary = primaryColor.value.toUpperCase();
                    const loginBackground = loginBackgroundColor.value.toUpperCase();
                    const isAccessible = accessiblePrimary(primary);

                    primaryColorValue.value = primary;
                    primaryColorValue.textContent = primary;
                    loginBackgroundValue.value = loginBackground;
                    loginBackgroundValue.textContent = loginBackground;
                    previewLogo.style.backgroundColor = primary;
                    previewLogo.style.color = readableText(primary);
                    previewCta.style.backgroundColor = primary;
                    previewCta.style.color = readableText(primary);
                    loginPreview.style.backgroundColor = loginBackground;
                    headerSchoolLogo?.style.setProperty('--school-brand', primary);
                    headerSchoolLogo?.style.setProperty('--school-brand-ink', readableText(primary));

                    if (loginBackgroundData) {
                        loginPreview.style.backgroundImage = "linear-gradient(rgba(15, 23, 42, .44), rgba(15, 23, 42, .44)), url('" + loginBackgroundData + "')";
                    }

                    contrastStatus.classList.toggle('is-warning', !isAccessible);
                    contrastStatusText.textContent = isAccessible ? 'AA contrast ready for accessible text' : 'Choose a stronger color for AA contrast';
                    brandingForm?.querySelector('button[type="submit"]')?.toggleAttribute('disabled', !isAccessible);
                    return isAccessible;
                };

                const setPreviewLogo = (data) => {
                    logoData = data || '';
                    const logoElements = [previewLogo, headerSchoolLogo].filter(Boolean);
                    logoElements.forEach((element) => {
                        element.textContent = '';
                        if (!data) {
                            element.textContent = 'LE';
                            return;
                        }

                        const image = document.createElement('img');
                        image.src = data;
                        image.alt = 'School logo';
                        element.appendChild(image);
                    });
                };

                const readImage = (input, callback, maxSize) => {
                    const file = input?.files?.[0];
                    if (!file) return;
                    if (file.size > maxSize) {
                        input.value = '';
                        return;
                    }
                    const reader = new FileReader();
                    reader.addEventListener('load', () => callback(reader.result));
                    reader.readAsDataURL(file);
                };

                logoInput?.addEventListener('change', () => readImage(logoInput, setPreviewLogo, 2 * 1024 * 1024));
                loginBackgroundInput?.addEventListener('change', () => readImage(loginBackgroundInput, (data) => {
                    loginBackgroundData = data || '';
                    updateBrandingPreview();
                }, 5 * 1024 * 1024));
                primaryColor?.addEventListener('input', updateBrandingPreview);
                loginBackgroundColor?.addEventListener('input', updateBrandingPreview);
                brandingForm?.addEventListener('submit', (event) => {
                    event.preventDefault();
                    if (!updateBrandingPreview()) return;

                    const primary = primaryColor.value.toUpperCase();
                    const loginBackground = loginBackgroundColor.value.toUpperCase();
                    const onPrimary = readableText(primary);
                    root.style.setProperty('--brand-primary', primary);
                    root.style.setProperty('--brand-on-primary', onPrimary);
                    root.style.setProperty('--brand-login-background', loginBackground);
                    workspaceLogo?.style.setProperty('--school-brand', primary);
                    workspaceLogo?.style.setProperty('--school-brand-ink', onPrimary);
                    headerSchoolLogo?.style.setProperty('--school-brand', primary);
                    headerSchoolLogo?.style.setProperty('--school-brand-ink', onPrimary);
                    writeStorage('larevion-branding', JSON.stringify({ primary, loginBackground, logo: logoData, background: loginBackgroundData }));
                    if (saveStatus) saveStatus.textContent = 'Saved in this browser';
                });

                try {
                    const savedBranding = JSON.parse(readStorage('larevion-branding') || 'null');
                    if (savedBranding) {
                        if (savedBranding.primary) primaryColor.value = savedBranding.primary;
                        if (savedBranding.loginBackground) loginBackgroundColor.value = savedBranding.loginBackground;
                        if (savedBranding.logo) setPreviewLogo(savedBranding.logo);
                        if (savedBranding.background) loginBackgroundData = savedBranding.background;
                        if (savedBranding.primary && accessiblePrimary(savedBranding.primary)) {
                            root.style.setProperty('--brand-primary', savedBranding.primary);
                            root.style.setProperty('--brand-on-primary', readableText(savedBranding.primary));
                        }
                        if (savedBranding.loginBackground) root.style.setProperty('--brand-login-background', savedBranding.loginBackground);
                        workspaceLogo?.style.setProperty('--school-brand', savedBranding.primary || primaryColor.value);
                        workspaceLogo?.style.setProperty('--school-brand-ink', readableText(savedBranding.primary || primaryColor.value));
                        headerSchoolLogo?.style.setProperty('--school-brand', savedBranding.primary || primaryColor.value);
                        headerSchoolLogo?.style.setProperty('--school-brand-ink', readableText(savedBranding.primary || primaryColor.value));
                    }
                } catch (error) {
                    // Use the defaults when browser storage is unavailable or malformed.
                }

                updateBrandingPreview();

                const headerMenus = [...document.querySelectorAll('[data-header-menu]')];
                const closeHeaderMenus = (except = null) => headerMenus.forEach((menu) => {
                    if (menu !== except) {
                        menu.classList.remove('is-open');
                        menu.querySelector('[data-menu-trigger]')?.setAttribute('aria-expanded', 'false');
                    }
                });
                headerMenus.forEach((menu) => {
                    const trigger = menu.querySelector('[data-menu-trigger]');
                    trigger?.addEventListener('click', (event) => {
                        event.stopPropagation();
                        const isOpen = menu.classList.toggle('is-open');
                        closeHeaderMenus(isOpen ? menu : null);
                        trigger.setAttribute('aria-expanded', String(isOpen));
                    });
                    menu.querySelectorAll('[data-select-value]').forEach((option) => option.addEventListener('click', () => {
                        const label = menu.querySelector('[data-menu-label]');
                        if (label) label.textContent = option.dataset.selectValue;
                        closeHeaderMenus();
                    }));
                });
                document.addEventListener('click', () => closeHeaderMenus());
                document.addEventListener('keydown', (event) => {
                    if (event.key === '/' && document.activeElement?.tagName !== 'INPUT' && document.activeElement?.tagName !== 'TEXTAREA') {
                        event.preventDefault();
                        globalSearch?.focus();
                    }
                });

                document.querySelectorAll('[data-submenu-toggle]').forEach((toggle) => toggle.addEventListener('click', () => {
                    const item = toggle.closest('[data-nav-item]');
                    const submenu = item?.querySelector('[data-submenu]');
                    const isOpen = submenu?.classList.toggle('is-open') || false;
                    item?.classList.toggle('is-expanded', isOpen);
                    toggle.setAttribute('aria-expanded', String(isOpen));
                }));
                sidebar?.querySelectorAll('[data-nav-link]').forEach((link) => link.addEventListener('click', () => {
                    sidebar.querySelectorAll('.side-link.active, .side-sub-link.active').forEach((activeLink) => activeLink.classList.remove('active'));
                    sidebar.querySelectorAll('[data-nav-item]').forEach((item) => item.classList.remove('is-active'));
                    link.classList.add('active');
                    link.closest('[data-nav-item]')?.classList.add('is-active');
                    setSidebar(false);
                }));

                const savedSidebar = readStorage('larevion-sidebar-collapsed');
                setCollapsed(savedSidebar === 'true', false);
                setTheme(root.dataset.theme || (systemTheme.matches ? 'dark' : 'light'), false);

                openButton?.addEventListener('click', () => setSidebar(true));
                closeButton?.addEventListener('click', () => setSidebar(false));
                overlay?.addEventListener('click', () => setSidebar(false));
                collapseButton?.addEventListener('click', () => setCollapsed(!body.classList.contains('sidebar-collapsed')));
                themeToggle?.addEventListener('click', () => setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark'));
                sidebar?.querySelectorAll('a').forEach((link) => {
                    link.addEventListener('click', () => setSidebar(false));
                });
                systemTheme.addEventListener('change', (event) => {
                    if (!readStorage('larevion-theme')) {
                        setTheme(event.matches ? 'dark' : 'light', false);
                    }
                });
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        setSidebar(false);
                    }
                });
            })();
        </script>
    </body>
</html>

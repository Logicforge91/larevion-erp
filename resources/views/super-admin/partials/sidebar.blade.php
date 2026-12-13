@php
    $activeSidebarKey = $activeSidebarKey ?? (request()->routeIs('super-admin.schools') ? 'schools' : (request()->route('module') ?: 'dashboard'));
    $sidebarUser = auth()->user();
    $sidebarName = $sidebarUser?->name ?: 'Signed out';
    $sidebarInitials = collect(explode(' ', $sidebarName))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    $sidebarGroups = app(\App\Support\PortalNavigation::class)->groups('platform_menu', request());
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
        <div class="workspace-logo"><svg class="icon icon-sm"><use href="#icon-shield"/></svg></div>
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
        @if ($support = collect($sidebarGroups)->pluck('items')->collapse()->firstWhere('key', 'support-tickets'))
        <a class="admin-help-card"  href="{{ $support['href'] }}">
            <span class="admin-help-card__icon"><svg class="icon icon-sm"><use href="#icon-question"/></svg></span>
            <span><strong>Need a hand?</strong><small>Open support workspace</small></span>
            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-arrow"/></svg>
        </a>
        @endif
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

@php
    $sidebarUser = auth()->user();
    $sidebarName = $sidebarUser?->name ?: 'Signed out';
    $sidebarRole = $sidebarUser?->role ? ucfirst(str_replace('_', ' ', $sidebarUser->role)) : 'School administrator';
    $sidebarInitials = collect(explode(' ', $sidebarName))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    $sidebarSchoolInitials = collect(explode(' ', $school->name))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    $sidebarLogo = $school->logo_path ? (str_starts_with($school->logo_path, 'http') ? $school->logo_path : asset('storage/'.$school->logo_path)) : null;
@endphp
<aside class="sidebar" id="schoolAdminSidebar">
    <div class="brand">
        <div class="brand-mark"><svg class="icon"><use href="#icon-school"/></svg></div>
        <div class="brand-name">larevion<span>erp</span></div>
        <button class="sidebar-collapse" id="schoolAdminCollapse" type="button" aria-label="Collapse sidebar" aria-expanded="true"><svg class="icon icon-sm"><use href="#icon-sidebar"/></svg></button>
        <button class="sidebar-close" id="schoolAdminClose" type="button" aria-label="Close navigation"><svg class="icon icon-sm"><use href="#icon-close"/></svg></button>
    </div>

    <button class="workspace-switcher" type="button" data-workspace-switcher aria-label="Switch school workspace">
        <div class="workspace-logo" style="--school-brand: #bfdbfe; --school-brand-ink: #1e3a8a;">@if($sidebarLogo)<img src="{{ $sidebarLogo }}" alt="{{ $school->name }} logo">@else{{ $sidebarSchoolInitials }}@endif</div>
        <div class="workspace-copy"><strong>{{ $school->name }}</strong><span>School Admin · {{ $school->branches_count }} branches</span></div>
        <svg class="icon icon-sm"><use href="#icon-chevron"/></svg>
    </button>

    <div class="sidebar-nav-scroll" aria-label="School Admin module navigation">
        @foreach ($sidebarGroups as $group)
            <div class="sidebar-group">
                <div class="sidebar-label">{{ $group['label'] }}</div>
                <nav class="side-nav" aria-label="{{ $group['label'] }} navigation">
                    @foreach ($group['items'] as $item)
                        @php($hasChildren = count($item['children'] ?? []) > 0)
                        @php($isActive = $item['key'] === $activeSidebarKey)
                        <div class="side-nav-item {{ $hasChildren ? 'has-submenu' : '' }} {{ $isActive ? 'is-active' : '' }}" data-nav-item data-nav-key="{{ $item['key'] }}">
                            <div class="side-link-row">
                                <a class="side-link {{ $isActive ? 'active' : '' }}" href="{{ $item['href'] }}" data-nav-link @if($isActive) aria-current="page" @endif>
                                    <svg class="icon"><use href="#icon-{{ $item['icon'] }}"/></svg>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                                @if ($hasChildren)
                                    <button class="submenu-toggle" type="button" data-submenu-toggle aria-controls="school-admin-submenu-{{ $item['key'] }}" aria-expanded="{{ $isActive ? 'true' : 'false' }}" aria-label="Toggle {{ $item['label'] }} submenu">
                                        <svg class="icon icon-sm"><use href="#icon-chevron"/></svg>
                                    </button>
                                @endif
                            </div>
                            @if ($hasChildren)
                                <div class="side-subnav {{ $isActive ? 'is-open' : '' }}" id="school-admin-submenu-{{ $item['key'] }}" data-submenu>
                                    @foreach ($item['children'] as $child)
                                        @php($isChildActive = parse_url($child['href'], PHP_URL_PATH) === request()->getPathInfo())
                                        <a class="side-sub-link {{ $isChildActive ? 'active' : '' }}" href="{{ $child['href'] }}" data-nav-link @if($isChildActive) aria-current="page" @endif><span class="side-sub-link__dot"></span><span>{{ $child['label'] }}</span></a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </nav>
            </div>
        @endforeach
    </div>

    <div class="sidebar-bottom">
        <div class="help-card"><div class="help-icon"><svg class="icon icon-sm"><use href="#icon-question"/></svg></div><strong>Need a hand?</strong><p>Open the school operations guide and help centre.</p><a href="{{ route('school-admin.dashboard', ['section' => 'help']) }}">Open help centre <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div>
        <div class="side-user"><div class="avatar">{{ $sidebarInitials }}</div><div class="side-user-copy"><strong>{{ $sidebarName }}</strong><span>{{ $sidebarRole }}</span></div><a href="{{ route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'profile']) }}" aria-label="Open profile settings"><svg class="icon icon-sm"><use href="#icon-settings"/></svg></a></div>
    </div>
</aside>

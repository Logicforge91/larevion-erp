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
                        <div class="side-nav-item {{ $item['hasChildren'] ? 'has-submenu' : '' }} {{ $item['isActive'] ? 'is-active' : '' }}" data-nav-item data-nav-key="{{ $item['key'] }}">
                            <div class="side-link-row">
                                <a class="side-link {{ $item['isActive'] ? 'active' : '' }}" href="{{ $item['href'] }}" data-nav-link @if($item['isActive']) aria-current="page" @endif>
                                    <svg class="icon"><use href="#icon-{{ $item['icon'] }}"/></svg>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                                @if ($item['hasChildren'])
                                    <button class="submenu-toggle" type="button" data-submenu-toggle aria-controls="school-admin-submenu-{{ $item['key'] }}" aria-expanded="{{ $item['isActive'] ? 'true' : 'false' }}" aria-label="Toggle {{ $item['label'] }} submenu">
                                        <svg class="icon icon-sm"><use href="#icon-chevron"/></svg>
                                    </button>
                                @endif
                            </div>
                            @if ($item['hasChildren'])
                                <div class="side-subnav {{ $item['isActive'] ? 'is-open' : '' }}" id="school-admin-submenu-{{ $item['key'] }}" data-submenu>
                                    @foreach ($item['children'] as $child)
                                        <a class="side-sub-link {{ $child['isActive'] ? 'active' : '' }}" href="{{ $child['href'] }}" data-nav-link @if($child['isActive']) aria-current="page" @endif><span class="side-sub-link__dot"></span><span>{{ $child['label'] }}</span></a>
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

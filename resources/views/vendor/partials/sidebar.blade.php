<aside class="sidebar vendor-sidebar" id="vendorSidebar">
    <div class="brand"><div class="brand-mark vendor-brand-mark"><svg class="icon"><use href="#icon-marketplace"/></svg></div><div class="brand-name">larevion<span>market</span></div><button class="sidebar-collapse" id="vendorCollapse" type="button" aria-label="Collapse sidebar" aria-expanded="true"><svg class="icon icon-sm"><use href="#icon-sidebar"/></svg></button><button class="sidebar-close" id="vendorClose" type="button" aria-label="Close navigation"><svg class="icon icon-sm"><use href="#icon-close"/></svg></button></div>
    <button class="workspace-switcher vendor-workspace-switcher" type="button" aria-label="Switch vendor workspace"><div class="workspace-logo">{{ $vendor['initials'] }}</div><div class="workspace-copy"><strong>{{ $vendor['name'] }}</strong><span>Vendor Portal · {{ $vendor['schools'] }} schools</span></div><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
    <div class="sidebar-nav-scroll" aria-label="Vendor Portal navigation">
        @foreach ($sidebarGroups as $group)
            <div class="sidebar-group"><div class="sidebar-label">{{ $group['label'] }}</div><nav class="side-nav" aria-label="{{ $group['label'] }} navigation">
                @foreach ($group['items'] as $item)
                    @php($hasChildren = count($item['children'] ?? []) > 0)
                    @php($isActive = $item['key'] === $activeSidebarKey)
                    <div class="side-nav-item {{ $hasChildren ? 'has-submenu' : '' }} {{ $isActive ? 'is-active' : '' }}" data-vendor-nav-item>
                        <div class="side-link-row"><a class="side-link {{ $isActive ? 'active' : '' }}" href="{{ $item['href'] }}" data-vendor-nav-link @if($isActive) aria-current="page" @endif><svg class="icon"><use href="#icon-{{ $item['icon'] }}"/></svg><span>{{ $item['label'] }}</span></a>@if($hasChildren)<button class="submenu-toggle" type="button" data-vendor-submenu-toggle aria-controls="vendor-submenu-{{ $item['key'] }}" aria-expanded="{{ $isActive ? 'true' : 'false' }}" aria-label="Toggle {{ $item['label'] }} submenu"><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>@endif</div>
                        @if($hasChildren)<div class="side-subnav {{ $isActive ? 'is-open' : '' }}" id="vendor-submenu-{{ $item['key'] }}" data-vendor-submenu>@foreach($item['children'] as $child)<a class="side-sub-link {{ $child['isActive'] ? 'active' : '' }}" href="{{ $child['href'] }}" data-vendor-nav-link><span class="side-sub-link__dot"></span><span>{{ $child['label'] }}</span></a>@endforeach</div>@endif
                    </div>
                @endforeach
            </nav></div>
        @endforeach
    </div>
    <div class="sidebar-bottom">@if ($support = collect($sidebarGroups)->pluck('items')->collapse()->pluck('children')->collapse()->firstWhere('screen', 'customer-support'))
        <div class="help-card"><div class="help-icon"><svg class="icon icon-sm"><use href="#icon-question"/></svg></div><strong>Need a hand?</strong><p>Open vendor guidance, fulfilment tips and marketplace support.</p><a href="{{ $support['href'] }}">Open support <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div>
        @endif
        <div class="side-user"><div class="avatar vendor-avatar">{{ $vendor['initials'] }}</div><div class="side-user-copy"><strong>{{ $vendor['name'] }}</strong><span>Vendor administrator</span></div><svg class="icon icon-sm"><use href="#icon-settings"/></svg></div></div>
</aside>

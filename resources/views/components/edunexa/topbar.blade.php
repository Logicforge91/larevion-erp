@props([
    'workspace' => null,
    'user' => null,
    'initials' => null,
    'quickActions' => [],
    'attention' => [],
    'showSearch' => true,
    'showThemeToggle' => true,
    'breadcrumbs' => [],
])

<?php
$workspace = $workspace ?? [];
$user = $user ?? [];
$quickActions = $quickActions ?? [];
$attention = $attention ?? [];
$breadcrumbs = $breadcrumbs ?? [];
?>

<header class="ex-topbar">
    <button class="ex-mobile-toggle" type="button" data-ex-mobile-toggle aria-expanded="false" aria-controls="exSidebar" aria-label="Open navigation">
        <svg class="icon" aria-hidden="true"><use href="#icon-menu"/></svg>
    </button>

    <nav class="ex-crumbs" aria-label="Breadcrumb">
        @if(count($breadcrumbs) > 0)
            @foreach($breadcrumbs as $index => $crumb)
                @if($index > 0)
                    <svg class="icon" aria-hidden="true"><use href="#icon-chevron-right"/></svg>
                @endif
                @if($crumb['href'] ?? null && !$loop->last)
                    <a href="{{ $crumb['href'] }}" class="ex-crumbs__link">{{ $crumb['label'] }}</a>
                @else
                    <strong aria-current="page">{{ $crumb['label'] }}</strong>
                @endif
            @endforeach
        @else
            <span class="ex-crumbs__root">EduNexa</span>
            <svg class="icon" aria-hidden="true"><use href="#icon-chevron-right"/></svg>
            <strong aria-current="page">{{ $workspace['label'] ?? 'Dashboard' }}</strong>
        @endif
    </nav>

    <span class="ex-topbar__spacer"></span>

    @if($showSearch)
        <label class="ex-search">
            <svg class="icon" aria-hidden="true"><use href="#icon-search"/></svg>
            <input type="search" data-ex-search placeholder="Search modules…" aria-label="Search workspace modules" autocomplete="off">
            <kbd>⌘K</kbd>
        </label>
    @endif

    @if(!empty($quickActions))
        <div class="ex-menu" data-ex-menu>
            <button class="ex-create-btn" type="button" data-ex-menu-toggle aria-expanded="false" aria-haspopup="menu">
                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-plus"/></svg><span>Create</span>
            </button>
            <div class="ex-menu-panel" data-ex-menu-panel role="menu" hidden>
                <div class="ex-menu-panel__head">Quick create <span>New</span></div>
                @foreach($quickActions as $action)
                    <a class="ex-menu-item" href="{{ $action['href'] }}" role="menuitem">
                        <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $action['icon'] }}"/></svg></span>
                        <span class="ex-menu-item__copy"><strong>{{ $action['label'] }}</strong><small>{{ $workspace['label'] }} quick action</small></span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="ex-menu" data-ex-menu>
        <button class="ex-icon-btn" type="button" data-ex-menu-toggle aria-expanded="false" aria-haspopup="menu" aria-label="Notifications">
            <svg class="icon" aria-hidden="true"><use href="#icon-bell"/></svg>
            @if(count($attention) > 0)<span class="ex-icon-btn__badge">{{ count($attention) }}</span>@endif
        </button>
        <div class="ex-menu-panel" data-ex-menu-panel role="menu" hidden>
            <div class="ex-menu-panel__head">Needs attention <span>{{ count($attention) }} open</span></div>
            @forelse($attention as $item)
                <a class="ex-menu-item" href="{{ $item['href'] }}" role="menuitem">
                    <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] }}"/></svg></span>
                    <span class="ex-menu-item__copy"><strong>{{ $item['title'] }}</strong><small>{{ $item['copy'] }}</small></span>
                </a>
            @empty
                <div class="ex-menu-empty">Nothing needs attention right now.<br>New alerts will appear here.</div>
            @endforelse
        </div>
    </div>

    @if($showThemeToggle)
        <button class="ex-icon-btn" type="button" data-theme-toggle aria-label="Toggle colour theme" aria-pressed="false">
            <span data-theme-icon aria-hidden="true">☾</span>
        </button>
    @endif

    @if($user)
        <div class="ex-menu" data-ex-menu>
            <button class="ex-user-btn" type="button" data-ex-menu-toggle aria-expanded="false" aria-haspopup="menu" aria-label="Account menu">
                <span class="ex-avatar" aria-hidden="true">{{ $initials }}</span>
                <span class="ex-user-btn__copy">
                    <strong>{{ $user->name }}</strong>
                    <span>{{ $workspace['short'] ?? $workspace['label'] ?? 'Workspace' }}</span>
                </span>
                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-chevron"/></svg>
            </button>
            <div class="ex-menu-panel" data-ex-menu-panel role="menu" hidden>
                <div class="ex-menu-panel__head">{{ $user->name }} <span>{{ $workspace['label'] }}</span></div>
                <a class="ex-menu-item" href="{{ route($workspace['legacy_home'] ?? 'dashboard', [], false) }}" role="menuitem">
                    <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-student"/></svg></span>
                    <span class="ex-menu-item__copy"><strong>My workspace</strong><small>Classic {{ $workspace['label'] }} home</small></span>
                </a>
                <a class="ex-menu-item" href="{{ route('password.request', [], false) }}" role="menuitem">
                    <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-settings"/></svg></span>
                    <span class="ex-menu-item__copy"><strong>Account security</strong><small>Password &amp; sign-in help</small></span>
                </a>
                <form method="POST" action="{{ route('account.logout', [], false) }}">
                    @csrf
                    <button class="ex-menu-item" type="submit" role="menuitem">
                        <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></span>
                        <span class="ex-menu-item__copy"><strong>Sign out</strong><small>End this session securely</small></span>
                    </button>
                </form>
            </div>
        </div>
    @endif
</header>

<header class="management-topbar admin-topbar">
    <div class="admin-topbar__leading">
        <button class="mobile-menu" id="superAdminOpen" type="button" data-ex-mobile-toggle aria-controls="appSidebar" aria-expanded="false" aria-label="Open navigation">
            <svg class="ui-icon" aria-hidden="true"><use href="#icon-menu"/></svg>
        </button>
        <div class="admin-topbar__context">
            <span class="admin-topbar__eyebrow">Platform administration</span>
            <strong>Control center</strong>
        </div>
    </div>

    <div class="management-topbar__actions admin-topbar__actions">
        <form class="admin-global-search" method="GET" action="{{ route('super-admin.schools') }}" role="search" data-admin-global-search-form>
            <svg class="ui-icon" aria-hidden="true"><use href="#icon-search"/></svg>
            <label class="sr-only" for="admin-global-search">Search schools</label>
            <input id="admin-global-search" type="search" name="search" value="{{ request('search') }}" placeholder="Search schools..." autocomplete="off" data-admin-global-search>
            <kbd>/</kbd>
        </form>
        <a class="admin-topbar__icon-button" href="{{ route('super-admin.module', ['module' => 'notifications']) }}" aria-label="Open notifications" title="Notifications">
            <svg class="ui-icon" aria-hidden="true"><use href="#icon-bell"/></svg>
            <span class="admin-topbar__notification-dot" aria-hidden="true"></span>
        </a>
        <button class="ui-button ui-button--icon admin-theme-button" type="button" data-theme-toggle aria-label="Toggle dark mode" title="Toggle dark mode">
            <span data-theme-icon aria-hidden="true">☾</span>
        </button>
        <details class="admin-profile-menu">
            <summary>
                @php
                    $headerUser = auth()->user();
                    $headerName = $headerUser?->name ?: 'Administrator';
                    $headerInitials = collect(explode(' ', $headerName))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: 'A';
                @endphp
                <span class="admin-profile-menu__avatar">{{ $headerInitials }}</span>
                <span class="admin-profile-menu__copy"><strong>{{ $headerName }}</strong><small>Super Admin</small></span>
                <svg class="ui-icon icon-sm" aria-hidden="true"><use href="#icon-chevron"/></svg>
            </summary>
            <div class="admin-profile-menu__panel">
                <div class="admin-profile-menu__identity"><span class="admin-profile-menu__avatar">{{ $headerInitials }}</span><span><strong>{{ $headerName }}</strong><small>{{ $headerUser?->email ?: 'Platform administrator' }}</small></span></div>
                <a href="{{ route('super-admin.module', ['module' => 'settings']) }}"><svg class="ui-icon icon-sm"><use href="#icon-settings"/></svg>System settings</a>
                <form method="POST" action="{{ route('account.logout') }}">
                    @csrf
                    <button type="submit"><svg class="ui-icon icon-sm"><use href="#icon-arrow"/></svg>Sign out</button>
                </form>
            </div>
        </details>
    </div>
</header>

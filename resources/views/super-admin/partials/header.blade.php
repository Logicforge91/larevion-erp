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
        <form class="admin-global-search" method="GET" action="{{ route('website.schools', ['workspace' => 'platform']) }}" role="search" data-admin-global-search-form data-global-search>
            <svg class="ui-icon" aria-hidden="true"><use href="#icon-search"/></svg>
            <label class="sr-only" for="admin-global-search">Search schools</label>
            <input id="admin-global-search" type="search" name="search" value="{{ request('search') }}" placeholder="Search platform records..." autocomplete="off" data-admin-global-search data-ex-search data-global-search-input data-global-search-url="{{ route('global.search', [], false) }}" aria-controls="admin-global-search-results" aria-expanded="false" aria-autocomplete="list" role="combobox">
            <input type="hidden" name="workspace" value="platform">
            <kbd>/</kbd>
            <div class="ex-global-search__results" id="admin-global-search-results" data-global-search-results role="listbox" aria-label="Platform search results" hidden></div>
        </form>
        <a class="admin-topbar__icon-button" href="{{ route('super-admin.module', ['module' => 'notifications']) }}" aria-label="Open notifications" title="Notifications">
            <svg class="ui-icon" aria-hidden="true"><use href="#icon-bell"/></svg>
            <span class="admin-topbar__notification-dot" aria-hidden="true"></span>
        </a>
        <div class="ex-menu" data-ex-menu>
            <button class="ex-icon-btn" type="button" data-ex-menu-toggle aria-expanded="false" aria-haspopup="menu" aria-label="Display preferences" title="Display preferences">
                <svg class="icon" aria-hidden="true"><use href="#icon-settings"/></svg>
            </button>
            <div class="ex-menu-panel ex-display-panel" data-ex-menu-panel role="menu" hidden>
                <div class="ex-menu-panel__head">Display <span>Preferences</span></div>
                <div class="ex-display-panel__row">
                    <span><strong>Density</strong><small>Spacing of tables and controls</small></span>
                    <span class="ex-display-toggle" role="group" aria-label="Density">
                        <button type="button" data-cc-density-btn="comfortable" aria-pressed="true">Comfortable</button>
                        <button type="button" data-cc-density-btn="compact" aria-pressed="false">Compact</button>
                    </span>
                </div>
                <div class="ex-display-panel__row">
                    <span><strong>Motion</strong><small>Animation across the workspace</small></span>
                    <span class="ex-display-toggle" role="group" aria-label="Motion">
                        <button type="button" data-cc-motion-btn="full" aria-pressed="true">Full</button>
                        <button type="button" data-cc-motion-btn="reduced" aria-pressed="false">Reduced</button>
                    </span>
                </div>
                <div class="ex-display-panel__row">
                    <span><strong>Theme</strong><small>Choose light, dark, or follow your device</small></span>
                    <span class="ex-display-toggle" role="group" aria-label="Colour theme">
                        <button type="button" data-theme-mode="light" aria-pressed="false">Light</button>
                        <button type="button" data-theme-mode="dark" aria-pressed="false">Dark</button>
                        <button type="button" data-theme-mode="system" aria-pressed="false">System</button>
                    </span>
                </div>
                <div class="ex-display-panel__row">
                    <span><strong>Command palette</strong><small>Jump to any module or action</small></span>
                    <kbd aria-hidden="true">⌘K</kbd>
                </div>
            </div>
        </div>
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
                <span class="admin-profile-menu__copy"><strong>{{ $headerName }}</strong><small>Platform Admin</small></span>
                <svg class="ui-icon icon-sm" aria-hidden="true"><use href="#icon-chevron"/></svg>
            </summary>
            <div class="admin-profile-menu__panel">
                <div class="admin-profile-menu__identity"><span class="admin-profile-menu__avatar">{{ $headerInitials }}</span><span><strong>{{ $headerName }}</strong><small>{{ $headerUser?->email ?: 'Platform administrator' }}</small></span></div>
                <a href="{{ route('super-admin.module', ['module' => 'settings']) }}"><svg class="ui-icon icon-sm"><use href="#icon-settings"/></svg>System settings</a>
                <form method="POST" action="{{ route('account.logout') }}" data-confirm="Sign out of your account?">
                    @csrf
                    <button type="submit"><svg class="ui-icon icon-sm"><use href="#icon-arrow"/></svg>Sign out</button>
                </form>
            </div>
        </details>
    </div>
</header>

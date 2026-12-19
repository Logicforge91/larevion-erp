@props([
    'workspace' => null,
    'user' => null,
    'initials' => null,
    'quickActions' => [],
    'attention' => [],
    'notifications' => [],
    'tasks' => [],
    'tenantOptions' => [],
    'selectedTenantId' => null,
    'schoolOptions' => [],
    'selectedSchoolId' => null,
    'showSearch' => true,
    'showThemeToggle' => true,
    'breadcrumbs' => [],
    'roleUx' => null,
    'schoolName' => null,
    'branchName' => null,
    'academicYearName' => null,
])

<?php
$workspace = $workspace ?? [];
$user = $user ?? [];
$quickActions = $quickActions ?? [];
$attention = $attention ?? [];
$notifications = $notifications ?? [];
$tasks = $tasks ?? [];
// BC: legacy callers pass only `attention` — treat it as notifications.
if ($notifications === [] && $tasks === [] && $attention !== []) {
    $notifications = collect($attention)->map(fn ($item) => [...$item, 'kind' => $item['kind'] ?? 'notification'])->all();
}
$feedCount = count($tasks) + count($notifications);
$breadcrumbs = $breadcrumbs ?? [];
$roleUx = $roleUx ?? [];
$createLabel = $roleUx['createLabel'] ?? 'Create';
$searchHint = $roleUx['searchHint'] ?? 'Search modules…';
$isPlatform = ($workspace['key'] ?? null) === 'platform' || ($roleUx['key'] ?? null) === 'platform';
$workspaceHome = \App\Support\WorkspaceRegistry::dashboardUrl(
    ($workspace['key'] ?? null) ?: (($workspace['role'] ?? null) === 'vendor' ? 'vendor' : null),
);
$contextParts = $isPlatform
    ? [$schoolName ?: 'All schools']
    : array_values(array_filter([$schoolName ?? null, $branchName ?? null, $academicYearName ?? null]));
?>

<header class="ex-topbar ex-topbar--neo">
    <div class="ex-topbar__start">
        <button class="ex-mobile-toggle" type="button" data-ex-mobile-toggle aria-expanded="false" aria-controls="appSidebar" aria-label="Open navigation">
            <svg class="icon" aria-hidden="true"><use href="#icon-menu"/></svg>
        </button>

        <div class="ex-topbar__identity">
            <span class="ex-topbar__eyebrow">Multi-tenant operations</span>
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
        </div>
    </div>

    <div class="ex-topbar__controls">

    @if (! empty($roleUx['label']))
        <span class="ex-role-pill ex-role-pill--neo" title="{{ $roleUx['label'] }} workspace{{ $contextParts ? ' · '.implode(' · ', $contextParts) : '' }}">
            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $roleUx['icon'] ?? 'grid' }}"/></svg>
            <span>{{ $roleUx['short'] ?? $roleUx['label'] }}</span>
            @if ($contextParts)<small>{{ $contextParts[0] }}</small>@endif
        </span>
    @endif

    <x-tenant-switcher
        :tenant-options="$tenantOptions"
        :selected-tenant-id="$selectedTenantId"
        :school-options="$schoolOptions"
        :selected-school-id="$selectedSchoolId"
    />

    @if($showSearch)
        <div class="ex-global-search" data-global-search>
            <label class="ex-search">
                <svg class="icon" aria-hidden="true"><use href="#icon-search"/></svg>
                <input type="search" data-ex-search data-global-search-input data-global-search-url="{{ route('global.search', [], false) }}" placeholder="{{ $searchHint }}" aria-label="Search workspace modules and records" aria-controls="ex-global-search-results" aria-expanded="false" aria-autocomplete="list" role="combobox" autocomplete="off">
                <kbd>⌘K</kbd>
            </label>
            <div class="ex-global-search__results" id="ex-global-search-results" data-global-search-results role="listbox" aria-label="Search results" hidden></div>
        </div>
    @endif

    @if(!empty($quickActions))
        <div class="ex-menu" data-ex-menu>
            <button class="ex-create-btn" type="button" data-ex-menu-toggle data-ex-create-btn aria-expanded="false" aria-haspopup="menu" aria-label="{{ $createLabel }} menu">
                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-plus"/></svg><span>{{ $createLabel }}</span>
            </button>
            <div class="ex-menu-panel" data-ex-menu-panel role="menu" hidden>
                <div class="ex-menu-panel__head">{{ $createLabel }} <span>Quick actions</span></div>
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
        <button class="ex-icon-btn" type="button" data-ex-menu-toggle aria-expanded="false" aria-haspopup="menu" aria-label="Tasks and notifications">
            <svg class="icon" aria-hidden="true"><use href="#icon-bell"/></svg>
            <span class="ex-icon-btn__badge" data-realtime-notification-badge @if($feedCount === 0) hidden @endif>{{ $feedCount }}</span>
        </button>
        <div class="ex-menu-panel" data-ex-menu-panel role="menu" hidden>
            <div class="ex-menu-panel__head">Tasks &amp; notifications <span data-realtime-feed-count data-realtime-base="{{ $feedCount }}">{{ $feedCount }} open</span></div>
            @if (count($tasks) > 0)
                <div class="ex-menu-panel__group">Tasks</div>
                @foreach($tasks as $item)
                    <a class="ex-menu-item" href="{{ $item['href'] ?? '#' }}" role="menuitem">
                        <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] ?? 'check' }}"/></svg></span>
                        <span class="ex-menu-item__copy"><strong>{{ $item['title'] }}</strong><small>{{ $item['copy'] ?? '' }}</small></span>
                    </a>
                @endforeach
            @endif
            @if (count($notifications) > 0)
                <div class="ex-menu-panel__group">Notifications</div>
                @foreach($notifications as $item)
                    <a class="ex-menu-item" href="{{ $item['href'] ?? '#' }}" role="menuitem">
                        <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] ?? 'bell' }}"/></svg></span>
                        <span class="ex-menu-item__copy"><strong>{{ $item['title'] }}</strong><small>{{ $item['copy'] ?? '' }}</small></span>
                    </a>
                @endforeach
            @endif
            @if ($feedCount === 0)
                <div class="ex-menu-empty">Nothing needs attention right now.<br>New alerts will appear here.</div>
            @endif
            <div class="ex-realtime-queue" data-realtime-queue hidden aria-live="polite"></div>
            <a class="ex-menu-item ex-menu-item--footer" href="{{ route('account.notifications', [], false) }}" role="menuitem">
                <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-bell"/></svg></span>
                <span class="ex-menu-item__copy"><strong>View notification center</strong><small>Review and mark alerts as read</small></span>
            </a>
        </div>
    </div>

    <div class="ex-menu" data-ex-menu data-background-tasks>
        <button class="ex-icon-btn" type="button" data-ex-menu-toggle data-background-tasks-toggle aria-expanded="false" aria-haspopup="menu" aria-label="Background tasks" title="Background tasks">
            <svg class="icon" aria-hidden="true"><use href="#icon-chart"/></svg>
            <span class="ex-icon-btn__badge" data-background-task-count hidden>0</span>
        </button>
        <div class="ex-menu-panel ex-background-tasks-panel" data-ex-menu-panel data-background-tasks-panel role="menu" hidden>
            <div class="ex-menu-panel__head">Background tasks <span data-background-task-summary>Ready</span></div>
            <div data-background-task-list>
                <x-ui.loading-state label="Loading background tasks" message="Checking queued work…" rows="2" />
            </div>
        </div>
    </div>

    <div class="ex-menu" data-ex-menu>
        <button class="ex-icon-btn ex-topbar__display-btn" type="button" data-ex-menu-toggle aria-expanded="false" aria-haspopup="menu" aria-label="Display preferences" title="Display preferences">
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
                <span><strong>Personal layout</strong><small>Recently used destinations and saved views</small></span>
                <button class="ui-button ui-button--quiet ui-button--sm" type="button" data-cc-reset-layout>Reset</button>
            </div>
            <div class="ex-display-panel__row">
                <span><strong>Navigation</strong><small>Pin favorites or hide unused modules</small></span>
                <button class="ui-button ui-button--quiet ui-button--sm" type="button" data-nav-customize>Customize</button>
            </div>
            <div class="ex-display-panel__row">
                <span><strong>Command palette</strong><small>Jump to any module or action</small></span>
                <kbd aria-hidden="true">⌘K</kbd>
            </div>
        </div>
    </div>

    @if($showThemeToggle)
        <button class="ex-icon-btn" type="button" data-theme-toggle aria-label="Toggle colour theme" aria-pressed="false">
            <span data-theme-icon aria-hidden="true">☾</span>
        </button>
    @endif

    <button class="ex-icon-btn ex-topbar__shortcuts-btn" type="button" data-cc-shortcuts-trigger aria-label="Keyboard shortcuts (Shift+?)" title="Keyboard shortcuts (Shift+?)">
        <svg class="icon" aria-hidden="true"><use href="#icon-question"/></svg>
    </button>

    @if($user)
        <div class="ex-menu" data-ex-menu>
            <button class="ex-user-btn" type="button" data-ex-menu-toggle aria-expanded="false" aria-haspopup="menu" aria-label="Account menu">
                <span class="ex-avatar" aria-hidden="true">{{ $initials }}</span>
                <span class="ex-user-btn__copy">
                    <strong>{{ $user->name }}</strong>
                    <span>{{ $roleUx['short'] ?? $workspace['short'] ?? $workspace['label'] ?? 'Workspace' }}</span>
                </span>
                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-chevron"/></svg>
            </button>
            <div class="ex-menu-panel" data-ex-menu-panel role="menu" hidden>
                <div class="ex-menu-panel__head">{{ $user->name }} <span>{{ $workspace['label'] }}</span></div>
                <a class="ex-menu-item" href="{{ $workspaceHome }}" role="menuitem">
                    <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-student"/></svg></span>
                    <span class="ex-menu-item__copy"><strong>My workspace</strong><small>Open {{ $workspace['label'] }} home</small></span>
                </a>
                <a class="ex-menu-item" href="{{ route('account.security', [], false) }}" role="menuitem">
                    <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-settings"/></svg></span>
                    <span class="ex-menu-item__copy"><strong>Account security</strong><small>Password &amp; sign-in help</small></span>
                </a>
                <form method="POST" action="{{ route('account.logout', [], false) }}" data-confirm="Sign out of your account?">
                    @csrf
                    <button class="ex-menu-item" type="submit" role="menuitem">
                        <span class="ex-menu-item__icon"><svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></span>
                        <span class="ex-menu-item__copy"><strong>Sign out</strong><small>End this session securely</small></span>
                    </button>
                </form>
            </div>
        </div>
    @endif
    </div>
</header>

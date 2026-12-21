@props([
    'id' => 'appSidebar',
    'brandName' => 'Edu',
    'brandAccent' => 'Nexa',
    'brandDescriptor' => 'School ERP',
    'brandMark' => null,
    'brandIcon' => null,
    'brandLogo' => null,
    'brandHref' => null,
    'workspace' => null,
    'workspaceKey' => null,
    'workspaces' => [],
    'nav' => [],
    'groups' => [],
    'activeKey' => null,
    'badges' => [],
    'user' => null,
    'userName' => null,
    'userRoleLabel' => null,
    'userInitials' => null,
    'initials' => null,
    'userHref' => null,
    'showUser' => true,
    'showLogout' => false,
    'ariaLabel' => null,
    'collapsed' => false,
    'roleUx' => null,
    'schoolName' => null,
    'branchName' => null,
    'academicYearName' => null,
])

{{--
    The single application sidebar for every portal (EduNexa workspaces,
    super-admin, vendor, marketplace). Menus arrive permission-filtered
    from MenuService (role assignments + DB permissions only); this blade
    only normalizes the two nav shapes (grouped portal menus and the flat
    sectioned workspace nav) and renders the shared ex-* design.
    Behaviour (collapse, mobile drawer, dropdowns, and global search) lives in
    resources/js/edunexa.js, which every page using this component loads.
--}}

@php
    $brandHref ??= \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser();
    $brandMark ??= $brandIcon ? null : strtoupper(substr($brandName ?: 'E', 0, 1));

    $renderGroups = collect($groups)
        ->filter(fn ($group) => ! empty($group['items'] ?? []))
        ->values();

    $user ??= auth()->user();

    if ($renderGroups->isEmpty() && ! empty($nav)) {
        $items = collect($nav);
        $ungrouped = $items->filter(fn ($item) => empty($item['section'] ?? null));
        if ($ungrouped->isNotEmpty()) {
            $renderGroups->push(['label' => 'Workspace', 'items' => $ungrouped->values()->all()]);
        }
        foreach ($items->filter(fn ($item) => ! empty($item['section'] ?? null))->groupBy('section') as $label => $members) {
            $renderGroups->push(['label' => $label, 'items' => $members->values()->all()]);
        }
    }

    $itemIsActive = function (array $item) use ($activeKey): bool {
        if ($item['isActive'] ?? false) {
            return true;
        }

        return $activeKey !== null && in_array($activeKey, [$item['key'] ?? null, $item['screen'] ?? null], true);
    };

    $itemBadge = function (array $item) use ($badges) {
        foreach ([$item['screen'] ?? null, $item['key'] ?? null] as $badgeKey) {
            if ($badgeKey !== null && ! empty($badges[$badgeKey] ?? null)) {
                return $badges[$badgeKey];
            }
        }

        return $item['badge'] ?? null;
    };

    $navigationPreference = is_array(data_get($user?->preferences, 'navigation.'.($workspaceKey ?: 'workspace'))) ? data_get($user?->preferences, 'navigation.'.($workspaceKey ?: 'workspace')) : [];
    $pinnedNavigation = array_values(array_filter($navigationPreference['pinned'] ?? [], 'is_string'));
    $hiddenNavigation = array_values(array_filter($navigationPreference['hidden'] ?? [], 'is_string'));

    $navigationKey = static fn (array $item): string => (string) ($item['key'] ?? $item['screen'] ?? $item['href'] ?? $item['label'] ?? '');

    $navigationIsHidden = function (array $item) use ($navigationKey, $hiddenNavigation, $itemIsActive): bool {
        return in_array($navigationKey($item), $hiddenNavigation, true) && ! $itemIsActive($item);
    };

    $pinnedItems = $renderGroups
        ->flatMap(function (array $group) use ($navigationKey, $pinnedNavigation): array {
            return collect($group['items'] ?? [])->flatMap(function (array $item) use ($navigationKey, $pinnedNavigation): array {
                $items = ! empty($item['children']) ? $item['children'] : [$item];

                return collect($items)
                    ->filter(fn (array $child): bool => in_array($navigationKey($child), $pinnedNavigation, true))
                    ->map(fn (array $child): array => [...$child, 'isPinned' => true])
                    ->all();
            })->all();
        })
        ->unique(fn (array $item): string => $navigationKey($item))
        ->values();

    if ($pinnedItems->isNotEmpty()) {
        $renderGroups = collect([['label' => 'Pinned', 'items' => $pinnedItems->all()]])->merge($renderGroups);
    }

    $userName ??= $user?->name;
    $userRoleLabel ??= $workspace['short'] ?? $workspace['label'] ?? ($user?->role ? ucfirst(str_replace('_', ' ', $user->role)) : null);
    $resolvedInitials = $initials ?? $userInitials ?? ($userName
        ? collect(explode(' ', $userName))->filter()->map(fn ($part) => strtoupper($part[0] ?? ''))->take(2)->implode('')
        : null);
    $userHref ??= $workspace['home_route'] ?? 'dashboard';
    $userHomeParams = match ($userHref) {
        'dashboard' => filled($workspaceKey) ? ['workspace' => $workspaceKey] : [],
        'vendor.dashboard' => ['workspace' => 'vendor'],
        default => [],
    };
@endphp

<aside class="ex-sidebar ex-sidebar--neo" id="{{ $id }}" style="--ex-role-accent: {{ $roleUx['accent'] ?? $workspace['accent'] ?? '#174B80' }}; --ex-role-accent2: {{ $roleUx['accent2'] ?? '#0E827B' }}" aria-label="{{ $ariaLabel ?? (($workspace['label'] ?? 'Workspace').' navigation') }}">
    <a class="ex-brand" href="{{ $brandHref }}" aria-label="{{ $brandName.$brandAccent }} home">
        @if ($brandLogo)
            <img class="ex-brand-mark ex-brand-mark--school" src="{{ $brandLogo }}" alt="" width="38" height="38" decoding="async">
        @else
            <img class="ex-brand-mark" src="{{ asset('favicon.svg') }}" alt="" width="38" height="38">
        @endif
        <span class="ex-brand-copy">
            <strong>{{ $brandName }}@if ($brandAccent)<em>{{ $brandAccent }}</em>@endif</strong>
            @if ($brandDescriptor)<span>{{ $brandDescriptor }}</span>@endif
            <small class="ex-brand-meta"><i aria-hidden="true"></i> Multi-vendor school ERP</small>
        </span>
    </a>

    <button class="ex-collapse" type="button" data-ex-collapse aria-expanded="{{ ! $collapsed ? 'true' : 'false' }}" aria-label="{{ $collapsed ? 'Expand' : 'Collapse' }} sidebar" title="{{ $collapsed ? 'Expand sidebar' : 'Collapse sidebar' }}">
        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-sidebar"/></svg>
    </button>
    <button class="ex-sidebar-close" type="button" data-ex-sidebar-close aria-label="Close navigation">
        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-close"/></svg>
    </button>

    <nav class="ex-nav" aria-label="Workspace modules" data-nav-workspace="{{ $workspaceKey ?: 'workspace' }}" data-nav-pinned='@json($pinnedNavigation)' data-nav-hidden='@json($hiddenNavigation)'>
        @foreach ($renderGroups as $groupIndex => $group)
            <div class="ex-nav__section" data-section-index="{{ $groupIndex }}" data-section-key="{{ $group['label'] ?? 'section-'.$groupIndex }}">
                @if (! empty($group['label']))
                    <button class="ex-nav__label ex-nav__label--clickable" type="button" data-ex-section-toggle aria-expanded="true" aria-controls="ex-nav-section-{{ $groupIndex }}" title="Collapse/expand section">
                        <span>{{ $group['label'] }}</span>
                        <svg class="icon icon-xs" aria-hidden="true"><use href="#icon-chevron"/></svg>
                    </button>
                @endif
                <div id="ex-nav-section-{{ $groupIndex }}" class="ex-nav__section-content" role="region" aria-label="{{ $group['label'] ?? 'Section' }} items">
                    @foreach ($group['items'] as $item)
                        @php($isActive = $itemIsActive($item))
                        @if (! empty($item['children']))
                            @php($parentOpen = $isActive || collect($item['children'])->contains(fn ($child) => $itemIsActive($child)))
                            <div class="ex-nav__item ex-nav__item--has-children {{ $parentOpen ? 'is-active-parent' : '' }}" data-ex-menu>
                                <button class="ex-nav-link ex-nav-link--parent" type="button" data-ex-menu-toggle aria-expanded="{{ $parentOpen ? 'true' : 'false' }}" aria-haspopup="menu" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}">
                                    <span class="ex-nav-link__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] ?? 'grid' }}"/></svg></span>
                                    <span class="ex-nav-link__label">{{ $item['label'] }}</span>
                                    <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-chevron"/></svg>
                                </button>
                                <div class="ex-nav__children" data-ex-menu-panel role="menu" @if (! $parentOpen) hidden @endif>
                                    @foreach ($item['children'] as $child)
                                        @php($childActive = $itemIsActive($child))
                                        <a class="ex-nav-link ex-nav-link--child {{ $childActive ? 'is-active' : '' }}" href="{{ $child['href'] ?? '#' }}" {{ $childActive ? 'aria-current="page"' : '' }} aria-label="{{ $child['label'] }}" title="{{ $child['label'] }}" data-ex-nav-link data-nav-key="{{ $navigationKey($child) }}" @if ($navigationIsHidden($child)) hidden @endif role="menuitem">
                                            <span class="ex-nav-link__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $child['icon'] ?? 'grid' }}"/></svg></span>
                                            <span class="ex-nav-link__label">{{ $child['label'] }}</span>
                                            @if ($badge = $itemBadge($child))<b class="ex-nav-link__badge">{{ $badge }}</b>@endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a class="ex-nav-link {{ $isActive ? 'is-active' : '' }}" href="{{ $item['href'] ?? '#' }}" {{ $isActive ? 'aria-current="page"' : '' }} aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}" data-ex-nav-link data-nav-key="{{ $navigationKey($item) }}" @if ($navigationIsHidden($item)) hidden @endif>
                                <span class="ex-nav-link__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] ?? 'grid' }}"/></svg></span>
                                <span class="ex-nav-link__label">{{ $item['label'] }}</span>
                                @if ($badge = $itemBadge($item))<b class="ex-nav-link__badge">{{ $badge }}</b>@endif
                                @if (! empty($item['primary']))<span class="ex-nav-link__key" title="Primary module for this workspace" aria-label="Primary module">★ Key</span>@endif
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    @if ($showUser && ($userName || $user))
        <div class="ex-sidebar__footer">
            <a class="ex-sidebar__account" href="{{ $brandHref }}" aria-label="Open {{ $userName ?? $user?->name ?? 'workspace' }} workspace">
                <span class="ex-sidebar__avatar" aria-hidden="true">{{ $resolvedInitials ?: 'U' }}</span>
                <span class="ex-sidebar__account-copy">
                    <strong>{{ $userName ?? $user?->name ?? 'Workspace user' }}</strong>
                    <small>{{ $userRoleLabel ?? 'Workspace account' }}</small>
                </span>
                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-arrow"/></svg>
            </a>
            @if ($showLogout)
                <form method="POST" action="{{ route('account.logout', [], false) }}" data-confirm="Sign out of your account?">
                    @csrf
                    <button class="ex-sidebar__logout" type="submit">Sign out</button>
                </form>
            @endif
        </div>
    @endif

</aside>

<div class="ex-scrim" data-ex-scrim></div>

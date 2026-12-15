@props([
    'id' => 'appSidebar',
    'brandName' => 'Edu',
    'brandAccent' => 'Nexa',
    'brandDescriptor' => 'School ERP',
    'brandMark' => null,
    'brandIcon' => null,
    'brandHref' => null,
    'workspace' => null,
    'workspaceKey' => null,
    'workspaces' => [],
    'nav' => [],
    'groups' => [],
    'activeKey' => null,
    'badges' => [],
    'contextLabel' => null,
    'contextTitle' => null,
    'contextSubtitle' => null,
    'school' => null,
    'branchName' => null,
    'academicYearName' => null,
    'user' => null,
    'userName' => null,
    'userRoleLabel' => null,
    'userInitials' => null,
    'initials' => null,
    'userHref' => null,
    'showUser' => true,
    'showLogout' => false,
    'support' => null,
    'ariaLabel' => null,
    'collapsed' => false,
])

{{--
    The single application sidebar for every portal (EduNexa workspaces,
    super-admin, vendor, marketplace). Menus arrive permission-filtered
    from MenuService (role assignments + DB permissions only); this blade
    only normalizes the two nav shapes (grouped portal menus and the flat
    sectioned workspace nav) and renders the shared ex-* design.
    Behaviour (collapse, mobile drawer, dropdowns, search) lives in
    resources/js/edunexa.js, which every page using this component loads.
--}}

@php
    $brandHref ??= route('dashboard', [], false);
    $brandMark ??= $brandIcon ? null : strtoupper(substr($brandName ?: 'E', 0, 1));

    $renderGroups = collect($groups)
        ->filter(fn ($group) => ! empty($group['items'] ?? []))
        ->values();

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

    if ($contextTitle === null && $school !== null) {
        $contextLabel ??= 'Context';
        $contextTitle = $school->exists ? $school->name : 'Platform-wide';
        $contextSubtitle ??= ($branchName ?? 'All branches').' · '.($academicYearName ?? 'No academic year configured');
    }

    $user ??= auth()->user();
    $userName ??= $user?->name;
    $userRoleLabel ??= $workspace['short'] ?? $workspace['label'] ?? ($user?->role ? ucfirst(str_replace('_', ' ', $user->role)) : null);
    $resolvedInitials = $initials ?? $userInitials ?? ($userName
        ? collect(explode(' ', $userName))->filter()->map(fn ($part) => strtoupper($part[0] ?? ''))->take(2)->implode('')
        : null);
    $userHref ??= $workspace['home_route'] ?? 'dashboard';
@endphp

<aside class="ex-sidebar" id="{{ $id }}" aria-label="{{ $ariaLabel ?? (($workspace['label'] ?? 'Workspace').' navigation') }}">
    <a class="ex-brand" href="{{ $brandHref }}" aria-label="{{ $brandName.$brandAccent }} home">
        @if ($brandIcon)
            <span class="ex-brand-mark" aria-hidden="true"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $brandIcon }}"/></svg></span>
        @else
            <span class="ex-brand-mark" aria-hidden="true">{{ $brandMark }}</span>
        @endif
        <span class="ex-brand-copy">
            <strong>{{ $brandName }}@if ($brandAccent)<em>{{ $brandAccent }}</em>@endif</strong>
            @if ($brandDescriptor)<span>{{ $brandDescriptor }}</span>@endif
        </span>
    </a>

    <button class="ex-collapse" type="button" data-ex-collapse aria-expanded="{{ ! $collapsed ? 'true' : 'false' }}" aria-label="{{ $collapsed ? 'Expand' : 'Collapse' }} sidebar" title="{{ $collapsed ? 'Expand sidebar' : 'Collapse sidebar' }}">
        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-sidebar"/></svg>
    </button>
    <button class="ex-sidebar-close" type="button" data-ex-sidebar-close aria-label="Close navigation">
        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-close"/></svg>
    </button>

    @if (! empty($workspaces))
        <div class="ex-workspace-switcher ex-menu" data-ex-menu>
            <button class="ex-ws-button" type="button" data-ex-menu-toggle aria-expanded="false" aria-haspopup="menu" aria-label="Switch workspace (current: {{ $workspace['label'] ?? 'Workspace' }})" title="{{ $workspace['label'] ?? 'Workspace' }} workspace">
                <span class="ex-ws-icon" style="--ex-accent: {{ $workspace['accent'] ?? '#174B80' }}">
                    <svg class="icon" aria-hidden="true"><use href="#icon-{{ $workspace['icon'] ?? 'grid' }}"/></svg>
                </span>
                <span class="ex-ws-copy">
                    <small>Workspace</small>
                    <strong>{{ $workspace['label'] ?? 'Workspace' }}</strong>
                </span>
                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-chevron"/></svg>
            </button>
            <div class="ex-ws-menu" data-ex-menu-panel role="menu" hidden>
                <div class="ex-ws-menu__head">EduNexa workspaces · {{ count($workspaces) }} roles</div>
                @foreach ($workspaces as $wsKey => $ws)
                    @if ($wsKey === $workspaceKey)
                        <a class="ex-ws-option is-current" href="{{ route('dashboard.workspace', ['workspace' => $wsKey], false) }}" role="menuitem" aria-current="page">
                            <span class="ex-ws-icon" style="--ex-accent: {{ $ws['accent'] }}"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $ws['icon'] }}"/></svg></span>
                            <span class="ex-ws-option__copy"><strong>{{ $ws['label'] }}</strong><small>{{ $ws['tagline'] }}</small></span>
                            <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-check"/></svg>
                        </a>
                    @else
                        <a class="ex-ws-option is-locked" href="{{ route('login', ['module' => $wsKey], false) }}" role="menuitem" title="Sign in with a {{ $ws['label'] }} account to open this workspace">
                            <span class="ex-ws-icon" style="--ex-accent: {{ $ws['accent'] }}"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $ws['icon'] }}"/></svg></span>
                            <span class="ex-ws-option__copy"><strong>{{ $ws['label'] }}</strong><small>{{ $ws['tagline'] }}</small></span>
                            <span class="ex-ws-lock">Sign in</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    <nav class="ex-nav" aria-label="Workspace modules">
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
                            <div class="ex-nav__item ex-nav__item--has-children {{ collect($item['children'])->contains(fn ($child) => $itemIsActive($child)) ? 'is-active-parent' : '' }}" data-ex-menu>
                                <button class="ex-nav-link ex-nav-link--parent" type="button" data-ex-menu-toggle aria-expanded="{{ $isActive ? 'true' : 'false' }}" aria-haspopup="menu" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}">
                                    <svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] ?? 'grid' }}"/></svg>
                                    <span>{{ $item['label'] }}</span>
                                    <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-chevron"/></svg>
                                </button>
                                <div class="ex-nav__children" data-ex-menu-panel role="menu" @if (! $isActive) hidden @endif>
                                    @foreach ($item['children'] as $child)
                                        @php($childActive = $itemIsActive($child))
                                        <a class="ex-nav-link ex-nav-link--child {{ $childActive ? 'is-active' : '' }}" href="{{ $child['href'] ?? '#' }}" {{ $childActive ? 'aria-current="page"' : '' }} aria-label="{{ $child['label'] }}" title="{{ $child['label'] }}" data-ex-nav-link role="menuitem">
                                            <svg class="icon" aria-hidden="true"><use href="#icon-{{ $child['icon'] ?? 'grid' }}"/></svg>
                                            <span>{{ $child['label'] }}</span>
                                            @if ($badge = $itemBadge($child))<b class="ex-nav-link__badge">{{ $badge }}</b>@endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a class="ex-nav-link {{ $isActive ? 'is-active' : '' }}" href="{{ $item['href'] ?? '#' }}" {{ $isActive ? 'aria-current="page"' : '' }} aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}" data-ex-nav-link>
                                <svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] ?? 'grid' }}"/></svg>
                                <span>{{ $item['label'] }}</span>
                                @if ($badge = $itemBadge($item))<b class="ex-nav-link__badge">{{ $badge }}</b>@endif
                                @if (! empty($item['primary']))<span class="ex-nav-link__star" aria-label="Primary action">★</span>@endif
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    @if ($contextTitle !== null)
        <div class="ex-context-card">
            @if ($contextLabel)<small>{{ $contextLabel }}</small>@endif
            <strong>{{ $contextTitle }}</strong>
            @if ($contextSubtitle)<span>{{ $contextSubtitle }}</span>@endif
        </div>
    @endif

    @if ($support)
        <div class="ex-help-card">
            <span class="ex-help-card__icon" aria-hidden="true"><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-question"/></svg></span>
            <span class="ex-help-card__copy">
                <strong>{{ $support['title'] ?? 'Need a hand?' }}</strong>
                @if (! empty($support['copy']))<small>{{ $support['copy'] }}</small>@endif
            </span>
            <a class="ex-help-card__link" href="{{ $support['href'] ?? '#' }}">{{ $support['label'] ?? 'Open support' }} <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-arrow"/></svg></a>
        </div>
    @endif

    @if ($showUser && $userName)
        <div class="ex-side-user">
            <a class="ex-side-user__link" href="{{ route($userHref, [], false) }}" style="text-decoration:none">
                <span class="ex-avatar" aria-hidden="true">{{ $resolvedInitials ?: '—' }}</span>
                <span class="ex-side-user__copy">
                    <strong>{{ $userName }}</strong>
                    @if ($userRoleLabel)<span>{{ $userRoleLabel }}</span>@endif
                </span>
            </a>
            @if ($showLogout)
                <form method="POST" action="{{ route('account.logout') }}" data-confirm="Sign out of your account?" data-confirm-action="Sign out">
                    @csrf
                    <button class="ex-side-user__logout" type="submit" aria-label="Sign out" title="Sign out"><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-arrow"/></svg></button>
                </form>
            @endif
        </div>
    @endif
</aside>

<div class="ex-scrim" data-ex-scrim></div>

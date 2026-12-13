@props([
    'workspace' => null,
    'workspaceKey' => null,
    'workspaces' => [],
    'nav' => [],
    'activeRoute' => null,
    'collapsed' => false,
    'onCollapse' => null,
    'onWorkspaceChange' => null,
])

<?php
$workspace = $workspace ?? [];
$workspaceKey = $workspaceKey ?? ($workspace['key'] ?? 'platform');
$nav = $nav ?? [];
$workspaces = $workspaces ?? [];
?>

<aside class="ex-sidebar {{ $collapsed ? 'ex-sidebar-collapsed' : '' }}" id="exSidebar" aria-label="{{ $workspace['label'] ?? 'Workspace' }} navigation">
    <a class="ex-brand" href="{{ route('dashboard', [], false) }}" aria-label="EduNexa dashboard home">
        <span class="ex-brand-mark" aria-hidden="true">E</span>
        <span class="ex-brand-copy">
            <strong>Edu<em>Nexa</em></strong>
            <span>School ERP</span>
        </span>
    </a>

    <button class="ex-collapse" type="button" data-ex-collapse aria-expanded="{{ !$collapsed ? 'true' : 'false' }}" aria-label="{{ $collapsed ? 'Expand' : 'Collapse' }} sidebar" title="{{ $collapsed ? 'Expand sidebar' : 'Collapse sidebar' }}">
        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-sidebar"/></svg>
    </button>

    {{-- Workspace Switcher --}}
    <div class="ex-workspace-switcher ex-menu" data-ex-menu>
        <button class="ex-ws-button" type="button" data-ex-menu-toggle aria-expanded="false" aria-haspopup="menu" title="{{ $workspace['label'] ?? 'Workspace' }} workspace">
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
            <div class="ex-ws-menu__head">EduNexa workspaces · 11 roles</div>
            @foreach($workspaces as $wsKey => $ws)
                @if($wsKey === $workspaceKey)
                    <a class="ex-ws-option is-current" href="{{ route('dashboard.workspace', ['workspace' => $wsKey], false) }}" role="menuitem" aria-current="page">
                        <span class="ex-ws-icon" style="--ex-accent: {{ $ws['accent'] }}"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $ws['icon'] }}"/></svg></span>
                        <span class="ex-ws-option__copy"><strong>{{ $ws['label'] }}</strong><small>{{ $ws['tagline'] }}</small></span>
                        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-check"/></svg>
                    </a>
                @else
                    <a class="ex-ws-option is-locked" href="{{ route($ws['legacy_login'], [], false) }}" role="menuitem" title="Sign in with a {{ $ws['label'] }} account to open this workspace">
                        <span class="ex-ws-icon" style="--ex-accent: {{ $ws['accent'] }}"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $ws['icon'] }}"/></svg></span>
                        <span class="ex-ws-option__copy"><strong>{{ $ws['label'] }}</strong><small>{{ $ws['tagline'] }}</small></span>
                        <span class="ex-ws-lock">Sign in</span>
                    </a>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Navigation --}}
    <nav class="ex-nav" aria-label="Workspace modules">
        @php
            $groupedNav = collect($nav)->groupBy('section')->filter(fn ($items, $section) => !empty($section));
            $ungroupedNav = collect($nav)->filter(fn ($item) => empty($item['section']));
        @endphp

        @if($ungroupedNav->isNotEmpty())
            <div class="ex-nav__label">Workspace</div>
            @foreach($ungroupedNav as $item)
                @php
                    $isActive = $item['isActive'] ?? false;
                    $href = $item['href'] ?? '#';
                @endphp
                <a class="ex-nav-link {{ $isActive ? 'is-active' : '' }}" href="{{ $href }}" {{ $isActive ? 'aria-current="page"' : '' }} title="{{ $item['label'] }}" data-ex-nav-link>
                    <svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] ?? 'grid' }}"/></svg>
                    <span>{{ $item['label'] }}</span>
                    @if(!empty($item['primary']))<span class="ex-nav-link__star">Primary</span>@endif
                </a>
            @endforeach
        @endif

        @foreach($groupedNav as $section => $items)
            <div class="ex-nav__section">
                <div class="ex-nav__label">{{ $section }}</div>
                @foreach($items as $item)
                    @if(!empty($item['children']))
                        <div class="ex-nav__item ex-nav__item--has-children" data-ex-menu>
                            <button class="ex-nav-link ex-nav-link--parent" type="button" data-ex-menu-toggle aria-expanded="false" aria-haspopup="menu" title="{{ $item['label'] }}">
                                <svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] ?? 'grid' }}"/></svg>
                                <span>{{ $item['label'] }}</span>
                                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-chevron"/></svg>
                            </button>
                            <div class="ex-nav__children" data-ex-menu-panel role="menu" hidden>
                                @foreach($item['children'] as $child)
                                    @php
                                        $isActive = $child['isActive'] ?? false;
                                        $href = $child['href'] ?? '#';
                                    @endphp
                                    <a class="ex-nav-link ex-nav-link--child {{ $isActive ? 'is-active' : '' }}" href="{{ $href }}" {{ $isActive ? 'aria-current="page"' : '' }} title="{{ $child['label'] }}" data-ex-nav-link role="menuitem">
                                        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $child['icon'] ?? 'grid' }}"/></svg>
                                        <span>{{ $child['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        @php
                            $isActive = $item['isActive'] ?? false;
                            $href = $item['href'] ?? '#';
                        @endphp
                        <a class="ex-nav-link {{ $isActive ? 'is-active' : '' }}" href="{{ $href }}" {{ $isActive ? 'aria-current="page"' : '' }} title="{{ $item['label'] }}" data-ex-nav-link>
                            <svg class="icon" aria-hidden="true"><use href="#icon-{{ $item['icon'] ?? 'grid' }}"/></svg>
                            <span>{{ $item['label'] }}</span>
                            @if(!empty($item['primary']))<span class="ex-nav-link__star">Primary</span>@endif
                        </a>
                    @endif
                @endforeach
            </div>
        @endforeach
    </nav>

    {{-- Context Card --}}
    @isset($school)
        <div class="ex-context-card">
            <small>Context</small>
            <strong>{{ $school->exists ? $school->name : 'Platform-wide' }}</strong>
            <span>{{ $branchName ?? 'All branches' }} · {{ $academicYearName ?? 'No academic year configured' }}</span>
        </div>
    @endisset

    {{-- User Profile --}}
    @isset($user)
        <a class="ex-side-user" href="{{ route($workspace['legacy_home'] ?? 'dashboard', [], false) }}" style="text-decoration:none">
            <span class="ex-avatar" aria-hidden="true">{{ $initials ?? '—' }}</span>
            <span class="ex-side-user__copy">
                <strong>{{ $user->name }}</strong>
                <span>{{ $workspace['short'] ?? $workspace['label'] ?? 'Workspace' }}</span>
            </span>
        </a>
    @endisset
</aside>

<div class="ex-scrim" data-ex-scrim></div>

@push('scripts')
    <script>
        (() => {
            const sidebar = document.getElementById('exSidebar');
            const collapseBtn = document.querySelector('[data-ex-collapse]');
            const mobileToggle = document.querySelector('[data-ex-mobile-toggle]');
            const scrim = document.querySelector('[data-ex-scrim]');

            // Sidebar collapse
            collapseBtn?.addEventListener('click', () => {
                const collapsed = document.body.classList.toggle('ex-sidebar-collapsed');
                collapseBtn.setAttribute('aria-expanded', String(!collapsed));
                try { localStorage.setItem('edunexa-sidebar', collapsed ? 'collapsed' : 'expanded'); } catch {}
            });

            // Restore sidebar state
            try {
                if (localStorage.getItem('edunexa-sidebar') === 'collapsed' && window.innerWidth > 1024) {
                    document.body.classList.add('ex-sidebar-collapsed');
                    collapseBtn?.setAttribute('aria-expanded', 'false');
                }
            } catch {}

            // Mobile toggle
            const closeMobile = () => {
                document.body.classList.remove('ex-mobile-open');
                mobileToggle?.setAttribute('aria-expanded', 'false');
            };

            mobileToggle?.addEventListener('click', (event) => {
                const open = document.body.classList.toggle('ex-mobile-open');
                event.currentTarget.setAttribute('aria-expanded', String(open));
            });

            scrim?.addEventListener('click', closeMobile);

            // Menu dropdowns
            const menus = [...document.querySelectorAll('[data-ex-menu]')];

            const closeMenus = (except = null) => {
                menus.forEach((menu) => {
                    if (menu !== except) {
                        menu.querySelector('[data-ex-menu-panel]')?.setAttribute('hidden', '');
                        menu.querySelector('[data-ex-menu-toggle]')?.setAttribute('aria-expanded', 'false');
                    }
                });
            };

            menus.forEach((menu) => {
                const toggle = menu.querySelector('[data-ex-menu-toggle]');
                const panel = menu.querySelector('[data-ex-menu-panel]');
                if (!toggle || !panel) return;
                toggle.addEventListener('click', (event) => {
                    event.stopPropagation();
                    const willOpen = panel.hasAttribute('hidden');
                    closeMenus(menu);
                    panel.toggleAttribute('hidden', !willOpen);
                    toggle.setAttribute('aria-expanded', String(willOpen));
                });
                panel.addEventListener('click', (event) => event.stopPropagation());
            });

            document.addEventListener('click', () => closeMenus());
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeMenus();
                    closeMobile();
                }
                if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                    const search = document.querySelector('[data-ex-search]');
                    if (search) {
                        event.preventDefault();
                        search.focus();
                    }
                }
            });

            // Search filter
            const searchInput = document.querySelector('[data-ex-search]');
            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    const query = searchInput.value.trim().toLowerCase();
                    document.querySelectorAll('[data-ex-nav-link]').forEach((link) => {
                        link.hidden = query !== '' && !link.textContent.toLowerCase().includes(query);
                    });
                });
            }
        })();
    </script>
@endpush

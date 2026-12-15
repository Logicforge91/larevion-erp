@props([
    'workspace' => null,
    'workspaceKey' => null,
    'nav' => [],
    'groups' => [],
    'quickActions' => [],
    'feedCount' => 0,
    'user' => null,
])

{{--
    Mobile bottom tab bar (≤1024px only, CSS-gated). Slots are derived from
    the same permission-filtered nav the sidebar renders — Home, the primary
    module, the next two modules, then Notifications/Profile — so every role
    gets a thumb-friendly bar without any new routes or permissions.
--}}
@php
    $homeHref = \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser();
    $homeActive = request()->routeIs('dashboard') || request()->routeIs('vendor.dashboard');

    $flat = [];
    $push = function ($item) use (&$flat): void {
        if (empty($item['href']) || ($item['route'] ?? null) === 'dashboard') {
            return;
        }
        $flat[] = $item;
        if (! empty($item['children'])) {
            foreach ($item['children'] as $child) {
                if (! empty($child['href']) && ($child['route'] ?? null) !== 'dashboard') {
                    $flat[] = $child;
                }
            }
        }
    };
    foreach (($nav ?? []) as $item) {
        $push($item);
    }
    foreach (($groups ?? []) as $group) {
        foreach (($group['items'] ?? []) as $item) {
            $push($item);
        }
    }
    $flat = collect($flat)->unique('href')->values();
    $primary = $flat->firstWhere('primary', true) ?? $flat->first();
    $tabs = collect();
    if ($primary) {
        $tabs->push($primary);
    }
    foreach ($flat as $item) {
        if ($tabs->count() >= 3) {
            break;
        }
        if ($primary && ($item['href'] ?? null) === ($primary['href'] ?? null)) {
            continue;
        }
        $tabs->push($item);
    }
    $createAction = collect($quickActions ?? [])->first();
    $shortLabel = fn ($label) => \Illuminate\Support\Str::limit(trim((string) $label), 14, '');
@endphp

<nav class="ex-mobile-nav" aria-label="Quick navigation">
    <a class="ex-mobile-nav__tab {{ $homeActive ? 'is-active' : '' }}" href="{{ $homeHref }}" {{ $homeActive ? 'aria-current="page"' : '' }}>
        <svg class="icon" aria-hidden="true"><use href="#icon-home"/></svg>
        <span>Home</span>
    </a>

    @foreach ($tabs as $tab)
        @php($tabActive = ! empty($tab['isActive']))
        <a class="ex-mobile-nav__tab {{ $tabActive ? 'is-active' : '' }}" href="{{ $tab['href'] }}" {{ $tabActive ? 'aria-current="page"' : '' }}>
            <svg class="icon" aria-hidden="true"><use href="#icon-{{ $tab['icon'] ?? 'grid' }}"/></svg>
            <span>{{ $shortLabel($tab['label'] ?? 'Module') }}</span>
        </a>
    @endforeach

    @if ($createAction)
        <a class="ex-mobile-nav__tab ex-mobile-nav__tab--create" href="{{ $createAction['href'] ?? '#' }}" aria-label="{{ $createAction['label'] ?? 'New' }}">
            <svg class="icon" aria-hidden="true"><use href="#icon-plus"/></svg>
            <span>{{ $shortLabel($createAction['label'] ?? 'New') }}</span>
        </a>
    @endif

    <a class="ex-mobile-nav__tab" href="{{ route('account.notifications', [], false) }}" aria-label="Notifications{{ $feedCount ? ' ('.$feedCount.' needs attention)' : '' }}">
        <span class="ex-mobile-nav__iconwrap">
            <svg class="icon" aria-hidden="true"><use href="#icon-bell"/></svg>
            @if ($feedCount > 0)<b class="ex-mobile-nav__badge">{{ $feedCount > 9 ? '9+' : $feedCount }}</b>@endif
        </span>
        <span>Alerts</span>
    </a>

    <a class="ex-mobile-nav__tab" href="{{ route('account.profile', [], false) }}">
        <svg class="icon" aria-hidden="true"><use href="#icon-user"/></svg>
        <span>Profile</span>
    </a>
</nav>

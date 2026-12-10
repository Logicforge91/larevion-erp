@php
    $portalHomeUrl = $portal['homeRoute'] ?? ($role === 'parent' ? route('parent.portal') : ($role === 'student' ? route('student.portal') : route('teacher.portal')));
    $portalScreenUrl = fn (string $target) => $target === 'dashboard' ? $portalHomeUrl : ($role === 'parent' ? route('parent.screen', ['screen' => $target]) : ($role === 'student' ? route('student.screen', ['screen' => $target]) : route('teacher.screen', ['screen' => $target])));
    $sidebarItems = $portal['screenNav'];
@endphp
<aside class="portal-sidebar" id="portalSidebar" aria-label="{{ $portal['portalLabel'] }} navigation">
    <div class="portal-brand">
        <span class="portal-brand-mark"><svg class="icon"><use href="#icon-school"/></svg></span>
        <span><strong>Larevion</strong><small>{{ $portal['portalLabel'] }}</small></span>
        <button class="portal-sidebar-close" id="portalClose" type="button" aria-label="Close navigation"><svg class="icon icon-sm"><use href="#icon-close"/></svg></button>
    </div>
    <div class="portal-profile-card">
        <span class="portal-avatar portal-avatar--{{ $portal['accent'] }}">{{ $portal['initials'] }}</span>
        <span><small>{{ $portal['school'] }}</small><strong>{{ $portal['name'] }}</strong></span>
        <svg class="icon icon-sm"><use href="#icon-chevron"/></svg>
    </div>
    <nav class="portal-side-nav">
        <span class="portal-side-nav__label">Workspace</span>
        @foreach ($sidebarItems as $item)
            <a class="portal-side-link {{ $screen === $item['screen'] || ($screen === 'dashboard' && $loop->first) ? 'is-active' : '' }}" href="{{ $item['href'] ?? $portalScreenUrl($item['screen']) }}">
                <svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}"/></svg><span>{{ $item['label'] }}</span>
                @if ($loop->first)<i></i>@endif
            </a>
        @endforeach
        @if ($role === 'parent')
            <span class="portal-side-nav__label portal-side-nav__label--spaced">School</span>
            <a class="portal-side-link" href="{{ route('marketplace.home') }}"><svg class="icon icon-sm"><use href="#icon-store"/></svg><span>School Store</span></a>
        @endif
        <a class="portal-side-link" href="{{ $portalHomeUrl }}"><svg class="icon icon-sm"><use href="#icon-question"/></svg><span>Help & support</span></a>
    </nav>
    <div class="portal-sidebar-footer"><span class="portal-help-icon"><svg class="icon icon-sm"><use href="#icon-question"/></svg></span><span><strong>Need help?</strong><small>Contact the school office</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></div>
</aside>

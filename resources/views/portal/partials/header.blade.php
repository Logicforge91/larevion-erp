@php
    $portalHomeUrl = $portal['homeRoute'] ?? ($role === 'parent' ? route('parent.portal') : ($role === 'student' ? route('student.portal') : route('teacher.portal')));
    $portalSchoolInitials = collect(explode(' ', $portal['school']))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    $portalProfileRoute = $portal['profileRoute'] ?? route($role === 'parent' ? 'parent.screen' : ($role === 'student' ? 'student.screen' : 'teacher.screen'), ['screen' => 'profile']);
    $portalQuickRoute = $portal['quickRoute'] ?? route($role === 'teacher' ? 'teacher.screen' : ($role === 'student' ? 'student.screen' : 'parent.screen'), ['screen' => $role === 'teacher' ? 'homework' : ($role === 'student' ? 'assignment-submission' : 'marketplace')]);
    $portalQuickLabel = $portal['quickLabel'] ?? ($role === 'teacher' ? 'Create homework' : ($role === 'student' ? 'Submit assignment' : 'Open school store'));
    $portalActivity = $portal['activity'] ?? [];
    $portalNotificationRoute = match ($role) {
        'parent' => route('parent.screen', ['screen' => 'communication']),
        'student' => route('student.screen', ['screen' => 'notifications']),
        'teacher' => route('teacher.screen', ['screen' => 'communication']),
        default => $portalHomeUrl,
    };
@endphp
<header class="portal-header">
    <div class="portal-header-context">
        <button class="portal-menu-button" id="portalOpen" type="button" aria-controls="portalSidebar" aria-expanded="false" aria-label="Open navigation"><svg class="icon"><use href="#icon-menu"/></svg></button>
        <span class="portal-header-school">{{ $portalSchoolInitials }}</span>
        <span><small>{{ $portal['school'] }}</small><strong>{{ $portal['portalLabel'] }}</strong></span>
    </div>
    <div class="portal-header-actions">
        <x-tenant-switcher :tenant-memberships="$tenantMemberships" :selected-tenant-id="$selectedTenantId" />
        @if ($role === 'parent' && $linkedStudents->count() > 1)
            <form class="portal-child-switcher" method="GET" action="{{ request()->url() }}">
                <label for="portal-student-switcher">Student</label>
                <select id="portal-student-switcher" name="student_id" aria-label="Choose a linked student">
                    @foreach ($linkedStudents as $linkedStudent)
                        <option value="{{ $linkedStudent->id }}" @selected((int) $linkedStudent->id === (int) $selectedStudentId)>{{ $linkedStudent->full_name }}</option>
                    @endforeach
                </select>
                <button type="submit">View</button>
            </form>
        @endif
        <label class="search-box portal-header-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search workspace" aria-label="Search workspace"><kbd>/</kbd></label>
        <div class="header-menu"><button class="portal-icon-button" type="button" aria-label="Notifications" data-header-menu-toggle aria-expanded="false" aria-controls="portal-notifications-menu"><svg class="icon icon-sm"><use href="#icon-bell"/></svg>@if(count($portalActivity) > 0)<i></i>@endif</button><div class="header-menu-panel header-menu-panel--notifications" id="portal-notifications-menu" data-header-menu role="menu"><div class="header-menu-heading"><strong>Notification centre</strong><span>{{ count($portalActivity) }} updates</span></div>@forelse ($portalActivity as $item)<a class="header-notification-item" href="{{ $portalNotificationRoute }}" role="menuitem"><span class="header-notification-item__count {{ $item['tone'] ?? 'blue' }}"><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] ?? 'bell' }}"/></svg></span><span><strong>{{ $item['title'] }}</strong><small>{{ $item['copy'] }}</small></span></a>@empty<div class="header-menu-empty">No new notifications for this account.</div>@endforelse<a href="{{ $portalNotificationRoute }}" role="menuitem">Open notification centre <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div></div>
        <div class="header-menu"><button class="quick-create" type="button" aria-label="Quick create" data-header-menu-toggle aria-expanded="false" aria-controls="portal-quick-menu"><svg class="icon icon-sm"><use href="#icon-plus"/></svg></button><div class="header-menu-panel header-menu-panel--quick-create" id="portal-quick-menu" data-header-menu role="menu"><div class="header-menu-heading"><strong>Quick action</strong><span>Open</span></div><a href="{{ $portalQuickRoute }}" role="menuitem"><svg class="icon icon-sm"><use href="#icon-plus"/></svg>{{ $portalQuickLabel }}</a></div></div>
        <div class="header-menu"><button class="language-selector" type="button" aria-label="Select language" data-header-menu-toggle aria-expanded="false" aria-controls="portal-language-menu"><span>{{ strtoupper(app()->getLocale()) }}</span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button><div class="header-menu-panel header-menu-panel--language" id="portal-language-menu" data-header-menu role="menu"><button type="button" data-language="en">English <span>✓</span></button><button type="button" data-language="si">සිංහල</button><button type="button" data-language="ta">தமிழ்</button></div></div>
        <button class="theme-toggle" data-theme-toggle type="button" aria-label="Toggle dark mode"><svg class="icon theme-icon-sun"><use href="#icon-sun"/></svg><svg class="icon theme-icon-moon"><use href="#icon-moon"/></svg></button>
        <div class="header-menu header-menu--user"><button class="portal-user-button" type="button" data-header-menu-toggle aria-expanded="false" aria-controls="portal-user-menu"><span class="portal-avatar portal-avatar--{{ $portal['accent'] }}">{{ $portal['initials'] }}</span><span><strong>{{ $portal['name'] }}</strong><small>{{ $portal['portalLabel'] }}</small></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button><div class="header-menu-panel header-menu-panel--user" id="portal-user-menu" data-header-menu role="menu"><div class="header-profile-summary"><div class="portal-avatar portal-avatar--{{ $portal['accent'] }}">{{ $portal['initials'] }}</div><div><strong>{{ $portal['name'] }}</strong><small>{{ $portal['portalLabel'] }}</small></div></div><a href="{{ $portalProfileRoute }}" role="menuitem"><svg class="icon icon-sm"><use href="#icon-settings"/></svg>Profile</a><form method="POST" action="{{ route('account.logout') }}">@csrf<button class="header-logout" type="submit" data-logout><span>Sign out</span><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></form></div></div>
    </div>
</header>

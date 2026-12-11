@php
    $headerUser = auth()->user();
    $selectedBranchId = request()->integer('branch_id');
    $selectedAcademicYearId = request()->integer('academic_year_id');
    $currentHeaderYear = collect($headerAcademicYears ?? [])->firstWhere('is_current', true);
    $selectedHeaderBranch = $selectedBranchId ? collect($headerBranches ?? [])->firstWhere('id', $selectedBranchId) : null;
    $selectedHeaderYear = $selectedAcademicYearId ? collect($headerAcademicYears ?? [])->firstWhere('id', $selectedAcademicYearId) : null;
    $headerAcademicYear = $selectedHeaderYear['name'] ?? ($academicYear ?? ($currentHeaderYear['name'] ?? 'No academic year configured'));
    $headerBranch = $branchName ?? ($selectedHeaderBranch['name'] ?? 'All branches');
    $headerName = $headerUser?->name ?: 'Signed out';
    $headerRole = $headerUser?->role ? ucfirst(str_replace('_', ' ', $headerUser->role)) : 'School admin';
    $headerInitials = collect(explode(' ', $headerName))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    $schoolInitials = collect(explode(' ', $school->name))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    $headerAttentionItems = $attentionItems ?? [];
    $hasCommunicationAccess = collect($sidebarGroups ?? [])->contains(fn (array $group): bool => collect($group['items'] ?? [])->contains(fn (array $item): bool => ($item['key'] ?? null) === 'communication'));
    $notificationCentreUrl = $hasCommunicationAccess ? route('school-admin.operations.screen', ['module' => 'communication', 'screen' => 'delivery-history']) : route('school-admin.dashboard');
    $contextUrl = fn (array $context): string => request()->fullUrlWithQuery($context);
    $schoolLogo = $school->logo_path ? (str_starts_with($school->logo_path, 'http') ? $school->logo_path : asset('storage/'.$school->logo_path)) : null;
@endphp
<header class="topbar" data-header-shell>
    <button class="mobile-menu" id="schoolAdminOpen" type="button" aria-controls="schoolAdminSidebar" aria-expanded="false" aria-label="Open navigation"><svg class="icon"><use href="#icon-menu"/></svg></button>
    <div class="topbar-context">
        <x-tenant-switcher :tenant-memberships="$tenantMemberships" :selected-tenant-id="$selectedTenantId" />
        <div class="header-school-logo" id="headerSchoolLogo" style="--school-brand: #bfdbfe; --school-brand-ink: #1e3a8a;">@if($schoolLogo)<img src="{{ $schoolLogo }}" alt="{{ $school->name }} logo">@else{{ $schoolInitials }}@endif</div>
        <div class="header-menu">
            <button class="header-switcher header-switcher--school" type="button" data-header-menu-toggle aria-expanded="false" aria-controls="header-schools-menu"><span class="header-switcher-copy"><small>School</small><strong>{{ $school->name }}</strong></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
            <div class="header-menu-panel" id="header-schools-menu" data-header-menu role="menu">
                <div class="header-menu-heading"><strong>School workspace</strong><span>{{ count($headerSchools ?? []) }}</span></div>
                @forelse ($headerSchools ?? [] as $headerSchool)
                    <a href="{{ $contextUrl(['school_id' => $headerSchool['id'], 'branch_id' => null, 'academic_year_id' => null]) }}" role="menuitem"><span class="workspace-logo">{{ collect(explode(' ', $headerSchool['name']))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') }}</span><span><strong>{{ $headerSchool['name'] }}</strong><small>{{ $headerSchool['id'] === $school->id ? 'Current workspace' : 'Open workspace' }}</small></span></a>
                @empty
                    <span class="header-menu-empty">No school workspaces available.</span>
                @endforelse
            </div>
        </div>
        <div class="header-menu">
            <button class="header-switcher header-switcher--branch" type="button" data-header-menu-toggle aria-expanded="false" aria-controls="header-branches-menu"><span class="header-switcher-copy"><small>Branch</small><strong>{{ $headerBranch }}</strong></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
            <div class="header-menu-panel" id="header-branches-menu" data-header-menu role="menu">
                <div class="header-menu-heading"><strong>Branch</strong><span>{{ count($headerBranches ?? []) }}</span></div>
                <a href="{{ $contextUrl(['branch_id' => null]) }}" role="menuitem"><span><strong>All branches</strong><small>School-wide view</small></span></a>
                @forelse ($headerBranches ?? [] as $branch)
                    <a href="{{ $contextUrl(['branch_id' => $branch['id']]) }}" role="menuitem"><span><strong>{{ $branch['name'] }}</strong><small>Use this branch</small></span></a>
                @empty
                    <span class="header-menu-empty">No branches configured.</span>
                @endforelse
            </div>
        </div>
        <div class="header-menu">
            <button class="header-switcher header-switcher--year" type="button" data-header-menu-toggle aria-expanded="false" aria-controls="header-years-menu"><span class="header-switcher-copy"><small>Academic year</small><strong>{{ $headerAcademicYear }}</strong></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
            <div class="header-menu-panel" id="header-years-menu" data-header-menu role="menu">
                <div class="header-menu-heading"><strong>Academic year</strong><span>{{ count($headerAcademicYears ?? []) }}</span></div>
                @forelse ($headerAcademicYears ?? [] as $year)
                    <a href="{{ $contextUrl(['academic_year_id' => $year['id']]) }}" role="menuitem"><span><strong>{{ $year['name'] }}</strong><small>{{ $year['is_current'] ? 'Current year' : 'Select year' }}</small></span></a>
                @empty
                    <span class="header-menu-empty">No academic year configured.</span>
                @endforelse
            </div>
        </div>
    </div>
    <div class="topbar-actions">
        <label class="search-box"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input id="globalSearch" type="search" placeholder="Search school records" aria-label="Search school records"><kbd>/</kbd></label>
        <div class="header-menu">
            <button class="notification" type="button" aria-label="Notifications" data-header-menu-toggle aria-expanded="false" aria-controls="header-notifications-menu"><svg class="icon icon-sm"><use href="#icon-bell"/></svg>@if(count($headerAttentionItems) > 0)<i></i>@endif</button>
            <div class="header-menu-panel header-menu-panel--notifications" id="header-notifications-menu" data-header-menu role="menu"><div class="header-menu-heading"><strong>Notification centre</strong><span>{{ count($headerAttentionItems) }} open</span></div>@forelse ($headerAttentionItems as $item)<a class="header-notification-item" href="{{ $item['url'] }}" role="menuitem"><span class="header-notification-item__count {{ $item['tone'] ?? 'blue' }}">{{ $item['count'] }}</span><span><strong>{{ $item['title'] }}</strong><small>{{ $item['description'] }}</small></span></a>@empty<div class="header-menu-empty">No open notifications for this workspace.</div>@endforelse<a href="{{ $notificationCentreUrl }}" role="menuitem">Open notification centre <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div>
        </div>
        <div class="header-menu">
            <button class="quick-create" type="button" aria-label="Quick create" data-header-menu-toggle aria-expanded="false" aria-controls="header-quick-create-menu"><svg class="icon icon-sm"><use href="#icon-plus"/></svg></button>
            <div class="header-menu-panel header-menu-panel--quick-create" id="header-quick-create-menu" data-header-menu role="menu"><div class="header-menu-heading"><strong>Quick create</strong><span>New</span></div><a href="{{ route('school-admin.students.create') }}" role="menuitem"><svg class="icon icon-sm"><use href="#icon-student"/></svg><span><strong>Add student</strong><small>Create a student record</small></span></a><a href="{{ route('school-admin.admissions.enquiries.create') }}" role="menuitem"><svg class="icon icon-sm"><use href="#icon-users"/></svg><span><strong>New enquiry</strong><small>Capture an admission lead</small></span></a><a href="{{ route('school-admin.attendance.student') }}" role="menuitem"><svg class="icon icon-sm"><use href="#icon-check"/></svg><span><strong>Mark attendance</strong><small>Start today's register</small></span></a><a href="{{ route('school-admin.operations.screen', ['module' => 'events', 'screen' => 'create-event']) }}" role="menuitem"><svg class="icon icon-sm"><use href="#icon-calendar"/></svg><span><strong>Create event</strong><small>Add a school calendar event</small></span></a></div>
        </div>
        <div class="header-menu">
            <button class="language-selector" type="button" aria-label="Select language" data-header-menu-toggle aria-expanded="false" aria-controls="header-language-menu"><span>{{ strtoupper(app()->getLocale()) }}</span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
            <div class="header-menu-panel header-menu-panel--language" id="header-language-menu" data-header-menu role="menu"><button type="button" role="menuitem" data-language="en">English <span>✓</span></button><button type="button" role="menuitem" data-language="si">සිංහල</button><button type="button" role="menuitem" data-language="ta">தமிழ்</button></div>
        </div>
        <button class="theme-toggle" id="schoolAdminTheme" type="button" aria-label="Toggle dark mode"><svg class="icon theme-icon-sun"><use href="#icon-sun"/></svg><svg class="icon theme-icon-moon"><use href="#icon-moon"/></svg></button>
        <div class="header-menu header-menu--user">
            <button class="top-user" type="button" data-header-menu-toggle aria-expanded="false" aria-controls="header-user-menu"><div class="avatar">{{ $headerInitials }}</div><div class="top-user-copy"><strong>{{ $headerName }}</strong><span>{{ $headerRole }}</span></div><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
            <div class="header-menu-panel header-menu-panel--user" id="header-user-menu" data-header-menu role="menu"><div class="header-profile-summary"><div class="avatar">{{ $headerInitials }}</div><div><strong>{{ $headerName }}</strong><small>{{ $headerRole }}</small></div></div><a href="{{ route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'profile']) }}" role="menuitem"><svg class="icon icon-sm"><use href="#icon-settings"/></svg>Profile settings</a><form method="POST" action="{{ route('account.logout') }}">@csrf<button class="header-logout" type="submit" data-logout><span>Sign out</span><svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></form></div>
        </div>
    </div>
</header>

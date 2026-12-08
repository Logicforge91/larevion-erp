@php
    $headerUser = auth()->user();
    $headerAcademicYear = $academicYear ?? ($school->exists ? ($school->academicYears()->where('is_current', true)->value('name') ?: 'No academic year configured') : 'No academic year configured');
    $headerBranch = $branchName ?? 'All branches';
    $headerName = $headerUser?->name ?: 'Signed out';
    $headerRole = $headerUser?->role ? ucfirst(str_replace('_', ' ', $headerUser->role)) : 'School admin';
    $headerInitials = collect(explode(' ', $headerName))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    $schoolInitials = collect(explode(' ', $school->name))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') ?: '—';
@endphp
<header class="topbar">
    <button class="mobile-menu" id="schoolAdminOpen" type="button" aria-controls="schoolAdminSidebar" aria-expanded="false" aria-label="Open navigation"><svg class="icon"><use href="#icon-menu"/></svg></button>
    <div class="topbar-context">
        <div class="header-school-logo" style="--school-brand: #bfdbfe; --school-brand-ink: #1e3a8a;">{{ $schoolInitials }}</div>
        <div class="header-switcher"><span class="header-switcher-copy"><small>School</small><strong>{{ $school->name }}</strong></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></div>
        <div class="header-switcher header-switcher--branch"><span class="header-switcher-copy"><small>Branch</small><strong>{{ $headerBranch }}</strong></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></div>
        <div class="header-switcher header-switcher--year"><span class="header-switcher-copy"><small>Academic year</small><strong>{{ $headerAcademicYear }}</strong></span><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></div>
    </div>
    <div class="topbar-actions">
        <label class="search-box"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search school records" aria-label="Search school records"><kbd>/</kbd></label>
        <button class="notification" type="button" aria-label="Notifications"><svg class="icon icon-sm"><use href="#icon-bell"/></svg></button>
        <button class="theme-toggle" id="schoolAdminTheme" type="button" aria-label="Toggle dark mode"><svg class="icon theme-icon-sun"><use href="#icon-sun"/></svg><svg class="icon theme-icon-moon"><use href="#icon-moon"/></svg></button>
        <button class="top-user" type="button"><div class="avatar">{{ $headerInitials }}</div><div class="top-user-copy"><strong>{{ $headerName }}</strong><span>{{ $headerRole }}</span></div><svg class="icon icon-sm"><use href="#icon-chevron"/></svg></button>
    </div>
</header>

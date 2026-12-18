@php
    $accountLinks = [
        ['label' => 'Profile', 'route' => 'account.profile', 'icon' => 'student'],
        ['label' => 'Security', 'route' => 'account.security', 'icon' => 'shield'],
        ['label' => 'Notifications', 'route' => 'account.notifications', 'icon' => 'bell'],
        ['label' => 'Preferences', 'route' => 'account.preferences', 'icon' => 'settings'],
        ['label' => 'Workspaces', 'route' => 'account.workspaces', 'icon' => 'grid'],
        ['label' => 'Subscription & billing', 'route' => 'account.subscription', 'icon' => 'calculator'],
    ];
    $canConfigureSchool = in_array($user?->role, ['school_owner', 'school_admin', 'super_admin'], true);
    if ($canConfigureSchool) {
        $accountLinks[] = ['label' => 'School setup', 'route' => 'account.school-setup', 'icon' => 'school'];
    }
@endphp

@extends('layouts.edunexa')

@section('title', $title ?? 'Account')
@section('module-class', 'management-page ex-account-page')

@section('content')
    <div class="main-panel">
        <div class="management-content account-content">
            <div class="account-breadcrumbs">
                <a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">
                    <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-arrow"/></svg>
                    Back to {{ $workspace['label'] ?? 'workspace' }}
                </a>
                <span aria-hidden="true">/</span>
                <strong>Account</strong>
            </div>

            <div class="account-layout">
                <aside class="account-nav" aria-label="Account settings">
                    <div class="account-nav__intro">
                        <span class="account-nav__eyebrow">Personal workspace</span>
                        <strong>{{ $user->name }}</strong>
                        <small>{{ $user->email }}</small>
                    </div>
                    <nav>
                        @foreach ($accountLinks as $link)
                            <a class="account-nav__link {{ request()->routeIs($link['route']) ? 'is-active' : '' }}" href="{{ route($link['route'], [], false) }}" @if (request()->routeIs($link['route'])) aria-current="page" @endif>
                                <span class="account-nav__icon"><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $link['icon'] }}"/></svg></span>
                                <span>{{ $link['label'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                </aside>

                <section class="account-card" aria-label="Account page">
                    @yield('account-content')
                </section>
            </div>
        </div>
    </div>
@endsection

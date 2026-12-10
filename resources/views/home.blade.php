<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F8FAFC">
    <meta name="description" content="Choose a secure Larevion school portal for parents, students, teachers and school teams.">
    <title>Larevion School Portal · Choose your sign-in</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
    @endif
</head>
<body class="platform-home school-portal-home">
    @include('school-admin.partials.icons')
    <header class="platform-home-header">
        <a class="platform-home-brand" href="{{ route('home', [], false) }}" aria-label="Larevion school portal home">
            <span class="platform-home-brand__mark"><svg class="icon"><use href="#icon-school"/></svg></span>
            <span class="platform-home-brand__name">Larevion <small>School portals</small></span>
        </a>
        <nav class="platform-home-nav" aria-label="School portal navigation">
            <a href="#families">Families & learners</a>
            <a href="#school-team">School team</a>
            <a href="#vendors">Vendors</a>
        </nav>
        <a class="school-portal-public-link" href="{{ route('school.public', [], false) }}">Visit school website <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
    </header>

    <main>
        <section class="school-portal-hero">
            <div class="school-portal-hero__copy">
                <span class="platform-home-eyebrow"><i></i> The right door for every role</span>
                <h1>Your school community,<br><em>connected in one place.</em></h1>
                <p>Choose your own secure portal. Parents and students can access learning and school updates, while each school team has a focused workspace for daily work.</p>
                <div class="school-portal-hero__links">
                    <a href="#families">Parent and student portals <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                    <a href="#school-team">School staff portals <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                </div>
            </div>
            <div class="school-portal-hero__art" aria-hidden="true">
                <div class="school-portal-orbit school-portal-orbit--one"></div><div class="school-portal-orbit school-portal-orbit--two"></div>
                <div class="school-portal-hero-card"><div class="school-portal-hero-card__top"><span><i></i><i></i><i></i></span><b>School workspace</b><small>CONNECTED</small></div><div class="school-portal-hero-card__body"><div class="school-portal-mini-rail"><b><svg class="icon icon-sm"><use href="#icon-school"/></svg></b><i></i><i></i><i></i></div><div class="school-portal-mini-main"><span>YOUR COMMUNITY</span><strong>One school.<br>Every role.</strong><div><i><svg class="icon icon-sm"><use href="#icon-users"/></svg></i><i><svg class="icon icon-sm"><use href="#icon-book"/></svg></i><i><svg class="icon icon-sm"><use href="#icon-chart"/></svg></i></div></div></div></div>
                <span class="school-portal-float school-portal-float--family"><i><svg class="icon icon-sm"><use href="#icon-heart"/></svg></i> Families</span>
                <span class="school-portal-float school-portal-float--team"><i><svg class="icon icon-sm"><use href="#icon-shield"/></svg></i> School teams</span>
            </div>
        </section>

        <section class="school-portal-section" id="families">
            <div class="school-portal-section-heading"><div><span class="platform-home-eyebrow">FOR LEARNERS AND FAMILIES</span><h2>Stay close to school life.</h2><p>Sign in to see the information and learning tools connected to your account.</p></div></div>
            <div class="school-portal-card-grid school-portal-card-grid--two">
                @foreach ($learnerPortals as $portal)
                    <article class="school-portal-card">
                        <span class="school-portal-card__icon platform-home-module-icon platform-home-module-icon--{{ $portal['tone'] }}"><svg class="icon"><use href="#icon-{{ $portal['icon'] }}"/></svg></span>
                        <div class="school-portal-card__copy"><h3>{{ $portal['label'] }} portal</h3><p>{{ $portal['description'] }}</p></div>
                        <a class="school-portal-card__action" href="{{ $portal['login_url'] }}">{{ $portal['label'] }} sign in <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                        @if ($portal['register_url'])<a class="school-portal-card__secondary" href="{{ $portal['register_url'] }}">Create {{ strtolower($portal['label']) }} account</a>@endif
                    </article>
                @endforeach
            </div>
        </section>

        <section class="school-portal-section school-portal-section--team" id="school-team">
            <div class="school-portal-section-heading"><div><span class="platform-home-eyebrow">FOR SCHOOL MANAGEMENT AND STAFF</span><h2>Each team has its own sign-in.</h2><p>School Admin, Principal, Teacher, HR and Accountant portals open separately and use your assigned school access.</p></div></div>
            <div class="school-portal-card-grid">
                @foreach ($managementPortals as $portal)
                    <a class="school-portal-role-card" href="{{ $portal['login_url'] }}">
                        <span class="platform-home-module-icon platform-home-module-icon--{{ $portal['tone'] }}"><svg class="icon"><use href="#icon-{{ $portal['icon'] }}"/></svg></span>
                        <span class="school-portal-role-card__copy"><strong>{{ $portal['label'] }}</strong><small>{{ $portal['description'] }}</small></span>
                        <svg class="icon icon-sm school-portal-role-card__arrow"><use href="#icon-arrow"/></svg>
                    </a>
                @endforeach
            </div>
            <p class="school-portal-invitation-note"><svg class="icon icon-sm"><use href="#icon-shield"/></svg> Staff accounts are provided by your school administrator.</p>
        </section>

        <section class="school-portal-vendor-section" id="vendors">
            <span class="platform-home-module-icon platform-home-module-icon--{{ $vendorPortal['tone'] }}"><svg class="icon"><use href="#icon-{{ $vendorPortal['icon'] }}"/></svg></span>
            <div><span class="platform-home-eyebrow">MARKETPLACE PARTNERS</span><h2>Are you a school supplier?</h2><p>Manage products, school orders, settlements and support from your vendor workspace.</p></div>
            <div class="school-portal-vendor-section__actions"><a class="ui-button ui-button--primary" href="{{ $vendorPortal['login_url'] }}">Vendor sign in</a><a href="{{ $vendorPortal['register_url'] }}">Apply as a vendor <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div>
        </section>

        <aside class="school-portal-platform-note" aria-label="Platform owner access">
            <div><span class="school-portal-platform-note__label">TEMPORARY PLATFORM ACCESS</span><strong>Application owner?</strong><p>Open the separate platform administration area.</p></div>
            <a href="{{ route('platform.owner.home', [], false) }}">Platform Owner / Super Admin <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
        </aside>
    </main>

    <footer class="platform-home-footer"><a class="platform-home-footer__brand" href="{{ route('home', [], false) }}">Larevion <span>School portals</span></a><span>© {{ $currentYear }} Larevion ERP</span><nav aria-label="Footer links"><a href="{{ route('school.public', [], false) }}">School website</a><a href="{{ route('platform.owner.home', [], false) }}">Platform owner</a></nav></footer>
</body>
</html>

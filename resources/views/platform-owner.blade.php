<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F172A">
    <meta name="description" content="Larevion platform owner access for platform governance and school network administration.">
    <title>Larevion Platform · Owner workspace</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
    @endif
</head>
<body class="platform-home platform-owner-home">
    @include('school-admin.partials.icons')
    <header class="platform-home-header">
        <a class="platform-home-brand" href="{{ route('platform.owner.home', [], false) }}" aria-label="Larevion Platform home"><span class="platform-home-brand__mark"><svg class="icon"><use href="#icon-shield"/></svg></span><span class="platform-home-brand__name">Larevion <small>Platform</small></span></a>
        <nav class="platform-home-nav" aria-label="Platform owner navigation"><a href="#platform-capabilities">Platform capabilities</a><a href="{{ route('home', [], false) }}">School portals</a></nav>
        <a class="ui-button ui-button--primary" href="{{ route('super-admin.login', [], false) }}">Super Admin sign in <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
    </header>
    <main>
        <section class="platform-owner-hero">
            <div class="platform-owner-hero__copy"><span class="platform-home-eyebrow"><i></i> Platform owner workspace</span><h1>Run the school network<br><em>from one platform.</em></h1><p>Govern tenant workspaces, school onboarding, subscriptions, marketplace operations and platform-wide access from a dedicated Super Admin workspace.</p><a class="ui-button ui-button--primary" href="{{ route('super-admin.login', [], false) }}">Enter platform administration <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a><small>Authorized platform administrators only</small></div>
            <div class="platform-owner-visual" aria-label="Platform administration overview"><div class="platform-owner-orbit"></div><div class="platform-owner-panel"><div class="platform-owner-panel__top"><span><i></i><i></i><i></i></span><strong>Platform overview</strong><small>CONTROL CENTER</small></div><div class="platform-owner-panel__body"><aside><b><svg class="icon icon-sm"><use href="#icon-shield"/></svg></b><i></i><i></i><i></i><i></i></aside><div><span>NETWORK OPERATIONS</span><strong>Every workspace,<br>under control.</strong><section><article><i class="is-indigo"></i><span><b></b><small></small></span></article><article><i class="is-teal"></i><span><b></b><small></small></span></article><article><i class="is-blue"></i><span><b></b><small></small></span></article></section></div></div></div></div>
        </section>
        <section class="platform-owner-capabilities" id="platform-capabilities"><div class="platform-home-section-heading"><div><span class="platform-home-eyebrow">PLATFORM OPERATIONS</span><h2>Purpose-built for the application owner.</h2><p>Platform governance is separate from each school’s daily workspace.</p></div></div><div class="platform-home-capability-grid"><article><span class="platform-home-capability-icon platform-home-module-icon--purple"><svg class="icon"><use href="#icon-school"/></svg></span><h3>Tenant and school network</h3><p>Review onboarding, workspace status, domains, settings and school approvals.</p></article><article><span class="platform-home-capability-icon platform-home-module-icon--blue"><svg class="icon"><use href="#icon-chart"/></svg></span><h3>Plans and platform health</h3><p>Manage subscription plans, usage limits and network-level operating metrics.</p></article><article><span class="platform-home-capability-icon platform-home-module-icon--green"><svg class="icon"><use href="#icon-store"/></svg></span><h3>Marketplace governance</h3><p>Oversee vendors and marketplace operations across participating schools.</p></article></div></section>
        <section class="platform-owner-cta"><div><span class="platform-home-eyebrow">RESTRICTED ADMINISTRATION</span><h2>Continue to Super Admin.</h2><p>Sign-in is restricted to authorized platform administrator accounts.</p></div><a class="ui-button ui-button--primary" href="{{ route('super-admin.login', [], false) }}">Super Admin sign in <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></section>
    </main>
    <footer class="platform-home-footer"><a class="platform-home-footer__brand" href="{{ route('platform.owner.home', [], false) }}">{{ config('app.name', 'Larevion') }} <span>Platform</span></a><span>© {{ $currentYear }} {{ config('app.name', 'Larevion') }}</span><nav aria-label="Footer links"><a href="{{ route('home', [], false) }}">School portals</a><a href="{{ route('super-admin.login', [], false) }}">Super Admin sign in</a></nav></footer>
</body>
</html>

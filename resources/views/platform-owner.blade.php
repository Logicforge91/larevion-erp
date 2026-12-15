<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F172A">
    <meta name="description" content="{{ config('app.name', 'EduNexa') }} platform owner access for platform governance and school network administration.">
    <title>{{ config('app.name', 'EduNexa') }} Platform · Owner workspace</title>
    @if ($hasViteAssets)
            @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="platform-owner-home">
    @include('school-admin.partials.icons')
    <header class="platform-owner-header">
        <a class="platform-owner-brand" href="{{ route('platform.owner.home', [], false) }}" aria-label="EduNexa Platform home"><span class="platform-owner-brand__mark"><svg class="icon"><use href="#icon-shield"/></svg></span><span class="platform-owner-brand__name">{{ config('app.name', 'EduNexa') }} <small>Platform</small></span></a>
        <nav class="platform-owner-nav" aria-label="Platform owner navigation"><a href="#platform-capabilities">Platform capabilities</a><a href="{{ route('home', [], false) }}">School portals</a></nav>
        <a class="ui-button ui-button--primary" href="{{ route('login', ['module' => 'platform'], false) }}">Super Admin sign in <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
    </header>
    <main>
        <section class="platform-owner-hero">
            <div class="platform-owner-hero__copy"><span class="platform-owner-eyebrow"><i></i> {{ $content['hero_eyebrow'] }}</span><h1>{{ $content['hero_title_lines'][0] ?? '' }}<br><em>{{ $content['hero_title_lines'][1] ?? '' }}</em></h1><p>{{ $content['hero_copy'] }}</p><a class="ui-button ui-button--primary" href="{{ route('login', ['module' => 'platform'], false) }}">Enter platform administration <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a><small>Authorized platform administrators only</small></div>
            <div class="platform-owner-visual" aria-label="Platform administration overview"><div class="platform-owner-orbit"></div><div class="platform-owner-panel"><div class="platform-owner-panel__top"><span><i></i><i></i><i></i></span><strong>Platform overview</strong><small>CONTROL CENTER</small></div><div class="platform-owner-panel__body"><aside><b><svg class="icon icon-sm"><use href="#icon-shield"/></svg></b><i></i><i></i><i></i><i></i></aside><div><span>NETWORK OPERATIONS</span><strong>Every workspace,<br>under control.</strong><section><article><i class="is-indigo"></i><span><b></b><small></small></span></article><article><i class="is-teal"></i><span><b></b><small></small></span></article><article><i class="is-blue"></i><span><b></b><small></small></span></article></section></div></div></div></div>
        </section>
        <section class="platform-owner-capabilities" id="platform-capabilities"><div class="platform-owner-section-heading"><div><span class="platform-owner-eyebrow">PLATFORM OPERATIONS</span><h2>{{ $content['capabilities_title'] }}</h2><p>{{ $content['capabilities_summary'] }}</p></div></div><div class="platform-owner-capability-grid">@foreach ($content['capabilities'] as $capability)<article><span class="platform-owner-capability-icon platform-owner-module-icon--{{ $capability[1] }}"><svg class="icon"><use href="#icon-{{ $capability[0] }}"/></svg></span><h3>{{ $capability[2] }}</h3><p>{{ $capability[3] }}</p></article>@endforeach</div></section>
        <section class="platform-owner-cta"><div><span class="platform-owner-eyebrow">RESTRICTED ADMINISTRATION</span><h2>{{ $content['cta_title'] }}</h2><p>{{ $content['cta_copy'] }}</p></div><a class="ui-button ui-button--primary" href="{{ route('login', ['module' => 'platform'], false) }}">Super Admin sign in <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></section>
    </main>
    <footer class="platform-owner-footer"><a class="platform-owner-footer__brand" href="{{ route('platform.owner.home', [], false) }}">{{ config('app.name', 'EduNexa') }} <span>Platform</span></a><span>© {{ $currentYear }} {{ config('app.name', 'EduNexa') }}</span><nav aria-label="Footer links"><a href="{{ route('home', [], false) }}">School portals</a><a href="{{ route('login', ['module' => 'platform'], false) }}">Super Admin sign in</a></nav></footer>
    @include('partials.workspace-toast-flash')
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F172A">
    <meta name="description" content="{{ config('app.name', 'EduNexa') }} platform owner access for platform governance and school network administration.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ config('app.name', 'EduNexa') }} Platform">
    <meta property="og:description" content="Platform governance and school network administration.">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ asset('og-image.png') }}">
    @include('partials.head-fonts')
    <script>document.documentElement.classList.add('js');</script>
    <title>{{ config('app.name', 'EduNexa') }} Platform · Owner workspace</title>
    @if ($hasViteAssets)
            @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/home.css', 'resources/css/site.css', 'resources/js/site.js'])
    @endif
</head>
<body class="platform-owner-home" data-section="platform">
    @include('school-admin.partials.icons')
    <a class="skip-link" href="#content">Skip to content</a>
    @include('partials.home-announcement')
    @include('partials.edunexa-header')
    <main id="content">
        <section class="platform-owner-hero" data-reveal>
            <div class="platform-owner-hero__copy"><span class="platform-owner-eyebrow"><i></i> {{ $content['hero_eyebrow'] }}</span><h1>{{ $content['hero_title_lines'][0] ?? '' }}<br><em>{{ $content['hero_title_lines'][1] ?? '' }}</em></h1><p>{{ $content['hero_copy'] }}</p><a class="ui-button ui-button--primary" href="{{ route('login', ['module' => 'platform'], false) }}">Enter platform administration <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a><small>Authorized platform administrators only</small></div>
            <div class="platform-owner-visual" aria-label="Platform administration overview"><div class="platform-owner-orbit"></div><div class="platform-owner-panel"><div class="platform-owner-panel__top"><span><i></i><i></i><i></i></span><strong>Platform overview</strong><small>CONTROL CENTER</small></div><div class="platform-owner-panel__body"><aside><b><svg class="icon icon-sm"><use href="#icon-shield"/></svg></b><i></i><i></i><i></i><i></i></aside><div><span>NETWORK OPERATIONS</span><strong>Every workspace,<br>under control.</strong><section><article><i class="is-indigo"></i><span><b></b><small></small></span></article><article><i class="is-teal"></i><span><b></b><small></small></span></article><article><i class="is-blue"></i><span><b></b><small></small></span></article></section></div></div></div></div>
        </section>
        @include('partials.home-spectrum')
        <section class="platform-owner-capabilities" id="platform-capabilities" data-reveal><div class="platform-owner-section-heading"><div><span class="platform-owner-eyebrow">PLATFORM OPERATIONS</span><h2>{{ $content['capabilities_title'] }}</h2><p>{{ $content['capabilities_summary'] }}</p></div></div><div class="platform-owner-capability-grid">@foreach ($content['capabilities'] as $capability)<article data-reveal><span class="platform-owner-capability-icon platform-owner-module-icon--{{ $capability[1] }}"><svg class="icon"><use href="#icon-{{ $capability[0] }}"/></svg></span><h3>{{ $capability[2] }}</h3><p>{{ $capability[3] }}</p></article>@endforeach</div></section>
        <section class="platform-owner-cta" data-reveal><div><span class="platform-owner-eyebrow">RESTRICTED ADMINISTRATION</span><h2>{{ $content['cta_title'] }}</h2><p>{{ $content['cta_copy'] }}</p></div><a class="ui-button ui-button--primary" href="{{ route('login', ['module' => 'platform'], false) }}">Super Admin sign in <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></section>
    </main>
    @include('partials.edunexa-footer')
    @include('partials.workspace-toast-flash')
</body>
</html>

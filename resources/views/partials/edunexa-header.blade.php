@php
    $siteSectionMap = [
        'home' => 'home',
        'website.features' => 'features',
        'website.feature' => 'feature',
        'website.solutions' => 'solutions',
        'website.pricing' => 'pricing',
        'website.schools' => 'schools',
        'website.about' => 'about',
        'website.help-center' => 'help',
        'website.contact' => 'contact',
        'website.demo' => 'demo',
        'website.status' => 'status',
        'platform.owner.home' => 'platform',
    ];
    $currentRouteName = request()->route()?->getName();
    $siteSection = $siteSectionMap[$currentRouteName] ?? 'page';
    if ($currentRouteName === 'website.feature') {
        $siteSection = 'feature-'.request()->route('slug');
    }
@endphp
<header class="edunexa-home-header site-header site-header--{{ $siteSection }}" data-section="{{ $siteSection }}">
    <a class="edunexa-home-brand" href="{{ route('home') }}" aria-label="{{ config('app.name', 'EduNexa') }} — home">
        <span class="edunexa-home-brand__mark" aria-hidden="true"><svg class="icon"><use href="#icon-graduation" /></svg></span>
        <span class="edunexa-home-brand__copy">{{ config('app.name', 'EduNexa') }}<small>School ERP</small></span>
    </a>
    <nav class="edunexa-home-nav site-main-nav" id="site-main-nav" aria-label="Main navigation">
        @foreach (['website.features' => 'Features', 'website.solutions' => 'Solutions',         'website.pricing' => 'Pricing',
        'website.schools' => 'Schools', 'website.about' => 'About', 'website.help-center' => 'Help center'] as $destination => $linkLabel)
            <a href="{{ route($destination) }}" @if (request()->routeIs($destination)) aria-current="page" @endif>{{ $linkLabel }}</a>
        @endforeach
        <span class="site-main-nav__mobile-actions">
            <a href="{{ route('website.schools') }}">Find your school</a>
            <a href="{{ route('login') }}">Sign in</a>
        </span>
    </nav>
    <div class="edunexa-home-header__actions">
        <a class="edunexa-home-text-link" href="{{ route('website.schools') }}">Find your school</a>
        <a class="edunexa-home-text-link" href="{{ route('login') }}">Sign in</a>
        <a class="edunexa-home-header__button" href="{{ route('website.demo') }}">Book a demo</a>
        <button type="button" class="site-nav-toggle" data-site-nav-toggle aria-expanded="false" aria-controls="site-main-nav" aria-label="Open navigation">
            <svg class="icon icon-menu-open" aria-hidden="true"><use href="#icon-menu" /></svg>
            <svg class="icon icon-close-open" aria-hidden="true"><use href="#icon-close" /></svg>
        </button>
    </div>
</header>

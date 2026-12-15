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
    $footerColumns = [
        'Product' => [
            'website.features' => 'Features',
            'website.solutions' => 'Solutions',
            'website.pricing' => 'Pricing',
            'website.schools' => 'Schools',
            'website.demo' => 'Book a demo',
        ],
        'Resources' => [
            'website.help-center' => 'Help center',
            'website.contact' => 'Contact',
            'website.status' => 'System status',
            'website.accessibility' => 'Accessibility',
        ],
        'Company' => [
            'website.about' => 'About',
            'website.privacy' => 'Privacy policy',
            'website.terms' => 'Terms of service',
        ],
    ];
@endphp
<footer class="site-footer site-footer--{{ $siteSection }}" data-section="{{ $siteSection }}">
    <div class="site-footer__grid">
        <div class="site-footer__brand-col">
            <a class="edunexa-home-footer__brand site-footer__brand" href="{{ route('home') }}">
                <span class="edunexa-home-brand__mark" aria-hidden="true"><svg class="icon icon-sm"><use href="#icon-graduation" /></svg></span>
                {{ config('app.name', 'EduNexa') }}
            </a>
            <p>One school operating system — admissions, academics, fees and daily operations in a single role-based workspace.</p>
            <div class="site-footer__cta-row">
                <a class="site-footer__cta" href="{{ route('website.schools') }}">Find your school</a>
                <a class="site-footer__cta" href="{{ route('website.demo') }}">Book a demo</a>
            </div>
            <small>© {{ now()->year }} {{ config('app.name', 'EduNexa') }}</small>
        </div>
        @foreach ($footerColumns as $heading => $links)
            <nav class="site-footer__col" aria-label="{{ $heading }} navigation">
                <strong>{{ $heading }}</strong>
                @foreach ($links as $destination => $linkLabel)
                    <a href="{{ route($destination) }}" @if (request()->routeIs($destination)) aria-current="page" @endif>{{ $linkLabel }}</a>
                @endforeach
            </nav>
        @endforeach
        <nav class="site-footer__col" aria-label="Access navigation">
            <strong>Access</strong>
            <a href="{{ route('login') }}">School sign in</a>
            <a href="{{ route('login', ['module' => 'platform'], false) }}">Platform sign in</a>
            <a href="{{ route('login', ['module' => 'vendor']) }}">Vendor sign in</a>
            <a href="{{ route('register', ['module' => 'vendor']) }}">Vendor registration</a>
            <a href="{{ route('school.register') }}">Register your school</a>
        </nav>
    </div>
    <div class="site-footer__bottom">
        <nav class="site-footer__legal" aria-label="Legal and utility">
            <a href="{{ route('website.privacy') }}">Privacy</a>
            <a href="{{ route('website.terms') }}">Terms</a>
            <a href="{{ route('website.accessibility') }}">Accessibility</a>
            <a href="{{ route('website.status') }}">System status</a>
            <a href="{{ route('website.sitemap') }}">Sitemap</a>
        </nav>
        <a class="site-footer__top" href="#content">Back to top <span aria-hidden="true">↑</span></a>
    </div>
</footer>

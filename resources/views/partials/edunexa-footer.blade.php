@php
    $siteSectionMap = [
        'home' => 'home',
        'website.features' => 'features',
        'website.feature' => 'feature',
        'website.solutions' => 'solutions',
        'website.pricing' => 'pricing',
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
            'platform.owner.home' => 'Platform owner',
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
            <a href="{{ route('login', ['module' => 'vendor']) }}">Vendor sign in</a>
            <a href="{{ route('register', ['module' => 'vendor']) }}">Vendor registration</a>
            <a href="{{ route('school.register') }}">Register your school</a>
        </nav>
    </div>
</footer>

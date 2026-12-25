<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $summary }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $label }} · {{ config('app.name', 'EduNexa') }}">
    <meta property="og:description" content="{{ $summary }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ asset('og-image.png') }}">
    <title>{{ $label }} · {{ config('app.name', 'EduNexa') }}</title>
    @include('partials.favicon')
    @include('partials.head-fonts')
    <script>document.documentElement.classList.add('js');</script>
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/public.css', 'resources/css/home.css', 'resources/css/site.css', 'resources/js/site.js'])
    @endif
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    'name' => config('app.name', 'EduNexa'),
                    'url' => url('/'),
                    'logo' => asset('favicon.svg'),
                ],
                [
                    '@type' => 'WebSite',
                    'name' => config('app.name', 'EduNexa'),
                    'url' => url('/'),
                    'publisher' => ['@type' => 'Organization', 'name' => config('app.name', 'EduNexa')],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $label, 'item' => url()->current()],
                    ],
                ],
            ],
        ], JSON_UNESCAPED_SLASHES) !!}
    </script>
</head>
@php
    $bodySectionMap = [
        'website.features' => 'features',
        'website.solutions' => 'solutions',
        'website.pricing' => 'pricing',
        'website.schools' => 'schools',
        'website.about' => 'about',
        'website.help-center' => 'help',
        'website.contact' => 'contact',
        'website.demo' => 'demo',
        'website.privacy' => 'page',
        'website.terms' => 'page',
        'website.accessibility' => 'page',
    ];
    $bodySection = $bodySectionMap[request()->route()?->getName()] ?? 'page';
@endphp
<body class="edunexa-site" data-section="{{ $bodySection }}">
    @include('school-admin.partials.icons')
    <a class="skip-link" href="#content">Skip to content</a>
    @include('partials.home-announcement')
    @include('partials.edunexa-header')
    <main id="content">
        <nav class="site-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $label }}</span>
        </nav>
        <section class="edunexa-intro" aria-labelledby="page-title">
            <div data-reveal>
                <small class="edunexa-home-kicker"><i aria-hidden="true"></i>School management / Cloud ERP</small>
                <h1 id="page-title">{{ $title }}</h1>
                <p>{{ $summary }}</p>
                <div class="edunexa-intro-actions">
                    <a href="{{ $primaryUrl ?? route('home').'#portals' }}">{{ $primaryLabel ?? 'Get started' }}</a>
                    <a href="{{ request()->routeIs('website.features') ? '#explore' : route('website.features') }}">Explore features</a>
                </div>
            </div>
            <aside data-reveal>
                <h2>School overview</h2>
                <p>Choose your workspace to view your school activity — or see EduNexa with your own school first.</p>
                <div class="edunexa-workspaces">
                    <a href="{{ route('login', ['module' => 'student'], false) }}">Student portal</a>
                    <a href="{{ route('login', ['module' => 'parent'], false) }}">Parent portal</a>
                    <a href="{{ route('website.demo') }}">Book a demo</a>
                </div>
            </aside>
        </section>
        @include('partials.home-spectrum')
        <section class="edunexa-explore" id="explore">
            @section('explore')
            <span class="edunexa-home-kicker"><i aria-hidden="true"></i>Explore</span>
            <h2>Explore {{ strtolower($label) }}</h2>
            @if (count($cards) > 2)
                <nav class="page-toc" aria-label="On this page">
                    <span class="page-toc__label">On this page</span>
                    @foreach ($cards as $tocCard)
                        <a href="#{{ Str::slug($tocCard[0]) ?: 'section' }}">{{ $tocCard[0] }}</a>
                    @endforeach
                </nav>
            @endif
            <div class="site-cards">
                @foreach ($cards as [$heading, $description, $destination])
                    @php
                        if ($destination && str_contains($destination, ':')) {
                            [$routeName, $routeParam] = explode(':', $destination, 2);
                            $href = route($routeName, $routeParam);
                        } elseif ($destination && str_contains($destination, '?')) {
                            $href = url($destination);
                        } elseif ($destination) {
                            $href = route($destination);
                        } else {
                            $href = null;
                        }
                    @endphp
                    <article class="site-card" data-reveal>
                        <small class="edunexa-card-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</small>
                        <h3 id="{{ Str::slug($heading) ?: 'section-'.$loop->iteration }}">
                            @if ($destination)
                                <a href="{{ $href }}">{{ $heading }}</a>
                            @else
                                {{ $heading }}
                            @endif
                        </h3>
                        <p>{{ $description }}</p>
                        @if ($destination)
                            <a class="site-card__arrow" href="{{ $href }}" aria-label="Explore: {{ $heading }}">Explore <span aria-hidden="true">→</span></a>
                        @endif
                    </article>
                @endforeach
            </div>
            @show
        </section>
        @if (request()->routeIs(['website.privacy', 'website.terms', 'website.accessibility']))
            <section class="feature-cta" data-reveal style="margin:0 clamp(1rem,3.34vw,3rem) clamp(2rem,4vw,3.5rem)" aria-labelledby="legal-cta-title">
                <div>
                    <h2 id="legal-cta-title">Questions about this policy?</h2>
                    <p>Our team replies to school enquiries — or see EduNexa live first.</p>
                </div>
                <div class="feature-cta__actions">
                    <a class="feature-btn feature-btn--light" href="{{ route('website.demo') }}">Book a demo</a>
                    <a class="feature-cta__pricing" href="{{ route('website.contact') }}">Contact us <span aria-hidden="true">→</span></a>
                </div>
            </section>
        @endif
        @yield('workspaces')
    </main>
    @include('partials.edunexa-footer')
    @include('partials.workspace-toast-flash')
</body>
</html>

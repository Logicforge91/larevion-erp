<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $feature['summary'] }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $feature['title'] }} · {{ config('app.name', 'EduNexa') }}">
    <meta property="og:description" content="{{ $feature['summary'] }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ asset('og-image.png') }}">
    <title>{{ $feature['title'] }} · {{ config('app.name', 'EduNexa') }}</title>
    @include('partials.favicon')
    @include('partials.head-fonts')
    <script>document.documentElement.classList.add('js');</script>
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/public.css', 'resources/css/home.css', 'resources/css/site.css', 'resources/js/site.js'])
    @endif
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Features', 'item' => route('website.features')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $feature['label'], 'item' => url()->current()],
            ],
        ], JSON_UNESCAPED_SLASHES) !!}
    </script>
</head>
<body class="edunexa-site feature-page" data-section="feature-{{ $slug }}">
    @include('school-admin.partials.icons')
    <a class="skip-link" href="#content">Skip to content</a>
    @include('partials.home-announcement')
    @include('partials.edunexa-header')

    <main id="content" class="feature-shell">
        <nav class="feature-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('website.features') }}">Features</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $feature['label'] }}</span>
        </nav>

        @include('partials.home-spectrum')

        <div class="feature-layout">
            <aside class="feature-nav" aria-label="All features">
                <strong>All features</strong>
                @foreach ($allFeatures as $featureSlug => $item)
                    <a href="{{ route('website.feature', $featureSlug) }}" @if ($featureSlug === $slug) aria-current="page" @endif>
                        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $item['icon'] }}" /></svg>
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <a class="feature-nav__all" href="{{ route('website.features') }}">Feature overview <span aria-hidden="true">→</span></a>
            </aside>

            <article class="feature-main">
                <header class="feature-hero" data-reveal>
                    <span class="feature-hero__icon" aria-hidden="true"><svg class="icon"><use href="#icon-{{ $feature['icon'] }}" /></svg></span>
                    <p class="feature-hero__eyebrow edunexa-home-kicker"><i aria-hidden="true"></i>Feature · {{ $feature['label'] }}</p>
                    <h1>{{ $feature['title'] }}</h1>
                    <p class="feature-hero__summary">{{ $feature['summary'] }}</p>
                    <ul class="feature-roles" aria-label="Who uses {{ $feature['label'] }}">
                        @foreach ($feature['roles'] as $role)
                            <li>{{ $role }}</li>
                        @endforeach
                    </ul>
                    <div class="feature-hero__actions">
                        <a class="feature-btn feature-btn--primary" href="{{ route('website.demo') }}">Book a demo</a>
                        <a class="feature-btn feature-btn--ghost" href="{{ route('login', ['module' => $feature['module']]) }}">Open {{ $feature['module_label'] }} <span aria-hidden="true">→</span></a>
                    </div>
                </header>

                <section aria-labelledby="highlights-title">
                    <h2 id="highlights-title">What’s inside</h2>
                    <div class="feature-highlights">
                        @foreach ($feature['highlights'] as [$heading, $text])
                            <article class="feature-highlight-card" data-reveal>
                                <span class="feature-highlight-card__check" aria-hidden="true"><svg class="icon icon-sm"><use href="#icon-check" /></svg></span>
                                <h3>{{ $heading }}</h3>
                                <p>{{ $text }}</p>
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="feature-cta" data-reveal aria-labelledby="feature-cta-title">
                    <div>
                        <h2 id="feature-cta-title">See {{ $feature['label'] }} in your school</h2>
                        <p>A guided walkthrough takes about thirty minutes — bring your toughest workflow.</p>
                    </div>
                    <div class="feature-cta__actions">
                        <a class="feature-btn feature-btn--light" href="{{ route('website.demo') }}">Book a demo</a>
                        <a class="feature-cta__pricing" href="{{ route('website.pricing') }}">Compare plans <span aria-hidden="true">→</span></a>
                    </div>
                </section>

                <nav class="feature-pager" aria-label="More features">
                    @if ($previousFeature)
                        <a href="{{ route('website.feature', $previousFeature['slug']) }}"><span>Previous</span><strong>← {{ $previousFeature['label'] }}</strong></a>
                    @else
                        <span aria-hidden="true"></span>
                    @endif
                    @if ($nextFeature)
                        <a class="feature-pager__next" href="{{ route('website.feature', $nextFeature['slug']) }}"><span>Next</span><strong>{{ $nextFeature['label'] }} →</strong></a>
                    @endif
                </nav>
            </article>
        </div>
    </main>

    @include('partials.edunexa-footer')
    @include('partials.workspace-toast-flash')
</body>
</html>

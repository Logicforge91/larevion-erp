<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Current operational status of {{ config('app.name', 'EduNexa') }} services.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="System status · {{ config('app.name', 'EduNexa') }}">
    <meta property="og:description" content="Current operational status of {{ config('app.name', 'EduNexa') }} services.">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ asset('og-image.png') }}">
    <title>System status · {{ config('app.name', 'EduNexa') }}</title>
    @include('partials.favicon')
    @include('partials.head-fonts')
    <script>document.documentElement.classList.add('js');</script>
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/public.css', 'resources/css/home.css', 'resources/css/site.css', 'resources/js/site.js'])
    @endif
</head>
<body class="edunexa-site" data-section="status">
    @include('school-admin.partials.icons')
    <a class="skip-link" href="#content">Skip to content</a>
    @include('partials.home-announcement')
    @include('partials.edunexa-header')
    <main id="content">
        <section class="edunexa-intro" aria-labelledby="page-title">
            <div data-reveal>
                <small class="edunexa-home-kicker"><i aria-hidden="true"></i>School management / Cloud ERP</small>
                <h1 id="page-title">System status</h1>
                <p>Last checked {{ $checkedAt->format('d M Y H:i') }}.</p>
        </section>
        @include('partials.home-spectrum')
        @php($allOperational = $databaseOperational && $workspacesOperational)
        <section class="status-banner {{ $allOperational ? '' : 'status-banner--down' }}" data-reveal role="status" aria-labelledby="status-banner-title">
            <span class="status-banner__dot" aria-hidden="true"></span>
            <div class="status-banner__copy">
                <h2 id="status-banner-title">{{ $allOperational ? 'All services operational' : 'Some services are unavailable' }}</h2>
                <p>Last checked {{ $checkedAt->format('d M Y H:i') }}. If you are seeing an issue, try again shortly or contact support.</p>
            </div>
            <a class="status-banner__link" href="{{ route('website.help-center') }}">Visit the Help center</a>
        </section>
        <section class="edunexa-explore" id="explore">
            <h2>Services</h2>
            <div class="site-cards">
                <article class="site-card status-card" data-reveal>
                    <div class="status-card__head"><h3>Web application</h3><span class="status-pill status-pill--ok"><i aria-hidden="true"></i>Operational</span></div>
                    <p>The EduNexa website you are using right now.</p>
                </article>
                <article class="site-card status-card" data-reveal>
                    <div class="status-card__head"><h3>Database</h3><span class="status-pill {{ $databaseOperational ? 'status-pill--ok' : 'status-pill--down' }}"><i aria-hidden="true"></i>{{ $databaseOperational ? 'Operational' : 'Unavailable' }}</span></div>
                    <p>{{ $databaseOperational ? 'School data is being served normally.' : 'Unavailable — please try again shortly.' }}</p>
                </article>
                <article class="site-card status-card" data-reveal>
                    <div class="status-card__head"><h3>School workspaces</h3><span class="status-pill {{ $workspacesOperational ? 'status-pill--ok' : 'status-pill--down' }}"><i aria-hidden="true"></i>{{ $workspacesOperational ? 'Operational' : 'Unavailable' }}</span></div>
                    <p>{{ $workspacesOperational ? 'Portal sign-in and workspaces are available.' : 'Unavailable — please try again shortly.' }}</p>
                </article>
            </div>
            <p class="status-help-note">Experiencing an issue? <a href="{{ route('website.help-center') }}">Visit the Help center</a> or <a href="{{ route('website.contact') }}">contact support</a>.</p>
        </section>
    </main>
    @include('partials.edunexa-footer')
    @include('partials.workspace-toast-flash')
</body>
</html>

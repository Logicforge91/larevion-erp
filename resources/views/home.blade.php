<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B1630">
    <meta name="description" content="{{ config('app.name', 'Larevion') }} connects school operations, learning, families and finance in one modern platform.">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ config('app.name', 'Larevion') }} · The operating system for modern schools">
    <meta property="og:description" content="One connected platform for school operations, learning, families and finance.">
    <meta property="og:url" content="{{ route('home') }}">
    <meta name="twitter:card" content="summary_large_image">
    <title>{{ config('app.name', 'Larevion') }} · The operating system for modern schools</title>
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="larevion-home">
    @include('school-admin.partials.icons')

    <a class="larevion-home-skip-link" href="#platform-main-content">Skip to content</a>

    <header class="larevion-home-header">
        <a class="larevion-home-brand" href="{{ route('home', [], false) }}" aria-label="{{ config('app.name', 'Larevion') }} home">
            <span class="larevion-home-brand__mark"><svg class="icon"><use href="#icon-school"/></svg></span>
            <span class="larevion-home-brand__copy">{{ config('app.name', 'Larevion') }} <small>School OS</small></span>
        </a>
        <nav class="larevion-home-nav" aria-label="Main navigation">
            <a href="#platform">Platform</a>
            <a href="#features">Why Larevion</a>
            <a href="#portals">Portals</a>
            <a href="#security">Trust &amp; security</a>
            <a href="#super-admin">Platform owner</a>
        </nav>
        <div class="larevion-home-header__actions">
            <a class="larevion-home-text-link" href="#portals">Sign in</a>
            <a class="larevion-home-text-link" href="{{ route('website.demo', [], false) }}">Book a demo</a>
            <a class="larevion-home-header__button" href="{{ route('school.public', [], false) }}">Visit school website</a>
        </div>
    </header>

    <main id="platform-main-content">
        <section class="larevion-home-hero" id="platform">
            <div class="larevion-home-hero__copy">
                <span class="larevion-home-kicker"><i></i> The modern school operating system</span>
                <h1>Make every school day feel <em>more connected.</em></h1>
                <p>One beautifully simple platform for the people who make school happen — from the first bell to the last update home.</p>
                <div class="larevion-home-hero__actions">
                    <a class="larevion-home-button larevion-home-button--primary" href="#portals">Find your portal</a>
                    <a class="larevion-home-button larevion-home-button--quiet" href="#features">Explore the platform</a>
                </div>
                <div class="larevion-home-assurances" aria-label="Platform highlights">
                    <span><svg class="icon icon-sm"><use href="#icon-check"/></svg>Built for every role</span>
                    <span><svg class="icon icon-sm"><use href="#icon-shield"/></svg>Secure by design</span>
                    <span><svg class="icon icon-sm"><use href="#icon-users"/></svg>One connected community</span>
                </div>
            </div>

            <div class="larevion-home-hero__visual" aria-label="Larevion school workspace preview">
                <div class="larevion-home-hero__glow"></div>
                <div class="larevion-home-orbit larevion-home-orbit--one"></div>
                <div class="larevion-home-orbit larevion-home-orbit--two"></div>
                <div class="larevion-dashboard-card">
                    <div class="larevion-dashboard-card__top">
                        <div class="larevion-dashboard-card__window"><i></i><i></i><i></i></div>
                        <span>School workspace</span>
                        <b><i></i>LIVE</b>
                    </div>
                    <div class="larevion-dashboard-card__body">
                        <aside class="larevion-dashboard-card__rail" aria-hidden="true">
                            <strong><svg class="icon icon-sm"><use href="#icon-school"/></svg></strong>
                            <i class="is-active"></i><i></i><i></i><i></i><i></i>
                            <span></span>
                        </aside>
                        <div class="larevion-dashboard-card__content">
                            <div class="larevion-dashboard-card__welcome">
                                <div><span>MONDAY, 12 OCTOBER 2026</span><strong>Good morning, Amina</strong></div>
                                <span class="larevion-dashboard-avatar">AM</span>
                            </div>
                            <div class="larevion-dashboard-card__metrics">
                                <div><span class="larevion-dashboard-icon is-indigo"><svg class="icon icon-sm"><use href="#icon-student"/></svg></span><small>Attendance</small><strong>94.8%</strong><em>+2.4% this month</em></div>
                                <div><span class="larevion-dashboard-icon is-teal"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><small>Tasks completed</small><strong>128</strong><em>Across 8 teams</em></div>
                                <div><span class="larevion-dashboard-icon is-peach"><svg class="icon icon-sm"><use href="#icon-heart"/></svg></span><small>Family updates</small><strong>36</strong><em>Ready to share</em></div>
                            </div>
                            <div class="larevion-dashboard-card__lower">
                                <div class="larevion-dashboard-card__chart">
                                    <div class="larevion-dashboard-card__section-label"><strong>School pulse</strong><small>Last 7 days</small></div>
                                    <div class="larevion-dashboard-card__bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
                                    <div class="larevion-dashboard-card__labels"><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span></div>
                                </div>
                                <div class="larevion-dashboard-card__agenda">
                                    <div class="larevion-dashboard-card__section-label"><strong>Today</strong><small>4 items</small></div>
                                    <div><i class="is-teal"></i><span><strong>Staff briefing</strong><small>08:30 · Main hall</small></span></div>
                                    <div><i class="is-indigo"></i><span><strong>Grade 8 results</strong><small>10:15 · Review</small></span></div>
                                    <div><i class="is-peach"></i><span><strong>Parent circle</strong><small>16:00 · Online</small></span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <span class="larevion-home-float larevion-home-float--families"><i><svg class="icon icon-sm"><use href="#icon-heart"/></svg></i><span><b>Families in the loop</b><small>Update shared just now</small></span></span>
                <span class="larevion-home-float larevion-home-float--secure"><i><svg class="icon icon-sm"><use href="#icon-shield"/></svg></i><span><b>Private by default</b><small>Role-based access</small></span></span>
            </div>
        </section>

        <section class="larevion-home-proof" aria-label="Larevion platform summary">
            <div><strong>One shared source of truth</strong><span>for every part of the school day</span></div>
            <div><strong>11 connected workspaces</strong><span>from admissions to the school store</span></div>
            <div><strong>Built for real people</strong><span>clear enough for busy school teams</span></div>
            <div><strong>Ready when you are</strong><span>web and mobile-friendly access</span></div>
        </section>

        <section class="larevion-home-section larevion-home-section--features" id="features">
            <div class="larevion-home-section__heading">
                <div><span class="larevion-home-kicker">WHY LAREVION</span><h2>Less chasing.<br><em>More teaching.</em></h2></div>
                <p>Replace disconnected tools and hidden spreadsheets with a shared rhythm for your whole school community.</p>
            </div>
            <div class="larevion-home-feature-grid">
                <article class="larevion-home-feature-card larevion-home-feature-card--large">
                    <span class="larevion-home-feature-card__icon is-indigo"><svg class="icon"><use href="#icon-grid"/></svg></span>
                    <div><span class="larevion-home-feature-card__eyebrow">One calm command centre</span><h3>See the whole school at a glance.</h3><p>Bring academics, people, attendance, finance and daily operations into one clear workspace.</p></div>
                    <div class="larevion-home-feature-card__mini-grid"><span>Academics <b>96%</b></span><span>Operations <b>82%</b></span><span>Family loop <b>74%</b></span></div>
                </article>
                <article class="larevion-home-feature-card larevion-home-feature-card--teal">
                    <span class="larevion-home-feature-card__icon is-teal"><svg class="icon"><use href="#icon-users"/></svg></span>
                    <span class="larevion-home-feature-card__eyebrow">Everyone stays in step</span><h3>One community, better connected.</h3><p>Give families, teachers and leaders the right view of the same school story.</p>
                    <div class="larevion-home-avatar-stack"><i>AP</i><i>JR</i><i>SK</i><i>+8</i></div>
                </article>
                <article class="larevion-home-feature-card larevion-home-feature-card--peach">
                    <span class="larevion-home-feature-card__icon is-peach"><svg class="icon"><use href="#icon-chart"/></svg></span>
                    <span class="larevion-home-feature-card__eyebrow">Decisions with signal</span><h3>Know what needs your attention.</h3><p>Turn everyday activity into useful, timely insight without adding more admin.</p>
                    <div class="larevion-home-sparkline"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
                </article>
            </div>
        </section>

        <section class="larevion-home-section larevion-home-section--roles" id="portals">
            <div class="larevion-home-section__heading">
                <div><span class="larevion-home-kicker">YOUR FRONT DOOR TO SCHOOL</span><h2>The right space for<br><em>every role.</em></h2></div>
                <p>Choose your secure portal below. Each workspace is focused, familiar and connected to the bigger picture.</p>
            </div>
            <div class="larevion-home-portal-tools" data-portal-finder>
                <label class="larevion-home-portal-search"><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-search"/></svg><span class="sr-only">Search portals</span><input type="search" placeholder="Search by role or workspace" autocomplete="off" data-portal-search></label>
                <div class="larevion-home-portal-filters" role="group" aria-label="Filter portals"><button type="button" class="is-active" data-portal-filter="all" aria-pressed="true">Everyone</button><button type="button" data-portal-filter="learner" aria-pressed="false">Learners &amp; families</button><button type="button" data-portal-filter="team" aria-pressed="false">School team</button></div>
                <span class="larevion-home-portal-count" data-portal-count aria-live="polite">{{ count($learnerPortals) + count($managementPortals) }} portals available</span>
            </div>
            <div class="larevion-home-role-grid larevion-home-role-grid--learners" data-portal-group-grid="learner">
                @foreach ($learnerPortals as $portal)
                    <article class="larevion-home-role-card larevion-home-role-card--{{ $portal['tone'] }}" data-portal-card data-portal-group="learner" data-portal-search-text="{{ strtolower($portal['label'].' '.$portal['description']) }}">
                        <span class="larevion-home-role-card__icon"><svg class="icon"><use href="#icon-{{ $portal['icon'] }}"/></svg></span>
                        <div><span class="larevion-home-role-card__label">FOR {{ strtoupper($portal['label']) }}S</span><h3>{{ $portal['label'] }} portal</h3><p>{{ $portal['description'] }}</p></div>
                        <div class="larevion-home-role-card__links"><a href="{{ $portal['login_url'] }}">Sign in</a>@if ($portal['register_url'])<a href="{{ $portal['register_url'] }}">Create account</a>@endif</div>
                    </article>
                @endforeach
            </div>
            <div class="larevion-home-team-heading" data-portal-group-heading="team"><span class="larevion-home-kicker">SCHOOL TEAM</span><span>Focused workspaces for the people who keep everything moving.</span></div>
            <div class="larevion-home-role-grid larevion-home-role-grid--team" data-portal-group-grid="team">
                @foreach ($managementPortals as $portal)
                    <a class="larevion-home-team-card larevion-home-team-card--{{ $portal['tone'] }}" href="{{ $portal['login_url'] }}" data-portal-card data-portal-group="team" data-portal-search-text="{{ strtolower($portal['label'].' '.$portal['description']) }}">
                        <span class="larevion-home-team-card__icon"><svg class="icon icon-sm"><use href="#icon-{{ $portal['icon'] }}"/></svg></span>
                        <span><strong>{{ $portal['label'] }}</strong><small>{{ $portal['description'] }}</small></span>
                        <svg class="icon icon-sm larevion-home-team-card__mark"><use href="#icon-chevron-right"/></svg>
                    </a>
                @endforeach
            </div>
            <p class="larevion-home-portal-empty" data-portal-empty hidden>No matching portal found. Try a different role or workspace name.</p>
            <p class="larevion-home-role-note"><svg class="icon icon-sm"><use href="#icon-shield"/></svg> Staff accounts are provided by your school administrator.</p>
        </section>

        <section class="larevion-home-admin" id="super-admin" aria-labelledby="super-admin-title">
            <div class="larevion-home-admin__intro">
                <span class="larevion-home-kicker">PLATFORM ADMINISTRATION</span>
                <h2 id="super-admin-title">The view behind every school workspace.</h2>
                <p>For authorized {{ config('app.name', 'Larevion') }} platform owners who manage schools, subscriptions, vendors and network-wide health.</p>
            </div>
            <div class="larevion-home-admin__card">
                <span class="larevion-home-admin__icon"><svg class="icon"><use href="#icon-shield"/></svg></span>
                <div><strong>Platform Owner / Super Admin</strong><small>Govern the {{ config('app.name', 'Larevion') }} school network from one secure control center.</small></div>
                <a class="larevion-home-button larevion-home-button--light" href="{{ route('platform.owner.home', [], false) }}">Open platform gateway</a>
            </div>
        </section>

        <section class="larevion-home-trust" id="security">
            <div class="larevion-home-trust__mark"><svg class="icon"><use href="#icon-shield"/></svg></div>
            <div><span class="larevion-home-kicker">TRUST IS A FEATURE</span><h2>Built to keep school data in the right hands.</h2><p>Role-based access, secure workspaces and clear ownership help your community move with confidence.</p></div>
            <div class="larevion-home-trust__points"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg>Role-based access</span><span><svg class="icon icon-sm"><use href="#icon-check"/></svg>Private school workspaces</span><span><svg class="icon icon-sm"><use href="#icon-check"/></svg>Clear audit trails</span></div>
        </section>

        <section class="larevion-home-partner">
            <span class="larevion-home-partner__icon"><svg class="icon"><use href="#icon-store"/></svg></span>
            <div><span class="larevion-home-kicker">FOR SCHOOL SUPPLIERS</span><h2>Build better partnerships with schools.</h2><p>Manage products, orders, settlements and support from one vendor workspace.</p></div>
            <div class="larevion-home-partner__actions"><a class="larevion-home-button larevion-home-button--primary" href="{{ $vendorPortal['login_url'] }}">Vendor sign in</a><a href="{{ $vendorPortal['register_url'] }}">Apply as a vendor</a></div>
        </section>
    </main>

    <footer class="larevion-home-footer">
        <a class="larevion-home-footer__brand" href="{{ route('home', [], false) }}"><span class="larevion-home-brand__mark"><svg class="icon icon-sm"><use href="#icon-school"/></svg></span><span>{{ config('app.name', 'Larevion') }} <small>School OS</small></span></a>
        <span>© {{ $currentYear }} {{ config('app.name', 'Larevion') }}</span>
        <nav aria-label="Footer navigation"><a href="{{ route('school.public', [], false) }}">School website</a><a href="{{ route('platform.owner.home', [], false) }}">Platform owner</a></nav>
    </footer>
    @include('partials.workspace-toast-flash')
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#174B80">
    <meta name="description" content="{{ $content['summary'] }}">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ config('app.name', 'EduNexa') }} — One connected school platform">
    <meta property="og:description" content="{{ $content['summary'] }}">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ asset('og-image.png') }}">
    <title>{{ config('app.name', 'EduNexa') }} · School ERP — One connected school platform</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script>document.documentElement.classList.add('js');</script>
    @include('partials.head-fonts')
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@1,9..144,560;1,9..144,650&display=swap" rel="stylesheet">
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/home.css', 'resources/js/home.js'])
    @endif
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => config('app.name', 'EduNexa'),
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'description' => $content['summary'],
            'offers' => ['@type' => 'Offer', 'url' => route('website.pricing')],
        ], JSON_UNESCAPED_SLASHES) !!}
    </script>
    @if (! empty($content['faq']))
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => collect($content['faq'])->map(fn ($item) => [
                    '@type' => 'Question',
                    'name' => $item[0],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item[1]],
                ])->values()->all(),
            ], JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endif
</head>
@php
    $featureIcons = ['graduation', 'book', 'calculator', 'users', 'store', 'bell'];
    $featureTones = ['edunexa-home-feature-card--large', 'edunexa-home-feature-card--teal', 'edunexa-home-feature-card--peach'];
    $featureIconTones = ['is-indigo', 'is-teal', 'is-peach'];
    $featureLinks = [
        ['website.feature', 'admissions', 'Explore admissions', '#5B5BD6', '#4446B8', 'Admissions'],
        ['website.feature', 'academics', 'Explore academics', '#0B7168', '#0B7168', 'Academics'],
        ['website.feature', 'fees', 'Explore fees & accounting', '#B47A1E', '#8A5F14', 'Fees'],
        ['website.feature', 'hr-payroll', 'Explore HR & payroll', '#1B7FA8', '#146482', 'HR & payroll'],
        ['website.feature', 'library-transport', 'Explore library & transport', '#1E7A4F', '#17623F', 'Library & transport'],
        ['website.feature', 'communication', 'Explore communication', '#174B80', '#174B80', 'Communication'],
    ];
    $dayAccents = ['admissions' => '#5B5BD6', 'academics' => '#0B7168', 'fees' => '#8A5F14', 'hr-payroll' => '#146482', 'library-transport' => '#17623F', 'communication' => '#174B80'];
    $previewRoles = $content['preview_roles'] ?? [];
    $teamPortals = collect($managementPortals)->reject(fn ($portal) => ($portal['key'] ?? null) === 'platform')->values();
    $portalCount = count($learnerPortals) + count($teamPortals);
@endphp
<body class="edunexa-home" data-section="home">
    @include('school-admin.partials.icons')
    <a class="skip-link" href="#content">Skip to content</a>
    <div class="home-scroll-progress" data-home-progress aria-hidden="true"></div>

    <div class="public-school-announcement home-announcement" data-home-announcement>
        <span><i aria-hidden="true"></i>Early access</span>
        <span>{{ config('app.name', 'EduNexa') }} is under development — sign-in opens at launch.</span>
        <a href="{{ route('website.demo') }}">Join founding schools <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-arrow" /></svg></a>
        <button type="button" class="home-announcement__close" data-home-announcement-close aria-label="Dismiss announcement"><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-close" /></svg></button>
    </div>

    @include('partials.edunexa-header')

    <main id="content" tabindex="-1">
        <section class="edunexa-home-hero home-hero">
            <div class="edunexa-home-hero__copy home-hero__copy">
                <span class="edunexa-home-kicker home-hero__badge"><i aria-hidden="true"></i>{{ $content['eyebrow'] }}</span>
                <h1>
                    @foreach ($content['title_lines'] as $line)
                        @if ($loop->last)
                            <em>{{ $line }}</em>
                        @else
                            {{ $line }}<br>
                        @endif
                    @endforeach
                </h1>
                <p>{{ $content['summary'] }}</p>
                <div class="edunexa-home-hero__actions home-hero__actions">
                    <a class="edunexa-home-button edunexa-home-button--primary home-hero__cta" href="{{ route('website.demo') }}">Book a demo <span aria-hidden="true">→</span></a>
                    <a class="edunexa-home-button edunexa-home-button--quiet" href="{{ route('website.features') }}">Explore features</a>
                </div>
                <p class="home-hero__micro">A guided walkthrough for your school — no commitment, no card required.</p>
                <div class="edunexa-home-assurances home-hero__assurances">
                    <span><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-check" /></svg>Role-based workspaces</span>
                    <span><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-check" /></svg>Multi-school ready</span>
                    <span><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-check" /></svg>Secure sign-in</span>
                </div>
                <div class="home-hero__foot">
                    <span class="home-hero__avatars" aria-hidden="true"><i>P</i><i>T</i><i>A</i><i>+</i></span>
                    <span>
                        <a class="edunexa-home-hero__school-link" href="#schools">Already at a school? Find your school <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-arrow" /></svg></a>
                        <small>Principals, teachers, staff, students &amp; parents — each in their own workspace.</small>
                    </span>
                </div>
            </div>

            <div class="edunexa-home-hero__visual home-hero__visual">
                <div class="edunexa-home-hero__glow" aria-hidden="true"></div>
                <div class="edunexa-home-orbit edunexa-home-orbit--one" aria-hidden="true"></div>
                <div class="edunexa-home-orbit edunexa-home-orbit--two" aria-hidden="true"></div>
                <div class="home-hero__tilt" data-home-tilt>
                    <aside class="edunexa-dashboard-card home-preview-card" style="--preview-accent:{{ $previewRoles[0]['accent'] ?? '#174B80' }}" data-preview-card aria-label="{{ config('app.name', 'EduNexa') }} school overview preview">
                        <div class="edunexa-dashboard-card__top">
                            <span class="edunexa-dashboard-card__window" aria-hidden="true"><i></i><i></i><i></i></span>
                            <b><i aria-hidden="true"></i>School overview</b>
                            <span>Live totals</span>
                        </div>
                        @if (! empty($previewRoles))
                            <div class="edunexa-dashboard-card__tabs" role="group" aria-label="Preview as a role">
                                @foreach ($previewRoles as $roleIndex => $role)
                                    <button type="button" class="{{ $roleIndex === 0 ? 'is-active' : '' }}" data-preview-role="{{ $role['key'] }}" data-preview-role-label="{{ $role['label'] }}" data-preview-accent="{{ $role['accent'] }}" data-preview-headline="{{ $role['headline'] }}" data-preview-focus="{{ $role['focus'] }}" data-preview-priority="{{ implode(',', (array) ($role['priority'] ?? [])) }}" aria-pressed="{{ $roleIndex === 0 ? 'true' : 'false' }}">{{ $role['label'] }}</button>
                                @endforeach
                            </div>
                            <p class="home-preview-card__hint">Preview the workspace as a role — totals stay live.</p>
                        @endif
                        <div class="edunexa-dashboard-card__body">
                            <div class="edunexa-dashboard-card__rail" aria-hidden="true">
                                <strong>{{ strtoupper(substr(config('app.name', 'EduNexa'), 0, 1)) }}</strong>
                                <i class="is-active"></i><i></i><i></i><i></i>
                                <span></span>
                            </div>
                            <div class="edunexa-dashboard-card__content">
                                <div class="edunexa-dashboard-card__welcome">
                                    <div>
                                        <span data-preview-greeting>Good morning{{ ! empty($previewRoles) ? ' · '.$previewRoles[0]['label'].' view' : '' }}</span>
                                        <strong data-preview-headline>{{ $previewRoles[0]['headline'] ?? 'Your school day, at a glance' }}</strong>
                                    </div>
                                    <span class="edunexa-dashboard-avatar" aria-hidden="true">{{ strtoupper(substr(config('app.name', 'EduNexa'), 0, 1)) }}</span>
                                </div>
                                <div class="edunexa-dashboard-card__metrics">
                                    @foreach ($previewStats as $index => $stat)
                                        <div class="{{ $index === 0 ? 'is-focus' : '' }}" data-preview-metric>
                                            <span class="edunexa-dashboard-icon {{ $featureIconTones[$index % count($featureIconTones)] }}"><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-{{ $featureIcons[$index % count($featureIcons)] }}" /></svg></span>
                                            <small>{{ $stat['label'] }}</small>
                                            <strong data-countup="{{ $stat['value'] }}" aria-hidden="true">{{ $stat['value'] }}</strong><span class="sr-only">{{ $stat['value'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="edunexa-dashboard-card__lower">
                                    <div class="edunexa-dashboard-card__chart">
                                        <div class="edunexa-dashboard-card__section-label"><strong>Recent attendance</strong><small>Last days</small></div>
                                        <div class="edunexa-dashboard-card__bars" role="img" aria-label="Recent attendance">
                                            @forelse ($previewBars as $bar)
                                                <i style="height:{{ max($bar['width'], 8) }}%" title="{{ $bar['label'] }}: {{ $bar['width'] }}%"></i>
                                            @empty
                                                <i style="height:35%"></i><i style="height:55%"></i><i style="height:47%"></i><i style="height:70%"></i>
                                            @endforelse
                                        </div>
                                        <div class="edunexa-dashboard-card__labels" aria-hidden="true">
                                            @foreach ($previewBars as $bar)<span>{{ $bar['label'] }}</span>@endforeach
                                        </div>
                                    </div>
                                    <div class="edunexa-dashboard-card__agenda" data-preview-agenda>
                                        <div class="edunexa-dashboard-card__section-label"><strong>Upcoming tasks</strong><small>Today</small></div>
                                        @foreach (array_slice($previewTasks, 0, 3) as $taskIndex => $task)
                                            <div>
                                                <i class="{{ $featureIconTones[$taskIndex % count($featureIconTones)] === 'is-indigo' ? 'is-teal' : $featureIconTones[$taskIndex % count($featureIconTones)] }}"></i>
                                                <span><strong>{{ $task }}</strong><small>School workspace</small></span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </aside>
                </div>
                <div class="edunexa-home-float edunexa-home-float--families home-float-chip" aria-hidden="true">
                    <i><svg class="icon icon-sm"><use href="#icon-users" /></svg></i>
                    <span><b>Families connected</b><small>Homework, fees &amp; notices</small></span>
                </div>
                <div class="edunexa-home-float edunexa-home-float--secure home-float-chip" aria-hidden="true">
                    <i><svg class="icon icon-sm"><use href="#icon-shield" /></svg></i>
                    <span><b>Role-based access</b><small>Scoped to your school</small></span>
                </div>
            </div>

            <a class="home-hero__scroll" href="#features" aria-label="Scroll to features">
                <span aria-hidden="true"></span>
                <small>See what’s inside</small>
            </a>
        </section>

        <nav class="home-spectrum-ribbon home-spectrum" aria-label="Explore EduNexa features">
            @foreach ($featureLinks as $link)
                <a class="home-spectrum-ribbon__segment" style="--ribbon-accent:{{ $link[3] }};--ribbon-ink:{{ $link[4] }}" href="{{ route($link[0], $link[1]) }}" aria-label="{{ $link[2] }}"><span aria-hidden="true">{{ $link[5] }}</span></a>
            @endforeach
        </nav>

        <section class="edunexa-home-proof home-proof" id="pricing" aria-label="Platform overview and pricing" data-reveal>
            @foreach ($content['stats'] as $stat)
                <div><strong>{{ $stat[0] }}</strong><span>{{ $stat[1] }}</span></div>
            @endforeach
            <div><strong>Transparent plans</strong><span><a href="{{ route('website.pricing') }}">Compare pricing</a> — plans grow with your school.</span></div>
        </section>

        <section class="edunexa-home-section" id="features">
            <div class="edunexa-home-section__heading" data-reveal>
                <div>
                    <span class="edunexa-home-kicker"><i aria-hidden="true"></i>01 · Features</span>
                    <h2>{{ $content['features_title'] }}</h2>
                </div>
                <p>{{ $content['features_summary'] }} <a href="{{ route('website.features') }}">See everything in Features</a>.</p>
            </div>
            <div class="edunexa-home-feature-grid home-feature-grid">
                @foreach ($content['features'] as $index => $feature)
                    @php
                        $link = $featureLinks[$index % count($featureLinks)];
                    @endphp
                    <article class="edunexa-home-feature-card home-feature-card {{ $featureTones[$index % count($featureTones)] }}" data-reveal style="--reveal-delay:{{ $index * 70 }}ms;--card-accent:{{ $link[3] }}">
                        <span class="edunexa-home-feature-card__icon {{ $featureIconTones[$index % count($featureIconTones)] }}"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $featureIcons[$index % count($featureIcons)] }}" /></svg></span>
                        <span class="edunexa-home-feature-card__eyebrow">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <h3>{{ $feature[0] }}</h3>
                        <p>{{ $feature[1] }}</p>
                        <a class="edunexa-home-feature-card__link" href="{{ route($link[0], $link[1]) }}">{{ $link[2] }} <span class="home-feature-card__arrow" aria-hidden="true">→</span></a>
                    </article>
                @endforeach
            </div>
            @if (! empty($content['day_steps']))
                <div class="home-day" data-reveal>
                    <div class="home-day__heading">
                        <div>
                            <span class="edunexa-home-kicker"><i aria-hidden="true"></i>A day in EduNexa</span>
                            <h3>{{ $content['day_title'] ?? 'A day in EduNexa' }}</h3>
                        </div>
                        <p>{{ $content['day_summary'] ?? '' }}</p>
                    </div>
                    <ol class="home-day__steps">
                        @foreach ($content['day_steps'] as $stepIndex => $step)
                            <li>
                                <a class="home-day__step" style="--day-accent:{{ $dayAccents[$step[3] ?? ''] ?? '#174B80' }};--reveal-delay:{{ $stepIndex * 80 }}ms" data-reveal href="{{ route('website.feature', $step[3]) }}" aria-label="{{ $step[0] }}: {{ $step[1] }} — explore the feature">
                                    <time>{{ $step[0] }}</time>
                                    <h4>{{ $step[1] }}</h4>
                                    <p>{{ $step[2] }}</p>
                                    <span aria-hidden="true">Explore →</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </section>

        <section class="edunexa-home-section home-portals-section" id="portals">
            <div data-portal-finder>
                <div class="edunexa-home-section__heading" data-reveal>
                    <div>
                        <span class="edunexa-home-kicker"><i aria-hidden="true"></i>02 · Workspaces</span>
                        <h2>A workspace for <em>every role</em></h2>
                    </div>
                    <p>Sign in to see the features assigned by your school or platform administrator.</p>
                </div>

                <div class="edunexa-home-portal-tools home-portal-tools" data-reveal>
                    <label class="edunexa-home-portal-search">
                        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-search" /></svg>
                        <input type="search" data-portal-search placeholder="Find your portal…" aria-label="Search portals">
                        <kbd aria-hidden="true">/</kbd>
                    </label>
                    <div class="edunexa-home-portal-filters" role="group" aria-label="Filter portals">
                        <button type="button" class="is-active" data-portal-filter="all" aria-pressed="true">All portals</button>
                        <button type="button" data-portal-filter="learner" aria-pressed="false">Learners &amp; families</button>
                        <button type="button" data-portal-filter="team" aria-pressed="false">School teams</button>
                    </div>
                    <span class="edunexa-home-portal-count" data-portal-count aria-live="polite">{{ $portalCount }} portals available</span>
                </div>
            </div>

            <div class="edunexa-home-team-heading" data-portal-group-heading="learner" data-reveal>
                <h3>Learners &amp; families</h3>
                <span>Student and parent workspaces</span>
            </div>
            <div class="edunexa-home-role-grid edunexa-home-role-grid--learners" data-portal-group-grid="learner">
                @foreach ($learnerPortals as $portal)
                    <article class="edunexa-home-role-card home-portal-card edunexa-home-role-card--{{ $portal['tone'] }}" data-portal-card data-reveal data-portal-group="learner" data-portal-search-text="{{ strtolower(($portal['label'] ?? '') . ' ' . ($portal['tagline'] ?? $portal['description'] ?? '') . ' learner family') }}">
                        <span class="edunexa-home-role-card__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $portal['icon'] ?? 'users' }}" /></svg></span>
                        <span>
                            <span class="edunexa-home-role-card__label">{{ $portal['key'] === 'student' ? 'For students' : 'For families' }}</span>
                            <h3>{{ $portal['label'] }}</h3>
                            <p>{{ $portal['tagline'] ?? $portal['description'] }}</p>
                        </span>
                        <span class="edunexa-home-role-card__links">
                            <a href="{{ $portal['login_url'] }}">Sign in <span aria-hidden="true">→</span></a>
                        </span>
                    </article>
                @endforeach
            </div>

            <div class="edunexa-home-team-heading" data-portal-group-heading="team" data-reveal>
                <h3>School teams</h3>
                <span>Leadership, teaching and operations</span>
            </div>
            <div class="edunexa-home-role-grid edunexa-home-role-grid--team" data-portal-group-grid="team">
                @foreach ($teamPortals as $portal)
                    <a class="edunexa-home-team-card home-portal-card edunexa-home-team-card--{{ $portal['tone'] }}" href="{{ $portal['login_url'] }}" data-portal-card data-reveal data-portal-group="team" data-portal-search-text="{{ strtolower(($portal['label'] ?? '') . ' ' . ($portal['tagline'] ?? $portal['description'] ?? '') . ' team staff') }}">
                        <span class="edunexa-home-team-card__icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $portal['icon'] ?? 'users' }}" /></svg></span>
                        <span>
                            <strong>{{ $portal['label'] }}</strong>
                            <small>{{ $portal['tagline'] ?? $portal['description'] }}</small>
                        </span>
                        <span class="edunexa-home-team-card__mark" aria-hidden="true"><svg class="icon icon-sm"><use href="#icon-arrow" /></svg></span>
                    </a>
                @endforeach
            </div>

            <p class="edunexa-home-portal-empty" data-portal-empty hidden>No portal matches your search. <a href="{{ route('website.help-center') }}">Visit the Help center</a> for access help.</p>

            <p class="edunexa-home-role-note">
                <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-shield" /></svg>
                Access is granted by your school administrator — your data stays scoped to your workspace.
                <a href="{{ route('website.help-center') }}">Need help signing in?</a>
            </p>
        </section>

        <section class="edunexa-home-admin home-admin" data-reveal>
            <div class="edunexa-home-admin__intro">
                <span class="edunexa-home-kicker"><i aria-hidden="true"></i>03 · Platform owner</span>
                <h2>Run the school network from one place.</h2>
                <p>Governance for tenant workspaces, onboarding, subscriptions and marketplace operations lives behind platform sign-in — one unified workspace, no separate platform home page.</p>
            </div>
            <div class="edunexa-home-admin__card">
                <span class="edunexa-home-admin__icon"><svg class="icon" aria-hidden="true"><use href="#icon-shield" /></svg></span>
                <div>
                    <strong>Platform administration</strong>
                    <small>Restricted to authorized platform administrators. Schools use their own role workspaces above.</small>
                </div>
                <a class="edunexa-home-button edunexa-home-button--light" href="{{ route('login', ['module' => 'platform'], false) }}">Platform sign in <span aria-hidden="true">→</span></a>
            </div>
        </section>

        <section class="edunexa-home-trust home-trust" data-reveal>
            <span class="edunexa-home-trust__mark"><svg class="icon" aria-hidden="true"><use href="#icon-shield" /></svg></span>
            <div>
                <span class="edunexa-home-kicker"><i aria-hidden="true"></i>04 · Trust &amp; security</span>
                <h2>Every school’s data stays in its own workspace.</h2>
                <p>Tenant-scoped records and permission-aware workspaces mean people only see what their role allows — from principals to parents.</p>
            </div>
            <ul class="edunexa-home-trust__points home-trust__points">
                <li><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-check" /></svg>Tenant-scoped school data</li>
                <li><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-check" /></svg>Permission-aware role workspaces</li>
                <li><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-check" /></svg><a href="{{ route('website.status') }}">Live system status</a></li>
            </ul>
        </section>

        <section class="edunexa-home-section home-schools" id="schools">
            <div class="edunexa-home-section__heading" data-reveal>
                <div>
                    <span class="edunexa-home-kicker"><i aria-hidden="true"></i>05 · For schools</span>
                    <h2>Find your school, or bring {{ config('app.name', 'EduNexa') }} home</h2>
                </div>
                <p>Two simple paths: existing members sign in with their school code; new schools talk to us about onboarding.</p>
            </div>
            <div class="home-schools__grid">
                <article class="home-path-card home-school-card" data-reveal>
                    <span class="home-path-card__step" aria-hidden="true">Step 1</span>
                    <h3>Already part of a school?</h3>
                    <p>Enter the school code shared by your administrator to continue to your workspace sign-in.</p>
                    <form class="home-school-form" action="{{ route('login') }}" method="get">
                        <label class="sr-only" for="school-code">School code</label>
                        <input id="school-code" name="school_slug" placeholder="Enter school code" required maxlength="150" autocomplete="off" aria-describedby="school-code-hint">
                        <button class="edunexa-home-button edunexa-home-button--primary" type="submit">Continue <span aria-hidden="true">→</span></button>
                    </form>
                    <p class="home-path-card__hint" id="school-code-hint">Forgot your code? Ask your school administrator, or <a href="{{ route('website.help-center') }}">read the access help</a>.</p>
                </article>
                <article class="home-path-card home-school-card" data-reveal style="--reveal-delay:90ms">
                    <span class="home-path-card__step" aria-hidden="true">Step 2</span>
                    <h3>Bring {{ config('app.name', 'EduNexa') }} to your school</h3>
                    <p>Explore modules, discuss onboarding and see a guided walkthrough tailored to your campuses and workflows.</p>
                    <ol class="home-path-card__steps">
                        <li>Book a short demo</li>
                        <li>Pick the modules you need</li>
                        <li>Onboard your first school</li>
                    </ol>
                    <div class="home-path-card__actions">
                        <a class="edunexa-home-button edunexa-home-button--primary" href="{{ route('website.demo') }}">Book a demo</a>
                        <a href="{{ route('website.pricing') }}">Compare plans <span aria-hidden="true">→</span></a>
                    </div>
                </article>
            </div>
        </section>

        @if (! empty($content['faq']))
            <section class="edunexa-home-section home-faq-section" id="faq" style="padding-top:0">
                <div class="edunexa-home-section__heading" data-reveal>
                    <div>
                        <span class="edunexa-home-kicker"><i aria-hidden="true"></i>06 · FAQ</span>
                        <h2>{{ $content['faq_title'] ?? 'Questions, answered' }}</h2>
                    </div>
                    <p>Still curious? <a href="{{ route('website.help-center') }}">Visit the Help center</a> or <a href="{{ route('website.contact') }}">talk to our team</a>.</p>
                </div>
                <div class="public-school-faq-list home-faq-list" data-home-faq data-reveal>
                    @foreach ($content['faq'] as $item)
                        <details>
                            <summary>{{ $item[0] }}</summary>
                            <p>{{ $item[1] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="edunexa-home-partner home-partner" data-reveal>
            <span class="edunexa-home-partner__icon"><svg class="icon" aria-hidden="true"><use href="#icon-school" /></svg></span>
            <div>
                <span class="edunexa-home-kicker"><i aria-hidden="true"></i>For school leaders</span>
                <h2>See EduNexa in action</h2>
                <p>Request a guided walkthrough — no commitment, just a clearer school day.</p>
            </div>
            <div class="edunexa-home-partner__actions">
                <a class="edunexa-home-button edunexa-home-button--primary" href="{{ route('website.demo') }}">Book a demo <span aria-hidden="true">→</span></a>
                <a href="{{ route('website.contact') }}">Talk to our team <span aria-hidden="true">→</span></a>
            </div>
        </section>

        <aside class="home-services-strip" aria-label="Laravel development services">
            <span><span class="home-services-strip__label">Laravel services</span> · <strong>Need a Laravel website?</strong> Professional website development services using the Laravel framework — thank you for your time and consideration.</span>
            <a href="mailto:logicforge073@gmail.com?subject=Laravel%20website%20development%20enquiry">logicforge073@gmail.com <span aria-hidden="true">↗</span></a>
        </aside>
    </main>

    <button type="button" class="home-back-to-top" data-home-top aria-label="Back to top" hidden>
        <svg class="icon icon-sm" aria-hidden="true"><use href="#icon-chevron" /></svg>
    </button>

    @include('partials.edunexa-footer')
    @include('partials.workspace-toast-flash')
</body>
</html>

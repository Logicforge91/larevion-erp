<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    @php
        $seoDescription = data_get($brandingSettings, 'hero_description') ?: 'A connected learning community where every learner is known, supported and ready for what comes next.';
        $schoolSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'School',
            'name' => $schoolName,
            'url' => request()->url(),
            'description' => $seoDescription,
            'logo' => $logoPath ? asset($logoPath) : null,
            'email' => $contactEmail,
            'telephone' => $contactPhone,
            'address' => $contactAddress ? [
                '@type' => 'PostalAddress',
                'streetAddress' => $contactAddress,
            ] : null,
        ];
        $seoFaqs = collect(data_get($brandingSettings, 'faqs', []))
            ->filter(fn ($faq): bool => is_array($faq) && filled($faq['question'] ?? null) && filled($faq['answer'] ?? null))
            ->values();
        $faqSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $seoFaqs->map(fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['answer'],
                ],
            ])->all(),
        ];
    @endphp
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="{{ $secondaryColor }}">
        <meta name="description" content="{{ $seoDescription }}">
        <link rel="canonical" href="{{ request()->url() }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $schoolName }} · {{ config('app.name', 'Edunexa') }}">
        <meta property="og:description" content="{{ $seoDescription }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta name="twitter:card" content="summary_large_image">
        @if ($logoPath)
            <meta property="og:image" content="{{ asset($logoPath) }}">
        @endif
        <title>{{ $schoolName }} · {{ config('app.name', 'Edunexa') }}</title>
        <script type="application/ld+json">
            {!! json_encode($schoolSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
        </script>
        @if ($seoFaqs->isNotEmpty())
            <script type="application/ld+json">
                {!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
            </script>
        @endif
        <script>
            (() => {
                try {
                    const savedTheme = localStorage.getItem('edunexa-theme') || localStorage.getItem('larevion-theme');
                    document.documentElement.dataset.theme = savedTheme || 'light';
                } catch (error) {
                    document.documentElement.dataset.theme = 'light';
                }
            })();
        </script>
        @if ($hasViteAssets)
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="public-school-site public-school-site--2026">
        @include('school-admin.partials.icons')

        @php
            $homeUrl = route('school.public', $schoolSlug ? ['slug' => $schoolSlug] : [], false);
            $enquiryRoute = $schoolSlug ? 'school.public.enquiry.slug' : 'school.public.enquiry';
            $enquiryUrl = route($enquiryRoute, $schoolSlug ? ['slug' => $schoolSlug] : [], false);
            $initials = collect(explode(' ', $schoolName))->filter()->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') ?: 'LA';
            $tagline = data_get($brandingSettings, 'tagline') ?: 'Learning with purpose. Growing with confidence.';
            $heroTitle = data_get($brandingSettings, 'hero_title') ?: 'A school built for curious minds and confident futures.';
            $heroDescription = data_get($brandingSettings, 'hero_description') ?: 'A connected learning community where every learner is known, supported and ready for what comes next.';
            $aboutDescription = data_get($brandingSettings, 'about_description') ?: 'From the first welcome to the next big milestone, we give learners the care, challenge and confidence to find their own way forward.';
            $admissionsOpen = data_get($brandingSettings, 'admissions_open', true) !== false;
            $admissionsNote = data_get($brandingSettings, 'admissions_note') ?: 'Enquiries are open for the current academic year.';
            $testimonials = collect(data_get($brandingSettings, 'testimonials', []))
                ->filter(fn ($testimonial): bool => is_array($testimonial) && filled($testimonial['quote'] ?? null))
                ->values();
            $faqs = $seoFaqs;
            $admissionsTimeline = collect(data_get($brandingSettings, 'admissions_timeline', []))
                ->filter(fn ($timelineStep): bool => is_array($timelineStep) && filled($timelineStep['title'] ?? null))
                ->values();
            $openHouse = is_array(data_get($brandingSettings, 'open_house')) ? data_get($brandingSettings, 'open_house') : [];
            $openHouseDate = (string) data_get($openHouse, 'date', '');
            $pillars = collect(data_get($brandingSettings, 'pillars', []))
                ->filter(fn ($pillar): bool => is_array($pillar) && filled($pillar['title'] ?? null))
                ->values();
            if ($pillars->isEmpty()) {
                $pillars = collect([
                    ['icon' => 'heart', 'tone' => 'purple', 'kicker' => 'BELONGING', 'title' => 'Known by name', 'copy' => 'Warm relationships and thoughtful support help every learner feel safe enough to try, question and grow.'],
                    ['icon' => 'book', 'tone' => 'blue', 'kicker' => 'CURIOSITY', 'title' => 'Learning that travels', 'copy' => 'Strong foundations, creative thinking and real-world experiences make learning matter beyond the classroom.'],
                    ['icon' => 'users', 'tone' => 'green', 'kicker' => 'PARTNERSHIP', 'title' => 'Growing together', 'copy' => 'Families and educators share the same clear view, so the right encouragement arrives at the right time.'],
                ]);
            }
            $hasOpenHouse = filled(data_get($openHouse, 'title'))
                && ($openHouseDate === '' || (preg_match('/^\d{4}-\d{2}-\d{2}$/', $openHouseDate) === 1 && $openHouseDate >= now()->toDateString()));
        @endphp

        <a class="public-school-skip-link" href="#school-main-content">Skip to content</a>

        @if ($admissionsOpen)
            <div class="public-school-announcement" role="status" aria-label="Admissions announcement">
                <span><i></i> Admissions are open</span>
                <span>{{ $academicYear?->name ?: $admissionsNote }}</span>
                <a href="{{ $enquiryUrl }}">Start an enquiry <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a>
            </div>
        @endif

        <header class="public-school-header public-school-header--2026">
            <a class="public-school-brand public-school-brand--2026" href="{{ $homeUrl }}" aria-label="{{ $schoolName }} home">
                @if ($logoPath)
                    <img src="{{ asset($logoPath) }}" alt="{{ $schoolName }} logo" decoding="async" fetchpriority="high">
                @else
                    <span>{{ $initials }}</span>
                @endif
                <span class="public-school-brand__copy"><strong>{{ $schoolName }}</strong><small>Powered by {{ config('app.name', 'EduNexa') }}</small></span>
            </a>
            <nav class="public-school-nav public-school-nav--2026" aria-label="Public website navigation">
                <a href="{{ $homeUrl }}#about">Our story</a>
                <a href="{{ $homeUrl }}#learning">Learning</a>
                <a href="{{ $homeUrl }}#branches">Campuses</a>
                <a href="{{ $homeUrl }}#admissions">Admissions</a>
                @if ($testimonials->isNotEmpty())<a href="{{ $homeUrl }}#stories">Stories</a>@endif
                @if ($faqs->isNotEmpty())<a href="{{ $homeUrl }}#faqs">FAQs</a>@endif
                <a href="{{ $homeUrl }}#contact">Contact</a>
            </nav>
            <div class="public-school-header__actions public-school-header__actions--2026">
                <details class="public-school-portals">
                    <summary class="public-school-button public-school-button--quiet">Portal sign in <svg class="icon icon-sm"><use href="#icon-chevron" /></svg></summary>
                    <div class="public-school-portals__menu" aria-label="Choose a school portal">
                        <a href="{{ route('login', ['module' => 'parent'], false) }}">Parent portal</a>
                        <a href="{{ route('login', ['module' => 'student'], false) }}">Student portal</a>
                        <a href="{{ route('login', ['module' => 'teacher'], false) }}">Teacher portal</a>
                        <a href="{{ route('login', ['module' => 'school_admin'], false) }}">School team</a>
                    </div>
                </details>
                <a class="public-school-button public-school-button--primary" href="{{ $enquiryUrl }}">Enquire now <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a>
            </div>
        </header>

        <main id="school-main-content">
            <section class="public-school-hero public-school-hero--2026" id="home" aria-labelledby="school-hero-title">
                <div class="public-school-hero__copy">
                    <span class="public-school-eyebrow public-school-eyebrow--2026"><i></i>{{ $tagline }}</span>
                    <h1 id="school-hero-title">{{ $heroTitle }}</h1>
                    <p>{{ $heroDescription }}</p>
                    <div class="public-school-hero__actions">
                        <a class="public-school-button public-school-button--primary" href="{{ $enquiryUrl }}">Begin your journey <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a>
                        <a class="public-school-button public-school-button--quiet" href="#about">Discover {{ $schoolName }} <svg class="icon icon-sm"><use href="#icon-chevron" /></svg></a>
                    </div>
                    <div class="public-school-hero__promise" aria-label="School promise">
                        <span><svg class="icon icon-sm"><use href="#icon-check" /></svg>Every learner seen</span>
                        <span><svg class="icon icon-sm"><use href="#icon-shield" /></svg>A safe, connected community</span>
                    </div>
                </div>
                <div class="public-school-hero__visual" aria-label="A preview of the {{ $schoolName }} experience">
                    <div class="public-school-hero__sun"></div>
                    <div class="public-school-hero__ring public-school-hero__ring--one"></div>
                    <div class="public-school-hero__ring public-school-hero__ring--two"></div>
                    <div class="public-school-hero-card public-school-hero-card--2026">
                        <div class="public-school-hero-card__top"><span>THE SCHOOL DAY</span><i><b></b>Connected</i></div>
                        <div class="public-school-hero-card__mark">@if ($logoPath)<img src="{{ asset($logoPath) }}" alt="" decoding="async">@else<span>{{ $initials }}</span>@endif</div>
                        <strong>{{ $schoolName }}</strong>
                        <span>Learning, belonging and possibility — all in one place.</span>
                        <div class="public-school-hero-card__footer"><span>Current year</span><b>{{ $academicYear?->name ?: 'Now enrolling' }}</b></div>
                    </div>
                    <span class="public-school-float public-school-float--one"><i><svg class="icon icon-sm"><use href="#icon-heart" /></svg></i><span><b>Family partnership</b><small>Always in the loop</small></span></span>
                    <span class="public-school-float public-school-float--two"><i><svg class="icon icon-sm"><use href="#icon-chart" /></svg></i><span><b>Made for potential</b><small>Room to grow</small></span></span>
                </div>
            </section>

            <section class="public-school-proof" aria-label="{{ $schoolName }} at a glance">
                <div><strong>{{ $studentCount ? number_format($studentCount) : 'Growing' }}</strong><span>Learners in our community</span></div>
                <div><strong>{{ $branchCount ?: 'One' }}</strong><span>{{ $branchCount === 1 ? 'Welcoming campus' : 'Active campuses' }}</span></div>
                <div><strong>{{ $academicYear?->name ?: '2026' }}</strong><span>Current learning year</span></div>
                <div><strong>1:1</strong><span>One connected school story</span></div>
            </section>

            <section class="public-school-section public-school-section--2026" id="about">
                <div class="public-school-section-heading public-school-section-heading--split">
                    <div><span class="public-school-eyebrow public-school-eyebrow--2026">OUR STORY</span><h2>A place to become <em>more of yourself.</em></h2></div>
                    <p>{{ $aboutDescription }}</p>
                </div>
                <div class="public-school-feature-grid public-school-feature-grid--2026">
                    @foreach ($pillars as $pillar)
                        <article><span class="public-school-feature-icon public-school-feature-icon--{{ $pillar['tone'] ?? 'blue' }}"><svg class="icon"><use href="#icon-{{ $pillar['icon'] ?? 'book' }}" /></svg></span><span class="public-school-card-kicker">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }} · {{ $pillar['kicker'] ?? '' }}</span><h3>{{ $pillar['title'] }}</h3><p>{{ $pillar['copy'] ?? '' }}</p></article>
                    @endforeach
                </div>
            </section>

            @if ($testimonials->isNotEmpty())
                <section class="public-school-section public-school-section--2026 public-school-stories" id="stories" aria-labelledby="stories-title">
                    <div class="public-school-section-heading public-school-section-heading--split"><div><span class="public-school-eyebrow public-school-eyebrow--2026">FROM OUR COMMUNITY</span><h2 id="stories-title">A place families<br><em>feel at home.</em></h2></div><p>Hear from the people who know {{ $schoolName }} best.</p></div>
                    <div class="public-school-testimonial-grid">
                        @foreach ($testimonials as $testimonial)
                            <article class="public-school-testimonial-card"><span class="public-school-testimonial-card__mark">“</span><blockquote>{{ $testimonial['quote'] }}</blockquote><footer><strong>{{ $testimonial['name'] ?: 'School community member' }}</strong>@if (! empty($testimonial['role']))<span>{{ $testimonial['role'] }}</span>@endif</footer></article>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="public-school-section public-school-section--learning" id="learning">
                <div class="public-school-learning-panel">
                    <div class="public-school-learning-panel__copy"><span class="public-school-eyebrow public-school-eyebrow--light">LEARNING AT {{ strtoupper($schoolName) }}</span><h2>Big questions.<br><em>Bright possibilities.</em></h2><p>Our academic programme balances ambition with care. Learners build knowledge, voice and the confidence to use both.</p><a class="public-school-button public-school-button--light" href="{{ $enquiryUrl }}">Talk to admissions <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></div>
                    <div class="public-school-learning-board" aria-hidden="true"><span>THE WAY WE LEARN</span><strong>Wonder<br>→ Create<br>→ Share</strong><div><i></i><i></i><i></i><i></i><i></i></div></div>
                </div>
            </section>

            <section class="public-school-section public-school-section--2026" id="branches">
                <div class="public-school-section-heading public-school-section-heading--split"><div><span class="public-school-eyebrow public-school-eyebrow--2026">FIND YOUR WAY HERE</span><h2>One community,<br><em>close to home.</em></h2></div><p>Visit a campus, meet the team and see how {{ $schoolName }} makes each school day feel possible.</p></div>
                <div class="public-school-branch-grid public-school-branch-grid--2026">
                    @forelse ($branches as $branch)
                        <article><div class="public-school-branch-card__top"><span class="public-school-branch-code">{{ $branch->code }}</span><svg class="icon icon-sm"><use href="#icon-arrow" /></svg></div><h3>{{ $branch->name }}</h3><p>{{ $branch->address ?: 'Campus details will be published soon.' }}</p>@if ($branch->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $branch->phone) }}"><svg class="icon icon-sm"><use href="#icon-phone" /></svg>{{ $branch->phone }}</a>@endif</article>
                    @empty
                        <div class="public-school-empty public-school-empty--2026"><strong>Your school community starts here.</strong><span>Campus details will appear as soon as the school team publishes them.</span></div>
                    @endforelse
                </div>
            </section>

            @if ($admissionsTimeline->isNotEmpty())
                <section class="public-school-section public-school-section--2026 public-school-admissions-timeline" id="admissions" aria-labelledby="admissions-timeline-title">
                    <div class="public-school-section-heading public-school-section-heading--split"><div><span class="public-school-eyebrow public-school-eyebrow--2026">YOUR ADMISSIONS PATH</span><h2 id="admissions-timeline-title">A clear path to<br><em>your next chapter.</em></h2></div><p>Every school journey is personal. Here is what families can expect when they take the next step with {{ $schoolName }}.</p></div>
                    <div class="public-school-timeline-list">
                        @foreach ($admissionsTimeline as $index => $timelineStep)
                            <article class="public-school-timeline-step"><span class="public-school-timeline-step__number">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span><div><span class="public-school-timeline-step__date">{{ data_get($timelineStep, 'date') ?: 'Next step' }}</span><h3>{{ data_get($timelineStep, 'title') }}</h3><p>{{ data_get($timelineStep, 'description') ?: 'Our admissions team will guide your family through this step.' }}</p></div></article>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="public-school-admissions" id="{{ $admissionsTimeline->isNotEmpty() ? 'admissions-cta' : 'admissions' }}" aria-labelledby="admissions-title">
                <div><span class="public-school-eyebrow public-school-eyebrow--light">A SIMPLE NEXT STEP</span><h2 id="admissions-title">Ready to see what<br><em>could be possible?</em></h2><p>{{ $admissionsNote }}</p>@if ($hasOpenHouse)<div class="public-school-admissions__event"><span>UPCOMING EVENT</span><strong>{{ data_get($openHouse, 'title') }}</strong><small>{{ $openHouseDate ?: 'Date to be announced' }}</small>@if (filled(data_get($openHouse, 'note')))<p>{{ data_get($openHouse, 'note') }}</p>@endif</div>@endif</div>
                <div class="public-school-admissions__steps"><span><b>01</b>Tell us about your learner</span><span><b>02</b>Meet the school team</span><span><b>03</b>Find your next chapter</span></div>
                <a class="public-school-button public-school-button--light" href="{{ $enquiryUrl }}">Start an enquiry <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a>
            </section>

            @if ($faqs->isNotEmpty())
                <section class="public-school-section public-school-section--2026 public-school-faq" id="faqs" aria-labelledby="faqs-title">
                    <div class="public-school-section-heading public-school-section-heading--split"><div><span class="public-school-eyebrow public-school-eyebrow--2026">GOOD TO KNOW</span><h2 id="faqs-title">Questions,<br><em>made clearer.</em></h2></div><p>Everything you need for the next step in your admissions journey.</p></div>
                    <div class="public-school-faq-list">
                        @foreach ($faqs as $faq)
                            <details><summary>{{ $faq['question'] }}<svg class="icon icon-sm" aria-hidden="true"><use href="#icon-chevron" /></svg></summary><p>{{ $faq['answer'] }}</p></details>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="public-school-contact public-school-contact--2026" id="contact">
                <div><span class="public-school-eyebrow public-school-eyebrow--2026">COME AND SAY HELLO</span><h2>We would love to<br><em>hear from you.</em></h2><p>Ask a question, arrange a visit or begin your admissions journey with our team.</p></div>
                <div class="public-school-contact__details public-school-contact__details--2026">
                    @if ($contactEmail)<a href="mailto:{{ $contactEmail }}"><svg class="icon icon-sm"><use href="#icon-mail" /></svg>{{ $contactEmail }}</a>@endif
                    @if ($contactPhone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}"><svg class="icon icon-sm"><use href="#icon-phone" /></svg>{{ $contactPhone }}</a>@endif
                    <span><svg class="icon icon-sm"><use href="#icon-branch" /></svg>{{ $contactAddress ?: 'School address available from admissions' }}</span>
                    <a class="public-school-contact__cta" href="{{ $enquiryUrl }}">Contact admissions <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a>
                </div>
            </section>
        </main>

        <footer class="public-school-footer public-school-footer--2026"><a href="{{ $homeUrl }}"><span class="public-school-footer__mark">{{ $initials }}</span><span><strong>{{ $schoolName }}</strong><small>Powered by {{ config('app.name', 'EduNexa') }}</small></span></a><span>© {{ now()->year }} {{ $schoolName }}</span><a href="{{ route('home', [], false) }}">{{ config('app.name', 'EduNexa') }} <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></a></footer>
        @include('partials.workspace-toast-flash')
    </body>
</html>

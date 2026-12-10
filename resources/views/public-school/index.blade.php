<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#4F46E5">
        <meta name="description" content="{{ $school->name ?: 'School' }} public website">
        <title>{{ $school->name ?: 'School website' }} · Larevion ERP</title>
        <script>
            (() => { try { const saved = localStorage.getItem('larevion-theme'); document.documentElement.dataset.theme = saved || 'light'; } catch (error) { document.documentElement.dataset.theme = 'light'; } })();
        </script>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
        @endif
    </head>
    <body class="public-school-site">
        @include('school-admin.partials.icons')
        <header class="public-school-header">
            <a class="public-school-brand" href="{{ route('school.public', ['slug' => $schoolSlug ?: null]) }}" aria-label="{{ $school->name ?: 'School' }} home">
                @if ($school->logo_path)
                    <img src="{{ asset($school->logo_path) }}" alt="{{ $school->name }} logo">
                @else
                    <span>{{ collect(explode(' ', $school->name ?: 'School'))->filter()->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') ?: 'SC' }}</span>
                @endif
                <strong>{{ $school->name ?: 'School website' }}</strong>
            </a>
            <nav class="public-school-nav" aria-label="Public website navigation">
                <a href="{{ route('school.public', ['slug' => $schoolSlug ?: null]) }}">Home</a>
                <a href="{{ route('school.public', ['slug' => $schoolSlug ?: null, 'section' => 'about']) }}">About</a>
                <a href="{{ route('school.public', ['slug' => $schoolSlug ?: null, 'section' => 'academics']) }}">Academics</a>
                <a href="{{ route('school.public', ['slug' => $schoolSlug ?: null, 'section' => 'contact']) }}">Contact</a>
            </nav>
            <div class="public-school-header__actions">
                @if ($contactPhone)
                    <a class="public-school-phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}">{{ $contactPhone }}</a>
                @endif
                <details class="public-school-portals">
                    <summary class="public-school-button public-school-button--quiet">Portal sign in <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></summary>
                    <div class="public-school-portals__menu" aria-label="Choose a school portal">
                        <a href="{{ route('parent.login', [], false) }}">Parent portal</a>
                        <a href="{{ route('student.login', [], false) }}">Student portal</a>
                        <a href="{{ route('school-admin.login', [], false) }}">School Admin</a>
                        <a href="{{ route('principal.login', [], false) }}">Principal</a>
                        <a href="{{ route('teacher.login', [], false) }}">Teacher</a>
                        <a href="{{ route('hr.login', [], false) }}">HR</a>
                        <a href="{{ route('accountant.login', [], false) }}">Accountant</a>
                        <a href="{{ route('vendor.login', [], false) }}">Vendor</a>
                    </div>
                </details>
                <a class="public-school-button public-school-button--primary" href="{{ route('school-admin.admissions.create') }}">Enquire now</a>
            </div>
        </header>

        <main>
            <section class="public-school-hero">
                <div class="public-school-hero__copy">
                    <span class="public-school-eyebrow">{{ $academicYear?->name ?: 'Admissions and school information' }}</span>
                    <h1>Learning with purpose. Growing with confidence.</h1>
                    <p>Discover {{ $school->name ?: 'our school' }} and stay connected with the people, programmes and opportunities that help every learner thrive.</p>
                    <div class="public-school-hero__actions">
                        <a class="public-school-button public-school-button--primary" href="{{ route('school-admin.admissions.create') }}">Start an enquiry <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a>
                        <a class="public-school-button public-school-button--quiet" href="{{ route('school.public', ['slug' => $schoolSlug ?: null, 'section' => 'about']) }}">Explore our school</a>
                    </div>
                </div>
                <div class="public-school-hero__visual" aria-hidden="true"><span class="public-school-orb public-school-orb--one"></span><span class="public-school-orb public-school-orb--two"></span><div class="public-school-hero-card"><svg class="icon"><use href="#icon-graduation"/></svg><strong>{{ $school->students_count ?? 0 }}</strong><span>learners in the school workspace</span></div></div>
            </section>

            <section class="public-school-section public-school-section--intro" id="about">
                <div class="public-school-section-heading"><span class="public-school-eyebrow">ABOUT THE SCHOOL</span><h2>A connected school community</h2><p>One trusted place for families, learners and staff to find the information they need.</p></div>
                <div class="public-school-feature-grid">
                    <article><span class="public-school-feature-icon public-school-feature-icon--purple"><svg class="icon"><use href="#icon-school"/></svg></span><h3>Student-centred learning</h3><p>Clear academic pathways and supportive learning experiences for every stage.</p></article>
                    <article><span class="public-school-feature-icon public-school-feature-icon--blue"><svg class="icon"><use href="#icon-users"/></svg></span><h3>Family partnership</h3><p>Stay informed through secure communication, attendance and school updates.</p></article>
                    <article><span class="public-school-feature-icon public-school-feature-icon--green"><svg class="icon"><use href="#icon-chart"/></svg></span><h3>Progress you can see</h3><p>School teams use consistent records to support better academic decisions.</p></article>
                </div>
            </section>

            <section class="public-school-section public-school-section--academic" id="academics">
                <div class="public-school-section-heading"><span class="public-school-eyebrow">ACADEMICS</span><h2>Built for the current school year</h2><p>{{ $academicYear?->name ? 'The current academic year is '.$academicYear->name.'.' : 'Academic year information will be published when configured by the school.' }}</p></div>
                <div class="public-school-academic-grid"><div><strong>{{ $school->students_count ?? 0 }}</strong><span>Students</span></div><div><strong>{{ $school->branches_count ?? $branches->count() }}</strong><span>Active branches</span></div><div><strong>{{ $academicYear?->name ?: '—' }}</strong><span>Current academic year</span></div></div>
            </section>

            <section class="public-school-section" id="branches">
                <div class="public-school-section-heading"><span class="public-school-eyebrow">OUR LOCATIONS</span><h2>Find your school branch</h2><p>Branch information is maintained by the school administration.</p></div>
                <div class="public-school-branch-grid">@forelse ($branches as $branch)<article><span class="public-school-branch-code">{{ $branch->code }}</span><h3>{{ $branch->name }}</h3><p>{{ $branch->address ?: 'Address details will be published soon.' }}</p>@if ($branch->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $branch->phone) }}">{{ $branch->phone }}</a>@endif</article>@empty<div class="public-school-empty"><strong>No branch information available</strong><span>Branch profiles will appear here after they are configured.</span></div>@endforelse</div>
            </section>

            <section class="public-school-contact" id="contact">
                <div><span class="public-school-eyebrow">GET IN TOUCH</span><h2>We are here to help</h2><p>Contact the school team for admissions, programmes and general enquiries.</p></div>
                <div class="public-school-contact__details">@if ($contactEmail)<a href="mailto:{{ $contactEmail }}"><svg class="icon icon-sm"><use href="#icon-mail"/></svg>{{ $contactEmail }}</a>@endif @if ($contactPhone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}"><svg class="icon icon-sm"><use href="#icon-phone"/></svg>{{ $contactPhone }}</a>@endif <span><svg class="icon icon-sm"><use href="#icon-branch"/></svg>{{ $school->address ?: 'School address not configured' }}</span></div>
            </section>
        </main>

        <footer class="public-school-footer"><span>© {{ now()->year }} {{ $school->name ?: 'School website' }}</span><span>Powered by Larevion ERP</span></footer>
    </body>
</html>

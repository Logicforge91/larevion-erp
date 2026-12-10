<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="{{ $secondaryColor }}">
        <meta name="description" content="Start an admissions enquiry with {{ $schoolName }}.">
        <title>Admissions enquiry · {{ $schoolName }}</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
        @endif
    </head>
    <body class="public-school-site public-school-site--2026 public-school-enquiry-page" style="--school-primary: {{ $primaryColor }}; --school-secondary: {{ $secondaryColor }};">
        @include('school-admin.partials.icons')
        @php
            $homeUrl = route('school.public', $schoolSlug ? ['slug' => $schoolSlug] : [], false);
            $storeRoute = $schoolSlug ? 'school.public.enquiry.slug.store' : 'school.public.enquiry.store';
            $storeUrl = route($storeRoute, $schoolSlug ? ['slug' => $schoolSlug] : [], false);
            $initials = collect(explode(' ', $schoolName))->filter()->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') ?: 'LA';
        @endphp

        <header class="public-school-header public-school-header--2026 public-school-enquiry-header">
            <a class="public-school-brand public-school-brand--2026" href="{{ $homeUrl }}" aria-label="{{ $schoolName }} home">
                @if ($logoPath)
                    <img src="{{ asset($logoPath) }}" alt="{{ $schoolName }} logo">
                @else
                    <span>{{ $initials }}</span>
                @endif
                <span class="public-school-brand__copy"><strong>{{ $schoolName }}</strong><small>Powered by {{ config('app.name', 'Larevion') }}</small></span>
            </a>
            <a class="public-school-button public-school-button--quiet" href="{{ $homeUrl }}"><svg class="icon icon-sm"><use href="#icon-arrow" /></svg> Back to school website</a>
        </header>

        <main class="public-school-enquiry-layout">
            <section class="public-school-enquiry-intro">
                <span class="public-school-eyebrow public-school-eyebrow--2026"><i></i>Admissions enquiry</span>
                <h1>Let’s start a conversation about <em>what comes next.</em></h1>
                <p>Tell us a little about your learner and our admissions team will get back to you with the right next step.</p>
                <div class="public-school-enquiry-points"><span><svg class="icon icon-sm"><use href="#icon-check" /></svg>No commitment</span><span><svg class="icon icon-sm"><use href="#icon-shield" /></svg>Your details stay with the school</span><span><svg class="icon icon-sm"><use href="#icon-clock" /></svg>A reply from the admissions team</span></div>
            </section>

            <section class="public-school-enquiry-card" aria-labelledby="enquiry-form-title">
                <div class="public-school-enquiry-card__heading"><span class="public-school-card-kicker">{{ $academicYear?->name ?: 'CURRENT ADMISSIONS' }}</span><h2 id="enquiry-form-title">Tell us about your learner</h2><p>Fields marked with <strong>*</strong> are required.</p></div>

                @if (session('status'))
                    <div class="public-school-form-success" role="status"><svg class="icon"><use href="#icon-check" /></svg><span>{{ session('status') }}</span></div>
                @endif

                @if ($errors->any())
                    <div class="public-school-form-error" role="alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $storeUrl }}" class="public-school-enquiry-form">
                    @csrf
                    <div class="public-school-form-grid">
                        <label>Student first name *<input type="text" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required></label>
                        <label>Student last name<input type="text" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name"></label>
                    </div>
                    <label>Parent or guardian name *<input type="text" name="guardian_name" value="{{ old('guardian_name') }}" autocomplete="name" required></label>
                    <div class="public-school-form-grid">
                        <label>Email address<input type="email" name="guardian_email" value="{{ old('guardian_email') }}" autocomplete="email"></label>
                        <label>Phone number<input type="tel" name="guardian_phone" value="{{ old('guardian_phone') }}" autocomplete="tel"></label>
                    </div>
                    <p class="public-school-form-hint">Please provide at least an email address or phone number.</p>
                    <div class="public-school-form-grid">
                        <label>Year or class of interest *<input type="text" name="class_name" value="{{ old('class_name') }}" placeholder="e.g. Year 5 or Grade 8" required></label>
                        @if ($branches->isNotEmpty())
                            <label>Preferred campus<select name="branch_id"><option value="">Choose a campus</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
                        @else
                            <label>Preferred campus<input type="text" value="{{ $schoolName }}" disabled></label>
                        @endif
                    </div>
                    <label>How can we help?<textarea name="message" rows="4" placeholder="Tell us anything that would help our team prepare for your conversation.">{{ old('message') }}</textarea></label>
                    <label class="public-school-checkbox"><input type="checkbox" name="privacy" value="1" @checked(old('privacy')) required><span>I agree that {{ $schoolName }} may use these details to respond to my enquiry.</span></label>
                    <div class="public-school-honeypot" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    <button class="public-school-button public-school-button--primary" type="submit">Send enquiry <svg class="icon icon-sm"><use href="#icon-arrow" /></svg></button>
                </form>
            </section>
        </main>

        <footer class="public-school-footer public-school-footer--2026"><a href="{{ $homeUrl }}"><span class="public-school-footer__mark">{{ $initials }}</span><span><strong>{{ $schoolName }}</strong><small>Powered by {{ config('app.name', 'Larevion') }}</small></span></a><span>Your details are handled by {{ $schoolName }}.</span></footer>
    </body>
</html>

@extends('website-page')

@section('explore')
    <span class="edunexa-home-kicker"><i aria-hidden="true"></i>{{ $demo ? 'Demo' : 'Contact' }}</span>
    <h2>{{ $demo ? 'Book a demo' : 'Send an enquiry' }}</h2>
    @php($planOfInterest = old('plan', $selectedPlan ?? null))
    @if ($planOfInterest)
        <p class="site-alert-success" role="status">Demo for the <strong>{{ $planOfInterest }}</strong> plan. <a href="{{ route('website.pricing') }}">Change plan</a></p>
    @endif
    @if (session('status'))
        <p class="site-alert-success" role="status">{{ session('status') }}</p>
    @endif
    <form method="post" action="{{ route($demo ? 'website.demo.store' : 'website.contact.store') }}" class="site-form-grid" data-edunexa-enquiry data-reveal>
        @csrf
        @if ($planOfInterest)
            <input type="hidden" name="plan" value="{{ $planOfInterest }}" maxlength="120">
        @endif
        <fieldset>
            <legend>School name &amp; work email</legend>
            <label for="school-name">School name</label>
            <input id="school-name" name="school_name" value="{{ old('school_name') }}" maxlength="120" autocomplete="organization" placeholder="e.g. Lakeside Academy" required @if ($errors->has('school_name')) aria-invalid="true" aria-describedby="school-name-error" @endif>
            @error('school_name') <small class="field-error" id="school-name-error">{{ $message }}</small> @enderror
            <label for="work-email">Work email</label>
            <input id="work-email" type="email" name="email" value="{{ old('email') }}" maxlength="254" autocomplete="email" placeholder="you@school.edu" required @if ($errors->has('email')) aria-invalid="true" aria-describedby="work-email-error" @endif>
            @error('email') <small class="field-error" id="work-email-error">{{ $message }}</small> @enderror
            <small class="enquiry-hint">We reply to your work email — no spam, no obligation.</small>
        </fieldset>
        <fieldset>
            <legend>Campus count &amp; requirements</legend>
            <label for="campuses">Number of campuses (optional)</label>
            <input id="campuses" type="number" min="1" max="10000" name="campuses" value="{{ old('campuses') }}" placeholder="1" @if ($errors->has('campuses')) aria-invalid="true" aria-describedby="campuses-error" @endif>
            @error('campuses') <small class="field-error" id="campuses-error">{{ $message }}</small> @enderror
            <label for="requirements">What does your school need?</label>
            <textarea id="requirements" name="requirements" maxlength="4000" placeholder="Tell us about admissions, fees, timetabling — or anything else you’d like covered in the demo." required @if ($errors->has('requirements')) aria-invalid="true" aria-describedby="requirements-error" @endif>{{ old('requirements') }}</textarea>
            @error('requirements') <small class="field-error" id="requirements-error">{{ $message }}</small> @enderror
        </fieldset>
        <fieldset>
            <legend>{{ $demo ? 'Preferred demo schedule' : 'Best time to reach you' }}</legend>
            <label for="schedule">{{ $demo ? 'Preferred time and time zone (optional)' : 'Best time and time zone to reach you (optional)' }}</label>
            <input id="schedule" name="preferred_schedule" value="{{ old('preferred_schedule') }}" maxlength="160" placeholder="e.g. Weekdays after 2pm (UTC+5:30)" @if ($errors->has('preferred_schedule')) aria-invalid="true" aria-describedby="schedule-error" @endif>
            @error('preferred_schedule') <small class="field-error" id="schedule-error">{{ $message }}</small> @enderror
            <button class="btn btn-primary enquiry-submit" type="submit">{{ $demo ? 'Request a demo' : 'Send enquiry' }}</button>
            @unless ($demo)
                <p class="enquiry-fineprint">Want a walkthrough instead? <a href="{{ route('website.demo') }}">Book a demo</a>.</p>
            @else
                <p class="enquiry-fineprint">Just exploring? <a href="{{ route('website.pricing') }}">Compare plans</a> first.</p>
            @endunless
        </fieldset>
    </form>
@endsection

@extends('website-page', [
    'label' => $demo ? 'Book a demo' : 'Contact',
    'title' => $demo ? 'See EduNexa in action' : 'Talk to our team',
    'summary' => $demo ? 'Request a guided walkthrough for your school.' : 'Tell us about your school and implementation needs.',
    'primaryUrl' => '#explore',
    'primaryLabel' => $demo ? 'Request a demo' : 'Send enquiry',
    'cards' => [],
])

@section('explore')
    <h2>{{ $demo ? 'Book a demo' : 'Send an enquiry' }}</h2>
    @if (session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif
    <form method="post" action="{{ route($demo ? 'website.demo.store' : 'website.contact.store') }}" class="row g-3" data-edunexa-enquiry>
        @csrf
        <div class="col-md-4">
            <fieldset class="card h-100 p-4">
                <legend class="h5">School name &amp; work email</legend>
                <label for="school-name">School name</label>
                <input class="form-control" id="school-name" name="school_name" value="{{ old('school_name') }}" maxlength="120" autocomplete="organization" required @if ($errors->has('school_name')) aria-invalid="true" aria-describedby="school-name-error" @endif>
                @error('school_name') <small class="text-danger" id="school-name-error">{{ $message }}</small> @enderror
                <label class="mt-3" for="work-email">Work email</label>
                <input class="form-control" id="work-email" type="email" name="email" value="{{ old('email') }}" maxlength="254" autocomplete="email" required @if ($errors->has('email')) aria-invalid="true" aria-describedby="work-email-error" @endif>
                @error('email') <small class="text-danger" id="work-email-error">{{ $message }}</small> @enderror
            </fieldset>
        </div>
        <div class="col-md-4">
            <fieldset class="card h-100 p-4">
                <legend class="h5">Campus count &amp; requirements</legend>
                <label for="campuses">Number of campuses (optional)</label>
                <input class="form-control" id="campuses" type="number" min="1" max="10000" name="campuses" value="{{ old('campuses') }}" @if ($errors->has('campuses')) aria-invalid="true" aria-describedby="campuses-error" @endif>
                @error('campuses') <small class="text-danger" id="campuses-error">{{ $message }}</small> @enderror
                <label class="mt-3" for="requirements">What does your school need?</label>
                <textarea class="form-control" id="requirements" name="requirements" maxlength="4000" required @if ($errors->has('requirements')) aria-invalid="true" aria-describedby="requirements-error" @endif>{{ old('requirements') }}</textarea>
                @error('requirements') <small class="text-danger" id="requirements-error">{{ $message }}</small> @enderror
            </fieldset>
        </div>
        <div class="col-md-4">
            <fieldset class="card h-100 p-4">
                <legend class="h5">{{ $demo ? 'Preferred demo schedule' : 'Best time to reach you' }}</legend>
                <label for="schedule">{{ $demo ? 'Preferred time and time zone (optional)' : 'Best time and time zone to reach you (optional)' }}</label>
                <input class="form-control" id="schedule" name="preferred_schedule" value="{{ old('preferred_schedule') }}" maxlength="160" @if ($errors->has('preferred_schedule')) aria-invalid="true" aria-describedby="schedule-error" @endif>
                @error('preferred_schedule') <small class="text-danger" id="schedule-error">{{ $message }}</small> @enderror
                <button class="btn btn-primary mt-3" type="submit">{{ $demo ? 'Request a demo' : 'Send enquiry' }}</button>
            </fieldset>
        </div>
    </form>
@endsection

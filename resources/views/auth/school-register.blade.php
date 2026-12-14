@extends('layouts.auth')

@section('title', 'Register your school')

@section('content')
    <h2>Register your school</h2>
    <p>Submit your school for review. After approval, the school owner receives an invitation to activate the workspace.</p>

    @if (session('status'))
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>{{ session('status') }}</span>
        </div>
    @endif
    @if ($errors->any())
        <div class="en-alert" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#icon-warning"/></svg><span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('school.register.store', [], false) }}" enctype="multipart/form-data" data-en-form>
        @csrf
        <div class="en-field">
            <label class="en-field__label" for="school-name">School name <span>(required)</span></label>
            <input id="school-name" class="en-input" type="text" name="name" value="{{ old('name') }}" required autocomplete="organization" style="padding-left:14px">
            @error('name')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="school-slug">Workspace slug (optional)</label>
            <input id="school-slug" class="en-input" type="text" name="slug" value="{{ old('slug') }}" placeholder="e.g. greenwood-academy" autocomplete="organization" style="padding-left:14px">
            @error('slug')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="school-address">Address</label>
            <input id="school-address" class="en-input" type="text" name="address" value="{{ old('address') }}" autocomplete="street-address" style="padding-left:14px">
            @error('address')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="school-phone">School phone</label>
            <input id="school-phone" class="en-input" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" style="padding-left:14px">
            @error('phone')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="school-email">School email</label>
            <input id="school-email" class="en-input" type="email" name="email" value="{{ old('email') }}" autocomplete="email" style="padding-left:14px">
            @error('email')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="school-plan">Subscription plan</label>
            <select id="school-plan" class="en-input" name="plan_id" style="padding-left:14px">
                <option value="">Recommended for my school</option>
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} — {{ $plan->currency }} {{ number_format($plan->monthly_price / 100, 2) }}/month</option>
                @endforeach
            </select>
            @error('plan_id')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="owner-name">School owner name <span>(required)</span></label>
            <input id="owner-name" class="en-input" type="text" name="owner_name" value="{{ old('owner_name') }}" required autocomplete="name" style="padding-left:14px">
            @error('owner_name')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="owner-email">School owner email <span>(required)</span></label>
            <input id="owner-email" class="en-input" type="email" name="owner_email" value="{{ old('owner_email') }}" required autocomplete="email" style="padding-left:14px">
            @error('owner_email')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="owner-phone">Owner phone</label>
            <input id="owner-phone" class="en-input" type="tel" name="owner_phone" value="{{ old('owner_phone') }}" autocomplete="tel" style="padding-left:14px">
            @error('owner_phone')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>

        <p>Supporting documents (PDF, JPG or PNG, up to 10 MB each). At least one document is required.</p>
        <div class="en-field">
            <label class="en-field__label" for="document-type-0">Document 1 type <span>(required)</span></label>
            <select id="document-type-0" class="en-input" name="documents[0][type]" required style="padding-left:14px">
                @foreach (['registration' => 'Registration certificate', 'ownership' => 'Ownership proof', 'tax' => 'Tax document', 'accreditation' => 'Accreditation', 'address_proof' => 'Address proof'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('documents.0.type', 'registration') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label class="en-field__label" for="document-file-0">Document 1 file <span>(required)</span></label>
            <input id="document-file-0" class="en-input" type="file" name="documents[0][file]" accept=".pdf,.jpg,.jpeg,.png" required style="padding-left:14px">
            @error('documents.0.file')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="document-type-1">Document 2 type (optional)</label>
            <select id="document-type-1" class="en-input" name="documents[1][type]" style="padding-left:14px">
                @foreach (['registration' => 'Registration certificate', 'ownership' => 'Ownership proof', 'tax' => 'Tax document', 'accreditation' => 'Accreditation', 'address_proof' => 'Address proof'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('documents.1.type', 'ownership') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label class="en-field__label" for="document-file-1">Document 2 file (optional)</label>
            <input id="document-file-1" class="en-input" type="file" name="documents[1][file]" accept=".pdf,.jpg,.jpeg,.png" style="padding-left:14px">
            @error('documents.1.file')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        @error('documents')<small class="en-field__error">{{ $message }}</small>@enderror

        <button class="en-submit" type="submit"><span data-en-submit-label>Submit school application</span></button>
    </form>

    <p class="en-foot"><a class="en-link" href="{{ route('login', [], false) }}">Already have an account? Sign in</a></p>
@endsection

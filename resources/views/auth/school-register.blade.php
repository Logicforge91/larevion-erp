@extends('layouts.auth')

@section('title', 'Register your school')

@section('content')
    @php
        $regErrorKeys = collect($errors->keys());
        $regActiveTab = $regErrorKeys->contains(fn (string $key): bool => str_starts_with($key, 'owner_'))
            ? 'owner'
            : ($regErrorKeys->contains(fn (string $key): bool => str_starts_with($key, 'documents')) ? 'documents' : 'school');
    @endphp
    <h2>Register your school</h2>
    <p>Submit your school for review. After approval, the school owner receives an invitation to activate the workspace.</p>
    <p class="en-field__hint">Fields marked <span aria-hidden="true">*</span> are required.</p>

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

    <form method="POST" action="{{ route('school.register.store', [], false) }}" enctype="multipart/form-data" data-en-form data-en-reg-active="{{ $regActiveTab }}">
        @csrf
        <div class="en-reg-tabs" role="tablist" aria-label="Registration steps">
            <button type="button" role="tab" id="reg-tab-school" aria-controls="reg-panel-school" aria-selected="{{ $regActiveTab === 'school' ? 'true' : 'false' }}" data-en-reg-tab="school"><span aria-hidden="true">1</span>School details</button>
            <button type="button" role="tab" id="reg-tab-owner" aria-controls="reg-panel-owner" aria-selected="{{ $regActiveTab === 'owner' ? 'true' : 'false' }}" tabindex="{{ $regActiveTab === 'owner' ? '0' : '-1' }}" data-en-reg-tab="owner"><span aria-hidden="true">2</span>School owner</button>
            <button type="button" role="tab" id="reg-tab-documents" aria-controls="reg-panel-documents" aria-selected="{{ $regActiveTab === 'documents' ? 'true' : 'false' }}" tabindex="{{ $regActiveTab === 'documents' ? '0' : '-1' }}" data-en-reg-tab="documents"><span aria-hidden="true">3</span>Documents</button>
        </div>
        <fieldset class="en-fieldset en-tab-panel" id="reg-panel-school" role="tabpanel" aria-labelledby="reg-tab-school" tabindex="0" {{ $regActiveTab === 'school' ? '' : 'hidden' }}>
            <legend>School details</legend>
            <div class="en-field">
                <label class="en-field__label" for="school-name">School name <span aria-hidden="true">*</span></label>
                <input id="school-name" class="en-input" type="text" name="name" value="{{ old('name') }}" required autocomplete="organization" placeholder="e.g. Greenwood Academy" @if ($errors->has('name')) aria-invalid="true" aria-describedby="school-name-error" @endif>
                @error('name')<small class="en-field__error" id="school-name-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-field">
                <label class="en-field__label" for="school-address">Address</label>
                <input id="school-address" class="en-input" type="text" name="address" value="{{ old('address') }}" autocomplete="street-address" placeholder="Street, city" @if ($errors->has('address')) aria-invalid="true" aria-describedby="school-address-error" @endif>
                @error('address')<small class="en-field__error" id="school-address-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-field">
                <label class="en-field__label" for="school-phone">School phone</label>
                <input id="school-phone" class="en-input" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="+91 …" @if ($errors->has('phone')) aria-invalid="true" aria-describedby="school-phone-error" @endif>
                @error('phone')<small class="en-field__error" id="school-phone-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-field">
                <label class="en-field__label" for="school-email">School email</label>
                <input id="school-email" class="en-input" type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="office@school.edu" @if ($errors->has('email')) aria-invalid="true" aria-describedby="school-email-error" @endif>
                @error('email')<small class="en-field__error" id="school-email-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-field">
                <label class="en-field__label" for="school-plan">Subscription plan</label>
                <select id="school-plan" class="en-input" name="plan_id" @if ($errors->has('plan_id')) aria-invalid="true" aria-describedby="school-plan-error" @endif>
                    <option value="">Recommended for my school</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} — {{ $plan->currency }} {{ number_format($plan->monthly_price / 100, 2) }}/month</option>
                    @endforeach
                </select>
                @error('plan_id')<small class="en-field__error" id="school-plan-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-reg-panel-nav">
                <button class="en-reg-next" type="button" data-en-reg-goto="owner">Continue to school owner <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></button>
            </div>
        </fieldset>
        <fieldset class="en-fieldset en-tab-panel" id="reg-panel-owner" role="tabpanel" aria-labelledby="reg-tab-owner" tabindex="0" {{ $regActiveTab === 'owner' ? '' : 'hidden' }}>
            <legend>School owner</legend>
            <div class="en-field">
                <label class="en-field__label" for="owner-name">School owner name <span aria-hidden="true">*</span></label>
                <input id="owner-name" class="en-input" type="text" name="owner_name" value="{{ old('owner_name') }}" required autocomplete="name" placeholder="School owner full name" @if ($errors->has('owner_name')) aria-invalid="true" aria-describedby="owner-name-error" @endif>
                @error('owner_name')<small class="en-field__error" id="owner-name-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-field">
                <label class="en-field__label" for="owner-email">School owner email <span aria-hidden="true">*</span></label>
                <input id="owner-email" class="en-input" type="email" name="owner_email" value="{{ old('owner_email') }}" required autocomplete="email" placeholder="owner@school.edu" @if ($errors->has('owner_email')) aria-invalid="true" aria-describedby="owner-email-error" @endif>
                @error('owner_email')<small class="en-field__error" id="owner-email-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-field">
                <label class="en-field__label" for="owner-phone">Owner phone</label>
                <input id="owner-phone" class="en-input" type="tel" name="owner_phone" value="{{ old('owner_phone') }}" autocomplete="tel" placeholder="+91 …" @if ($errors->has('owner_phone')) aria-invalid="true" aria-describedby="owner-phone-error" @endif>
                @error('owner_phone')<small class="en-field__error" id="owner-phone-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-reg-panel-nav">
                <button class="en-reg-back" type="button" data-en-reg-goto="school"><svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg> Back to school details</button>
                <button class="en-reg-next" type="button" data-en-reg-goto="documents">Continue to documents <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></button>
            </div>
        </fieldset>
        <fieldset class="en-fieldset en-tab-panel" id="reg-panel-documents" role="tabpanel" aria-labelledby="reg-tab-documents" tabindex="0" {{ $regActiveTab === 'documents' ? '' : 'hidden' }}>
            <legend>Supporting documents</legend>
            <p class="en-field__hint" id="school-documents-hint">PDF, JPG or PNG, up to 10 MB each.</p>
            <div class="en-field">
                <label class="en-field__label" for="document-type-0">Document 1 type <span aria-hidden="true">*</span></label>
                <select id="document-type-0" class="en-input" name="documents[0][type]" required>
                    @foreach (['registration' => 'Registration certificate', 'ownership' => 'Ownership proof', 'tax' => 'Tax document', 'accreditation' => 'Accreditation', 'address_proof' => 'Address proof'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('documents.0.type', 'registration') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="en-field__label" for="document-file-0">Document 1 file <span aria-hidden="true">*</span></label>
                <input id="document-file-0" class="en-input" type="file" name="documents[0][file]" accept=".pdf,.jpg,.jpeg,.png" required aria-describedby="{{ $errors->has('documents.0.file') ? 'document-file-0-error' : 'school-documents-hint' }}" @if ($errors->has('documents.0.file')) aria-invalid="true" @endif>
                @error('documents.0.file')<small class="en-field__error" id="document-file-0-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-field">
                <label class="en-field__label" for="document-type-1">Document 2 type (optional)</label>
                <select id="document-type-1" class="en-input" name="documents[1][type]">
                    @foreach (['registration' => 'Registration certificate', 'ownership' => 'Ownership proof', 'tax' => 'Tax document', 'accreditation' => 'Accreditation', 'address_proof' => 'Address proof'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('documents.1.type', 'ownership') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="en-field__label" for="document-file-1">Document 2 file (optional)</label>
                <input id="document-file-1" class="en-input" type="file" name="documents[1][file]" accept=".pdf,.jpg,.jpeg,.png" @if ($errors->has('documents.1.file')) aria-invalid="true" aria-describedby="document-file-1-error" @endif>
                @error('documents.1.file')<small class="en-field__error" id="document-file-1-error">{{ $message }}</small>@enderror
            </div>
            @error('documents')<small class="en-field__error">{{ $message }}</small>@enderror
            <div class="en-reg-panel-nav">
                <button class="en-reg-back" type="button" data-en-reg-goto="owner"><svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg> Back to school owner</button>
            </div>
            <button class="en-submit" type="submit"><span data-en-submit-label>Submit school application</span></button>
        </fieldset>
    </form>

    <p class="en-foot"><a class="en-link" href="{{ route('login', [], false) }}">Already have an account? Sign in</a></p>
@endsection

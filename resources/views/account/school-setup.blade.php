@extends('layouts.auth')

@section('title', 'School setup')

@section('content')
    <h2>School setup</h2>
    <p>{{ $school->name }} · {{ $school->slug }}</p>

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

    <h3>Getting started</h3>
    <ul>
        @foreach ($checklist as $item => $completed)
            <li>{{ $item }} — {{ $completed ? 'done' : 'pending' }}</li>
        @endforeach
    </ul>

    <form method="POST" action="{{ route('account.school-setup.update', [], false) }}" data-en-form>
        @csrf
        @method('PATCH')
        <div class="en-field">
            <label class="en-field__label" for="setup-name">School name <span>(required)</span></label>
            <input id="setup-name" class="en-input" type="text" name="name" value="{{ old('name', $school->name) }}" required autocomplete="organization" style="padding-left:14px">
            @error('name')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="setup-email">School email</label>
            <input id="setup-email" class="en-input" type="email" name="email" value="{{ old('email', $school->email) }}" autocomplete="email" style="padding-left:14px">
            @error('email')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="setup-phone">School phone</label>
            <input id="setup-phone" class="en-input" type="tel" name="phone" value="{{ old('phone', $school->phone) }}" autocomplete="tel" style="padding-left:14px">
            @error('phone')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="setup-address">Address</label>
            <input id="setup-address" class="en-input" type="text" name="address" value="{{ old('address', $school->address) }}" autocomplete="street-address" style="padding-left:14px">
            @error('address')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="setup-timezone">Timezone</label>
            <input id="setup-timezone" class="en-input" type="text" name="timezone" value="{{ old('timezone', $school->timezone) }}" placeholder="Asia/Kolkata" style="padding-left:14px">
            @error('timezone')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="setup-currency">Currency</label>
            <input id="setup-currency" class="en-input" type="text" name="currency" value="{{ old('currency', $school->currency) }}" placeholder="INR" maxlength="3" style="padding-left:14px">
            @error('currency')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <button class="en-submit" type="submit"><span data-en-submit-label>Save school setup</span></button>
    </form>

    <p class="en-foot">
        <a class="en-link" href="{{ route('account.subscription', [], false) }}">Subscription &amp; billing</a> ·
        <a class="en-link" href="{{ route('account.profile', [], false) }}">Back to profile</a>
    </p>
@endsection

@extends('account.layout')

@section('title', 'My profile')

@section('account-content')
    <h2>My profile</h2>
    <p>{{ $user->name }} · {{ $user->role }}@if ($user->school) · {{ $user->school->name }}@endif</p>

    @if (session('status'))
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>{{ session('status') }}</span>
        </div>
    @endif
    @if ($errors->any())
        <x-ui.error-summary class="en-alert" />
    @endif

    <form method="POST" action="{{ route('account.profile.update', [], false) }}" data-en-form>
        @csrf
        @method('PATCH')
        <div class="en-field">
            <label class="en-field__label" for="name">Full name</label>
            <input id="name" class="en-input" type="text" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required @if ($errors->has('name')) aria-invalid="true" aria-describedby="profile-name-error" @endif>
            @error('name')<small class="en-field__error" id="profile-name-error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="email">Email address</label>
            <input id="email" class="en-input" type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required @if ($errors->has('email')) aria-invalid="true" aria-describedby="profile-email-error" @endif>
            @error('email')<small class="en-field__error" id="profile-email-error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="phone">Mobile number</label>
            <input id="phone" class="en-input" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" autocomplete="tel" placeholder="+94 77 123 4567" @if ($errors->has('phone')) aria-invalid="true" aria-describedby="profile-phone-error" @endif>
            <small class="en-field__hint">Used for SMS and WhatsApp notifications when enabled.</small>
            @error('phone')<small class="en-field__error" id="profile-phone-error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="current-password">Current password (to confirm changes)</label>
            <input id="current-password" class="en-input" type="password" name="current_password" autocomplete="current-password" required @if ($errors->has('current_password')) aria-invalid="true" aria-describedby="current-password-error" @endif>
            @error('current_password')<small class="en-field__error" id="current-password-error">{{ $message }}</small>@enderror
        </div>
        <button class="en-submit" type="submit"><span data-en-submit-label>Save profile</span></button>
    </form>

    <p class="en-foot">
        <a class="en-link" href="{{ route('account.security', [], false) }}">Security settings</a> ·
        <a class="en-link" href="{{ route('account.notifications', [], false) }}">Notifications</a> ·
        <a class="en-link" href="{{ route('account.workspaces', [], false) }}">Workspaces</a> ·
        <a class="en-link" href="{{ route('account.preferences', [], false) }}">Preferences</a>
    </p>
@endsection

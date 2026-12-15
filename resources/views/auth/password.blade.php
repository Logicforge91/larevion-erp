@extends('layouts.auth')

@section('title', $mode === 'forgot' ? 'Reset your password' : 'Choose a new password')

@section('content')
    <a class="en-back" href="{{ route('login', [], false) }}">
        <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg> Back to sign in
    </a>
    <h2>{{ $mode === 'forgot' ? 'Reset your password' : 'Choose a new password' }}</h2>
    <p>{{ $mode === 'forgot' ? 'Enter the email address on your account. If it matches, we’ll send a secure reset link.' : 'Create a new password with at least 12 characters.' }}</p>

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

    @if ($mode === 'forgot')
        <form method="POST" action="{{ route('password.email', [], false) }}" data-en-form>
            @csrf
            <div class="en-field">
                <label class="en-field__label" for="email">Email address</label>
                <div class="en-input-wrap">
                    <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-mail"/></svg>
                    <input id="email" class="en-input" type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="Enter your account email" required autofocus @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                </div>
                @error('email')<small class="en-field__error" id="email-error">{{ $message }}</small>@enderror
            </div>
            <button class="en-submit" type="submit"><span data-en-submit-label>Send reset link</span></button>
        </form>
    @else
        <form method="POST" action="{{ route('password.update', [], false) }}" data-en-form>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="en-field">
                <label class="en-field__label" for="email">Email address</label>
                <div class="en-input-wrap">
                    <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-mail"/></svg>
                    <input id="email" class="en-input" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" placeholder="Enter your account email" required autofocus @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                </div>
                @error('email')<small class="en-field__error" id="email-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-field">
                <label class="en-field__label" for="password">New password</label>
                <div class="en-input-wrap">
                    <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-shield"/></svg>
                    <input id="password" class="en-input" type="password" name="password" autocomplete="new-password" minlength="12" placeholder="At least 12 characters" required @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                    <button class="en-password-toggle" type="button" data-en-password-toggle aria-label="Show password" aria-pressed="false"><svg class="icon" aria-hidden="true"><use href="#icon-eye"/></svg></button>
                </div>
                @error('password')<small class="en-field__error" id="password-error">{{ $message }}</small>@enderror
            </div>
            <div class="en-field">
                <label class="en-field__label" for="password-confirmation">Confirm new password</label>
                <div class="en-input-wrap">
                    <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-shield"/></svg>
                    <input id="password-confirmation" class="en-input" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" placeholder="Repeat the new password" required @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password-confirmation-error" @endif>
                    <button class="en-password-toggle" type="button" data-en-password-toggle aria-label="Show password" aria-pressed="false"><svg class="icon" aria-hidden="true"><use href="#icon-eye"/></svg></button>
                </div>
                @error('password_confirmation')<small class="en-field__error" id="password-confirmation-error">{{ $message }}</small>@enderror
            </div>
            <button class="en-submit" type="submit"><span data-en-submit-label>Reset password</span></button>
        </form>
    @endif

    <p class="en-foot">Use a password you do not use for other accounts.<br>
        <a class="en-link" href="{{ route('website.help-center', [], false) }}">Need help? Contact school support</a></p>
@endsection

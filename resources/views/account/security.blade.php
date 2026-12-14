@extends('layouts.auth')

@section('title', 'Security settings')

@section('content')
    <h2>Security settings</h2>
    <p>
        Email: {{ $user->email }}
        @if ($user->hasVerifiedEmail())
            <strong>(verified)</strong>
        @else
            <strong>(not verified)</strong>
            <form method="POST" action="{{ route('account.verification.resend', [], false) }}">
                @csrf
                <button class="en-submit" type="submit"><span>Resend verification email</span></button>
            </form>
        @endif
        <br>
        Two-factor authentication: {{ $user->mfa_enabled ? 'enabled' : 'not enabled' }}
    </p>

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

    <form method="POST" action="{{ route('account.password.update', [], false) }}" data-en-form>
        @csrf
        <div class="en-field">
            <label class="en-field__label" for="current-password">Current password</label>
            <div class="en-input-wrap">
                <input id="current-password" class="en-input" type="password" name="current_password" autocomplete="current-password" required>
            </div>
            @error('current_password')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="password">New password</label>
            <div class="en-input-wrap">
                <input id="password" class="en-input" type="password" name="password" autocomplete="new-password" minlength="12" required>
            </div>
            @error('password')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="password-confirmation">Confirm new password</label>
            <div class="en-input-wrap">
                <input id="password-confirmation" class="en-input" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
            </div>
        </div>
        <button class="en-submit" type="submit"><span data-en-submit-label>Update password</span></button>
    </form>

    <p class="en-foot"><a class="en-link" href="{{ route('account.profile', [], false) }}">Back to profile</a></p>
@endsection

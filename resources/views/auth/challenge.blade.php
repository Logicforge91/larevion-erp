@extends('layouts.auth')

@section('title', 'Verify sign-in')

@php($challengeLoginRoute = data_get(config('edunexa.workspaces.'.session('auth.pending_module')), 'login_route', 'login'))

@section('content')
    <a class="en-back" href="{{ route($challengeLoginRoute, [], false) }}">
        <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg> Back to sign in
    </a>
    <h2>Verify it’s you</h2>
    <p>Enter the six-digit code sent to your registered email. You can use a recovery code if you cannot access your email.</p>

    @if ($errors->any())
        <div class="en-alert" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#icon-warning"/></svg><span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('auth.challenge.otp', [], false) }}" data-en-form>
        @csrf
        <div class="en-field">
            <label class="en-field__label" for="code">Email verification code</label>
            <input id="code" class="en-otp" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="••••••" required autofocus>
            @error('code')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <button class="en-submit" type="submit"><span data-en-submit-label>Verify code</span></button>
    </form>

    <details style="margin-top:20px">
        <summary class="en-field__label" style="cursor:pointer">Use a recovery code instead</summary>
        <form method="POST" action="{{ route('auth.challenge.recovery', [], false) }}" data-en-form style="margin-top:14px">
            @csrf
            <div class="en-field">
                <label class="en-field__label" for="recovery-code">Unused recovery code</label>
                <div class="en-input-wrap">
                    <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-shield"/></svg>
                    <input id="recovery-code" class="en-input" name="recovery_code" autocomplete="one-time-code" placeholder="Enter a recovery code" required style="padding-left:14px">
                </div>
                @error('recovery_code')<small class="en-field__error">{{ $message }}</small>@enderror
            </div>
            <button class="en-submit" type="submit"><span data-en-submit-label>Verify recovery code</span></button>
        </form>
    </details>

    <p class="en-foot">Codes expire after five minutes. Sign-in challenges expire when your session ends.</p>
@endsection

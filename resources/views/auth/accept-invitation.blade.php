@extends('layouts.auth')

@section('title', 'Accept invitation')

@section('content')
    <h2>Accept your invitation</h2>
    <p>Create your account to join your workspace.{{ $invitedRole ? ' You were invited as '.$invitedRole.'.' : '' }}</p>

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
    @if ($token !== '' && ! $invitedRole)
        <div class="en-alert" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#icon-warning"/></svg><span>This invitation is invalid or expired. Ask your administrator to send a new invitation.</span>
        </div>
    @endif

    <form method="POST" action="{{ route('invitations.accept.store', [], false) }}" data-en-form>
        @csrf
        <div class="en-field">
            <label class="en-field__label" for="invite-token">Invitation token <span>(required)</span></label>
            <input id="invite-token" class="en-input" type="text" name="invitation_token" value="{{ old('invitation_token', $token) }}" required autocomplete="off">
            <small class="en-field__hint">Paste the token from your invitation email if it is not filled in.</small>
            @error('invitation_token')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="invitee-name">Your name <span>(required)</span></label>
            <input id="invitee-name" class="en-input" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" @if ($errors->has('name')) aria-invalid="true" aria-describedby="invitee-name-error" @endif>
            @error('name')<small class="en-field__error" id="invitee-name-error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="invitee-password">Password <span>(required, minimum 12 characters)</span></label>
            <input id="invitee-password" class="en-input" type="password" name="password" required autocomplete="new-password" minlength="12" @if ($errors->has('password')) aria-invalid="true" aria-describedby="invitee-password-error" @endif>
            @error('password')<small class="en-field__error" id="invitee-password-error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="invitee-password-confirmation">Confirm password <span>(required)</span></label>
            <input id="invitee-password-confirmation" class="en-input" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
        <button class="en-submit" type="submit"><span data-en-submit-label>Create account</span></button>
    </form>

    <p class="en-foot"><a class="en-link" href="{{ route('login', [], false) }}">Already have an account? Sign in</a></p>
@endsection

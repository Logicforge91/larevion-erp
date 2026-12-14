@extends('layouts.auth')

@section('title', 'Verify your email address')

@section('content')
    <h2>Verify your email address</h2>

    @if (session('status'))
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($user->hasVerifiedEmail())
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>Your email address has been verified.</span>
        </div>
        <p class="en-foot"><a class="en-link" href="{{ route('account.profile', [], false) }}">Back to your profile</a></p>
    @else
        <p>We sent a verification link to <strong>{{ $user->email }}</strong>. Open that link to finish setting up your account. If the link has expired, request a new one.</p>
        <form method="POST" action="{{ route('account.verification.resend', [], false) }}" data-en-form>
            @csrf
            <button class="en-submit" type="submit"><span data-en-submit-label>Resend verification email</span></button>
        </form>
    @endif
@endsection

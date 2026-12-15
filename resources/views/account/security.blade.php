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

    @if (! $user->mfa_enabled)
        <p>Use two-factor authentication to receive a sign-in code by email.</p>
        <form method="POST" action="{{ route('account.mfa.enable', [], false) }}" data-en-form>
            @csrf
            <button class="en-submit" type="submit"><span data-en-submit-label>Enable two-factor authentication</span></button>
        </form>
    @endif

    @if (session('mfa_recovery_codes'))
        <div class="en-alert en-alert--success" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#icon-shield"/></svg>
            <span>Save these recovery codes now — they are shown only once. Use one code to sign in if you cannot receive email codes.
                @foreach (session('mfa_recovery_codes') as $recoveryCode)
                    <br>{{ $recoveryCode }}
                @endforeach
            </span>
        </div>
    @endif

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
            <input id="current-password" class="en-input" type="password" name="current_password" autocomplete="current-password" required @if ($errors->has('current_password')) aria-invalid="true" aria-describedby="current-password-error" @endif>
            @error('current_password')<small class="en-field__error" id="current-password-error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="password">New password</label>
            <input id="password" class="en-input" type="password" name="password" autocomplete="new-password" minlength="12" required @if ($errors->has('password')) aria-invalid="true" aria-describedby="new-password-error" @endif>
            @error('password')<small class="en-field__error" id="new-password-error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="password-confirmation">Confirm new password</label>
            <input id="password-confirmation" class="en-input" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
        </div>
        <button class="en-submit" type="submit"><span data-en-submit-label>Update password</span></button>
    </form>

    <h2>Active sessions</h2>
    @if (empty($accessSessions))
        <p>No active sessions found.</p>
    @else
        <ul>
            @foreach ($accessSessions as $accessSession)
                <li>
                    @if (($accessSession['type'] ?? null) === 'token')
                        API token: {{ $accessSession['name'] ?? 'Token' }}
                    @else
                        Session from {{ $accessSession['ip_address'] ?? 'unknown IP' }} — {{ \Illuminate\Support\Str::limit((string) ($accessSession['user_agent'] ?? ''), 80) }}
                    @endif
                    @if (! empty($accessSession['last_activity']))
                        · last active {{ date('d M Y H:i', (int) $accessSession['last_activity']) }}
                    @endif
                    <form method="POST" action="{{ route('account.sessions.revoke', [], false) }}" data-confirm="Sign out this session?" data-confirm-action="Sign out" style="display:inline">
                        @csrf
                        <input type="hidden" name="session_id" value="{{ $accessSession['id'] }}">
                        <button class="en-inline-btn" type="submit">Sign out</button>
                    </form>
                </li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('account.sessions.revoke-others', [], false) }}" data-confirm="Sign out of every other session and device?" data-confirm-action="Sign out everywhere">
            @csrf
            <button class="en-submit" type="submit"><span>Sign out everywhere else</span></button>
        </form>
    @endif

    <p class="en-foot"><a class="en-link" href="{{ route('account.profile', [], false) }}">Back to profile</a></p>
@endsection

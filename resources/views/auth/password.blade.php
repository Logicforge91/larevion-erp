<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F8FAFC">
    <title>{{ $mode === 'forgot' ? 'Reset your password' : 'Choose a new password' }} · SchoolOS</title>
    @if ($hasViteAssets)
            @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="schoolos-access-page">

    <div class="schoolos-access">
        @include('partials.schoolos-auth-brand')
        <main class="schoolos-access-form schoolos-recovery-form">

        <h1>{{ $mode === 'forgot' ? 'Reset your password' : 'Choose a new password' }}</h1>
        <p>{{ $mode === 'forgot' ? 'Enter the email address on your account. If it matches, we’ll send a secure reset link.' : 'Create a new password with at least 12 characters.' }}</p>
        @if (session('status'))
            <div class="auth-alert auth-alert--success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="auth-alert" role="alert">{{ $errors->first() }}</div>
        @endif
        @if ($mode === 'forgot')
            <form class="auth-form" method="POST" action="{{ route('password.email', [], false) }}">
                @csrf
                <label for="email">Work email</label>
                <input id="email" placeholder="Enter work email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                <button class="ui-button ui-button--primary" type="submit">Send reset link</button>
            </form>
        @else
            <form class="auth-form" method="POST" action="{{ route('password.update', [], false) }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label for="email">Work email</label>
                <input id="email" placeholder="Enter work email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required autofocus>
                <label for="password">New password</label>
                <input id="password" placeholder="Enter new password" type="password" name="password" autocomplete="new-password" minlength="12" required>
                <label for="password-confirmation">Confirm new password</label>
                <input id="password-confirmation" placeholder="Enter confirm password" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
                <button class="ui-button ui-button--primary" type="submit">Reset password</button>
            </form>
        @endif
        <p class="auth-footnote">Use a password you do not use for other accounts.</p>
        <nav class="schoolos-access-links" aria-label="Account help">
            <a href="{{ route('website.help-center') }}">Need help? Contact school support</a>
            <a class="auth-back-link" href="{{ route('login', [], false) }}">← Back to sign in</a>
        </nav>
            @include('partials.schoolos-policy-links')
        </main>
    </div>
    @include('partials.workspace-toast-flash')
</body>
</html>

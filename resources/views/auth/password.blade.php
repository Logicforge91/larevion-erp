<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F8FAFC">
    <title>{{ $mode === 'forgot' ? 'Reset your password' : 'Choose a new password' }} · {{ config('app.name', 'Larevion') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/css/auth.css'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}{!! file_get_contents(resource_path('css/auth.css')) !!}</style>
    @endif
</head>
<body class="account-auth">
    @include('school-admin.partials.icons')
    <main class="auth-standalone-card">
        <a class="auth-back-link" href="{{ route('login', [], false) }}">← Back to sign in</a>
        <span class="auth-kicker">Account security</span>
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
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                <button class="ui-button ui-button--primary" type="submit">Send reset link</button>
            </form>
        @else
            <form class="auth-form" method="POST" action="{{ route('password.update', [], false) }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required autofocus>
                <label for="password">New password</label>
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="12" required>
                <label for="password-confirmation">Confirm new password</label>
                <input id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
                <button class="ui-button ui-button--primary" type="submit">Update password</button>
            </form>
        @endif
        <p class="auth-footnote">Use a password you do not use for other accounts.</p>
    </main>
</body>
</html>

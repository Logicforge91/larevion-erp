<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F8FAFC">
    <title>Verify sign-in · SchoolOS</title>
    @if ($hasViteAssets)
            @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="schoolos-access-page">

    @php($challengeLoginRoute = data_get(config('portals.modules.'.session('auth.pending_module')), 'login_route', 'login'))
    <div class="schoolos-access">
        @include('partials.schoolos-auth-brand')
        <main class="schoolos-access-form schoolos-recovery-form">

        <h1>Secure your account</h1>
        <p>Enter the six-digit code sent to your registered email. You can use a recovery code if you cannot access your email.</p>
        @if ($errors->any())
            <div class="auth-alert" role="alert">{{ $errors->first() }}</div>
        @endif
        <form class="auth-form" method="POST" action="{{ route('auth.challenge.otp', [], false) }}">
            @csrf
            <label for="code">Email verification code</label>
            <input id="code" placeholder="Enter authentication code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
            <button class="ui-button ui-button--primary" type="submit">Verify code</button>
        </form>
        <details class="auth-recovery">
            <summary>Use a recovery code</summary>
            <form class="auth-form" method="POST" action="{{ route('auth.challenge.recovery', [], false) }}">
                @csrf
                <label for="recovery-code">Unused recovery code</label>
                <input id="recovery-code" name="recovery_code" autocomplete="one-time-code" required>
                <button class="ui-button ui-button--outline" type="submit">Verify recovery code</button>
            </form>
        </details>
        <p class="auth-footnote">Codes expire after five minutes. Sign-in challenges expire when your session ends.</p>
        <nav class="schoolos-access-links" aria-label="Account help">
            <a href="{{ route('website.help-center') }}">Need help? Contact school support</a>
            <a class="auth-back-link" href="{{ route($challengeLoginRoute, [], false) }}">← Back to sign in</a>
        </nav>
            @include('partials.schoolos-policy-links')
        </main>
    </div>
    @include('partials.workspace-toast-flash')
</body>
</html>

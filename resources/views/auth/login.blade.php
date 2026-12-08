<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in · Larevion ERP</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    @endif
    <style>body.account-auth{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--canvas)}.account-auth-card{width:min(100%,440px);padding:32px;border:1px solid var(--line);border-radius:16px;background:var(--surface);box-shadow:var(--shadow-sm)}.account-auth-card h1{margin:10px 0;color:var(--ink);font-size:26px}.account-auth-card p{color:var(--muted);font-size:13px}.account-auth-form{display:grid;gap:16px;margin-top:24px}.account-auth-form label{display:grid;gap:7px;color:var(--ink-soft);font-size:12px;font-weight:700}.account-auth-form input{min-height:42px;padding:8px 11px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit}.account-auth-form .ui-button{justify-content:center}.account-auth-error{padding:10px;border-radius:8px;color:var(--danger);background:var(--red-soft);font-size:12px}</style>
</head>
<body class="account-auth">
    <main class="account-auth-card"><span class="vendor-eyebrow">Larevion ERP</span><h1>Sign in</h1><p>Use your school or platform account to continue.</p>
        @if (session('status'))<div class="account-auth-error" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="account-auth-error" role="alert">{{ $errors->first() }}</div>@endif
        <form class="account-auth-form" method="POST" action="{{ route('login.store', request()->query('intended') ? ['intended' => request()->query('intended')] : []) }}">@csrf
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <label><span><input type="checkbox" name="remember" value="1"> Keep me signed in</span></label>
            <button class="ui-button ui-button--primary" type="submit">Sign in</button>
        </form>
        <a class="vendor-auth-link" href="{{ route('vendor.register') }}">Need a marketplace vendor account?</a>
    </main>
</body>
</html>

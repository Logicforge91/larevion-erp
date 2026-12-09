<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in · Larevion ERP</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    @endif
    <style>body.account-auth{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--canvas)}.account-auth-card{width:min(100%,460px);padding:32px;border:1px solid var(--line);border-radius:16px;background:var(--surface);box-shadow:var(--shadow-sm)}.account-auth-card h1{margin:10px 0;color:var(--ink);font-size:26px}.account-auth-card p{color:var(--muted);font-size:13px;line-height:1.55}.account-auth-form{display:grid;gap:16px;margin-top:24px}.account-auth-form label{display:grid;gap:7px;color:var(--ink-soft);font-size:12px;font-weight:700}.account-auth-form input:not([type=checkbox]),.account-auth-form select{width:100%;min-height:42px;padding:8px 11px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit}.account-auth-form .ui-button{justify-content:center}.account-auth-error{padding:10px;border-radius:8px;color:var(--danger);background:var(--red-soft);font-size:12px}.account-auth-field-error{color:var(--danger);font-size:11px;font-weight:500}.account-auth-meta{display:flex;justify-content:space-between;gap:12px;margin-top:18px}.account-auth-link{color:var(--brand-primary);font-size:12px}.account-auth-home{display:inline-flex;align-items:center;gap:5px;color:var(--muted);font-size:12px}</style>
</head>
<body class="account-auth">
    <main class="account-auth-card"><a class="account-auth-home" href="{{ route('home') }}">← Larevion ERP</a><span class="vendor-eyebrow">Secure workspace access</span><h1>Sign in</h1><p>Choose your module so we can take you to the right workspace after authentication.</p>
        @if (session('status'))<div class="account-auth-error" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="account-auth-error" role="alert">{{ $errors->first() }}</div>@endif
        <form class="account-auth-form" method="POST" action="{{ route('login.store', request()->query('intended') ? ['intended' => request()->query('intended')] : []) }}">@csrf
            <label>Workspace module<select name="module" required><option value="auto">Choose automatically</option>@foreach ($modules as $key => $module)<option value="{{ $key }}" @selected(request()->query('module', old('module', 'auto')) === $key)>{{ $module['label'] }}</option>@endforeach</select>@error('module')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <label><span><input type="checkbox" name="remember" value="1"> Keep me signed in</span></label>
            <button class="ui-button ui-button--primary" type="submit">Sign in</button>
        </form>
        <div class="account-auth-meta"><a class="account-auth-link" href="{{ route('register') }}">Have an invitation? Create account</a><a class="account-auth-link" href="{{ route('vendor.register') }}">Register as vendor</a></div>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create account · Larevion ERP</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    @endif
    <style>body.account-auth{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--canvas)}.account-auth-card{width:min(100%,500px);padding:32px;border:1px solid var(--line);border-radius:16px;background:var(--surface);box-shadow:var(--shadow-sm)}.account-auth-card h1{margin:10px 0;color:var(--ink);font-size:26px}.account-auth-card p{color:var(--muted);font-size:13px;line-height:1.55}.account-auth-form{display:grid;gap:14px;margin-top:22px}.account-auth-form label{display:grid;gap:7px;color:var(--ink-soft);font-size:12px;font-weight:700}.account-auth-form input,.account-auth-form select{width:100%;min-height:42px;padding:8px 11px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit}.account-auth-form .ui-button{justify-content:center}.account-auth-error{padding:10px;border-radius:8px;color:var(--danger);background:var(--red-soft);font-size:12px}.account-auth-field-error{color:var(--danger);font-size:11px;font-weight:500}.account-auth-help{padding:11px;border:1px solid var(--line);border-radius:9px;color:var(--muted);background:var(--canvas);font-size:11px;line-height:1.5}.account-auth-meta{display:flex;justify-content:space-between;gap:12px;margin-top:18px}.account-auth-link{color:var(--brand-primary);font-size:12px}.account-auth-home{display:inline-flex;align-items:center;gap:5px;color:var(--muted);font-size:12px}</style>
</head>
<body class="account-auth">
    <main class="account-auth-card"><a class="account-auth-home" href="{{ route('home') }}">← Larevion ERP</a><span class="vendor-eyebrow">Workspace onboarding</span><h1>Create your account</h1><p>Use the invitation sent by your school or platform administrator. Super Admin accounts may register without an invitation.</p>
        @if ($errors->any())<div class="account-auth-error" role="alert">{{ $errors->first() }}</div>@endif
        <div class="account-auth-help">Invitation tokens are required for school and staff workspaces. For Super Admin registration without a token, provide your email address below. Vendors use the separate <a class="account-auth-link" href="{{ route('vendor.register') }}">vendor registration</a>.</div>
        <form class="account-auth-form" method="POST" action="{{ route('register.store') }}">@csrf
            <label>Workspace module<select name="module" required><option value="">Select your module</option>@foreach ($modules as $key => $module)<option value="{{ $key }}" @selected(old('module') === $key)>{{ $module['label'] }}</option>@endforeach</select>@error('module')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            <label>Email address <span>(required for Super Admin registration without a token)</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="email">@error('email')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            <label>Invitation token <span>(optional for Super Admin only)</span><input type="text" name="invitation_token" value="{{ old('invitation_token') }}" autocomplete="one-time-code">@error('invitation_token')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            <label>Your name<input type="text" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            <label>Password<input type="password" name="password" required autocomplete="new-password">@error('password')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            <label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <button class="ui-button ui-button--primary" type="submit">Create account</button>
        </form>
        <div class="account-auth-meta"><a class="account-auth-link" href="{{ route('login') }}">Already registered? Sign in</a></div>
    </main>
</body>
</html>

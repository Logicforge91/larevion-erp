<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vendor sign in · Larevion ERP</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    @endif
    <style>body.vendor-auth{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--canvas)}.vendor-auth-card{width:min(100%,460px);padding:32px;border:1px solid var(--line);border-radius:16px;background:var(--surface);box-shadow:var(--shadow-sm)}.vendor-auth-card h1{margin:10px 0;color:var(--ink);font-size:26px}.vendor-auth-card p{color:var(--muted);font-size:13px}.vendor-auth-form{display:grid;gap:16px;margin-top:24px}.vendor-auth-form label{display:grid;gap:7px;color:var(--ink-soft);font-size:12px;font-weight:700}.vendor-auth-form input{min-height:42px;padding:8px 11px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit}.vendor-auth-form .ui-button{justify-content:center}.vendor-auth-link{display:block;margin-top:18px;color:var(--muted);font-size:12px;text-align:center}.vendor-auth-error{padding:10px;border-radius:8px;color:var(--danger);background:var(--red-soft);font-size:12px}</style>
</head>
<body class="vendor-auth">
    <main class="vendor-auth-card">
        <span class="vendor-eyebrow">Larevion ERP · Vendor workspace</span><h1>Sign in to your store</h1><p>Manage products, inventory, school orders, and earnings.</p>
        @if ($errors->any())<div class="vendor-auth-error" role="alert">{{ $errors->first() }}</div>@endif
        <form class="vendor-auth-form" method="POST" action="{{ route('vendor.login.store') }}">@csrf
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <label><span><input type="checkbox" name="remember" value="1"> Keep me signed in</span></label>
            <button class="ui-button ui-button--primary" type="submit">Sign in</button>
        </form>
        <a class="vendor-auth-link" href="{{ route('vendor.register') }}">New to the marketplace? Create a vendor account</a>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create vendor account · Larevion ERP</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    @endif
    <style>body.vendor-auth{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--canvas)}.vendor-auth-card{width:min(100%,520px);padding:32px;border:1px solid var(--line);border-radius:16px;background:var(--surface);box-shadow:var(--shadow-sm)}.vendor-auth-card h1{margin:10px 0;color:var(--ink);font-size:26px}.vendor-auth-card p{color:var(--muted);font-size:13px}.vendor-auth-form{display:grid;gap:14px;margin-top:22px}.vendor-auth-form label{display:grid;gap:7px;color:var(--ink-soft);font-size:12px;font-weight:700}.vendor-auth-form input:not([type=checkbox]){min-height:42px;padding:8px 11px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit}.vendor-auth-form .ui-button{justify-content:center}.vendor-auth-link{display:block;margin-top:18px;color:var(--muted);font-size:12px;text-align:center}.vendor-auth-error{padding:10px;border-radius:8px;color:var(--danger);background:var(--red-soft);font-size:12px}.vendor-auth-errors{color:var(--danger);font-size:11px}</style>
</head>
<body class="vendor-auth">
    <main class="vendor-auth-card">
        <span class="vendor-eyebrow">Larevion ERP · Vendor onboarding</span><h1>Set up your vendor account</h1><p>Create your store to list products and fulfill school orders.</p>
        @if ($errors->any())<div class="vendor-auth-error" role="alert">Please correct the highlighted fields.</div>@endif
        <form class="vendor-auth-form" method="POST" action="{{ route('vendor.register.store') }}">@csrf
            <label>Business name<input type="text" name="business_name" value="{{ old('business_name') }}" required autocomplete="organization">@error('business_name')<small class="vendor-auth-errors">{{ $message }}</small>@enderror</label>
            <label>Your name<input type="text" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="vendor-auth-errors">{{ $message }}</small>@enderror</label>
            <label>Work email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<small class="vendor-auth-errors">{{ $message }}</small>@enderror</label>
            <label>Phone (optional)<input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel">@error('phone')<small class="vendor-auth-errors">{{ $message }}</small>@enderror</label>
            <label>Password<input type="password" name="password" required autocomplete="new-password">@error('password')<small class="vendor-auth-errors">{{ $message }}</small>@enderror</label>
            <label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <label><span><input type="checkbox" name="terms" value="1" required @checked(old('terms'))> I agree to the marketplace terms.</span>@error('terms')<small class="vendor-auth-errors">{{ $message }}</small>@enderror</label>
            <button class="ui-button ui-button--primary" type="submit">Create vendor account</button>
        </form>
        <a class="vendor-auth-link" href="{{ route('vendor.login') }}">Already registered? Sign in</a>
    </main>
</body>
</html>

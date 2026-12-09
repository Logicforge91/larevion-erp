<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in · Larevion ERP</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    @endif
    <style>body.account-auth{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--canvas)}.account-auth-card{width:min(100%,460px);padding:32px;border:1px solid var(--line);border-radius:16px;background:var(--surface);box-shadow:var(--shadow-sm)}.account-auth-card h1{margin:10px 0;color:var(--ink);font-size:26px}.account-auth-card p{color:var(--muted);font-size:13px;line-height:1.55}.account-auth-form{display:grid;gap:16px;margin-top:24px}.account-auth-form label{display:grid;gap:7px;color:var(--ink-soft);font-size:12px;font-weight:700}.account-auth-form input:not([type=checkbox]),.account-auth-form select{width:100%;min-height:42px;padding:8px 11px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit}.account-auth-form .ui-button{justify-content:center}.account-auth-error{padding:10px;border-radius:8px;color:var(--danger);background:var(--red-soft);font-size:12px}.account-auth-field-error{color:var(--danger);font-size:11px;font-weight:500}.account-auth-context{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px;border:1px solid var(--line);border-radius:9px;background:var(--canvas);color:var(--ink-soft);font-size:12px}.account-auth-context strong{display:block;color:var(--ink);font-size:13px}.account-auth-demo{display:grid;gap:5px;padding:11px;border:1px solid color-mix(in srgb,var(--brand-primary) 24%,var(--line));border-radius:9px;background:color-mix(in srgb,var(--brand-primary) 6%,var(--surface));color:var(--muted);font-size:11px}.account-auth-demo strong{color:var(--ink);font-size:12px}.account-auth-demo code{color:var(--brand-primary);font:600 12px ui-monospace,SFMono-Regular,Menlo,monospace}.account-auth-meta{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px 12px;margin-top:18px}.account-auth-link{color:var(--brand-primary);font-size:12px}.account-auth-home{display:inline-flex;align-items:center;gap:5px;color:var(--muted);font-size:12px}</style>
</head>
<body class="account-auth">
    @php
        $selectedModuleKey = $module ?? request()->query('module');
        $selectedModule = $selectedModule ?? ($selectedModuleKey ? ($modules[$selectedModuleKey] ?? null) : null);
        $selectedRole = $selectedModule['role'] ?? null;
        $isFixedPortal = in_array($selectedRole, ['student', 'parent'], true);
        $isVendorPortal = $selectedModuleKey === 'vendor';
        $demoCredentials = $selectedModule && app()->environment(['local', 'testing'])
            ? config('portals.demo_credentials.'.$selectedModuleKey)
            : null;
        $intended = request()->query('intended');
        $loginAction = $module
            ? route('module.login.store', ['module' => $module] + ($intended ? ['intended' => $intended] : []))
            : ($isVendorPortal ? route('module.login.store', ['module' => 'vendor']) : route('login.store', $intended ? ['intended' => $intended] : []));
        $registerUrl = $isVendorPortal
            ? route('vendor.register')
            : ($selectedModuleKey && isset($registerableModules[$selectedModuleKey])
            ? route('module.register', ['module' => $selectedModuleKey])
            : route('register'));
    @endphp
    <main class="account-auth-card"><a class="account-auth-home" href="{{ route('home') }}">← Larevion ERP</a><span class="vendor-eyebrow">Secure workspace access</span><h1>{{ $selectedModule['label'] ?? 'Sign in' }}</h1><p>{{ $selectedModule ? 'Sign in to your dedicated '.$selectedModule['label'].' workspace.' : 'Choose your module so we can take you to the right workspace after authentication.' }}</p>
        @if (session('status'))<div class="account-auth-error" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="account-auth-error" role="alert">{{ $errors->first() }}</div>@endif
        <form class="account-auth-form" method="POST" action="{{ $loginAction }}" data-login-form>@csrf
            @if ($module)
                <div class="account-auth-context"><span>Workspace</span><span><strong>{{ $selectedModule['label'] }}</strong>@unless ($isFixedPortal)<a class="account-auth-link" href="{{ route('login') }}">Change module</a>@endunless</span></div>
                <input type="hidden" name="module" value="{{ $module }}">
            @else
                <label>Workspace module<select name="module" required data-login-module><option value="auto" data-auth-action="{{ route('login.store', $intended ? ['intended' => $intended] : []) }}">Choose automatically</option>@foreach ($modules as $key => $moduleOption)<option value="{{ $key }}" data-auth-action="{{ $key === 'vendor' ? route('module.login.store', ['module' => 'vendor']) : route('login.store', $intended ? ['intended' => $intended] : []) }}" @selected(request()->query('module', old('module', 'auto')) === $key)>{{ $moduleOption['label'] }}</option>@endforeach</select>@error('module')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            @endif
            @if ($demoCredentials)
                <div class="account-auth-demo" role="note"><strong>Demo credentials</strong><span>Email: <code>{{ $demoCredentials['email'] }}</code></span><span>Password: <code>{{ $demoCredentials['password'] }}</code></span></div>
            @endif
            <label>Email address<input type="email" name="email" value="{{ old('email', $demoCredentials['email'] ?? '') }}" required autocomplete="email" autofocus></label>
            <label>Password<input type="password" name="password" value="{{ old('password', $demoCredentials['password'] ?? '') }}" required autocomplete="current-password"></label>
            <label><span><input type="checkbox" name="remember" value="1"> Keep me signed in</span></label>
            <button class="ui-button ui-button--primary" type="submit">Sign in</button>
        </form>
        <div class="account-auth-meta">
            <a class="account-auth-link" href="{{ $registerUrl }}">Create {{ $selectedModule['label'] ?? 'an account' }}</a>
            @if ($module && ! $isFixedPortal && ! $isVendorPortal)
                <a class="account-auth-link" href="{{ route('register') }}">Registration options</a>
            @endif
            @if (! $isVendorPortal)
                <a class="account-auth-link" href="{{ route('module.login', ['module' => 'vendor']) }}">Vendor sign in</a>
            @endif
        </div>
    </main>
    @if (! $module)
        <script>
            (() => {
                const form = document.querySelector('[data-login-form]');
                const moduleSelect = document.querySelector('[data-login-module]');
                const syncLoginAction = () => {
                    const option = moduleSelect?.selectedOptions[0];
                    if (form && option?.dataset.authAction) form.action = option.dataset.authAction;
                };
                moduleSelect?.addEventListener('change', syncLoginAction);
                syncLoginAction();
            })();
        </script>
    @endif
</body>
</html>

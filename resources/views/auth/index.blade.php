<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mode === 'login' ? 'Sign in' : 'Create account' }} · Larevion ERP</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    @endif
    <style>{!! file_get_contents(resource_path('css/erp-2026.css')) !!}</style>
    <style>
        body.account-auth{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--canvas)}
        .account-auth-card{width:min(100%,520px);padding:32px;border:1px solid var(--line);border-radius:16px;background:var(--surface);box-shadow:var(--shadow-sm)}
        .account-auth-card h1{margin:10px 0;color:var(--ink);font-size:26px}
        .account-auth-card p{color:var(--muted);font-size:13px;line-height:1.55}
        .account-auth-form{display:grid;gap:14px;margin-top:22px}
        .account-auth-form label{display:grid;gap:7px;color:var(--ink-soft);font-size:12px;font-weight:700}
        .account-auth-form input:not([type=checkbox]),.account-auth-form select{width:100%;min-height:42px;padding:8px 11px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit}
        .account-auth-form .ui-button{justify-content:center}
        .account-auth-error{padding:10px;border-radius:8px;color:var(--danger);background:var(--red-soft);font-size:12px}
        .account-auth-field-error{color:var(--danger);font-size:11px;font-weight:500}
        .account-auth-context{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px;border:1px solid var(--line);border-radius:9px;background:var(--canvas);color:var(--ink-soft);font-size:12px}
        .account-auth-context strong{display:block;color:var(--ink);font-size:13px}
        .account-auth-demo,.account-auth-help{display:grid;gap:5px;padding:11px;border:1px solid color-mix(in srgb,var(--brand-primary) 24%,var(--line));border-radius:9px;background:color-mix(in srgb,var(--brand-primary) 6%,var(--surface));color:var(--muted);font-size:11px;line-height:1.5}
        .account-auth-demo[hidden]{display:none}
        .account-auth-demo strong{color:var(--ink);font-size:12px}
        .account-auth-demo code{color:var(--brand-primary);font:600 12px ui-monospace,SFMono-Regular,Menlo,monospace}
        .account-auth-help{border-color:var(--line);background:var(--canvas)}
        .account-auth-options{display:grid;gap:8px;padding:11px;border:1px solid var(--line);border-radius:9px;background:var(--canvas);color:var(--muted);font-size:11px}
        .account-auth-options-list{display:flex;flex-wrap:wrap;gap:7px}
        .account-auth-option{padding:5px 8px;border:1px solid var(--line);border-radius:999px;background:var(--surface);color:var(--brand-primary);font-size:11px}
        .account-auth-vendor-fields{display:grid;gap:14px}
        .account-auth-meta{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px 12px;margin-top:18px}
        .account-auth-link{color:var(--brand-primary);font-size:12px}
        .account-auth-home{display:inline-flex;align-items:center;gap:5px;color:var(--muted);font-size:12px}
    </style>
</head>
<body class="erp-auth-2026 account-auth">
    @php
        $isLogin = $mode === 'login';
        $selectedModuleKey = $module ?? request()->query('module', old('module'));
        $selectedModule = $selectedModule ?? ($selectedModuleKey ? ($modules[$selectedModuleKey] ?? null) : null);
        $isVendorModule = $selectedModuleKey === 'vendor';
        $selectedRole = $selectedModule['role'] ?? null;
        $canRegisterWithoutInvitation = in_array($selectedRole, ['student', 'parent'], true);
        $demoCredentials = $isLogin && $selectedModule && app()->environment(['local', 'testing'])
            ? config('portals.demo_credentials.'.$selectedModuleKey)
            : null;
        $intended = request()->query('intended');
        $loginAction = $module
            ? route('module.login.store', ['module' => $module] + ($intended ? ['intended' => $intended] : []))
            : route('login.store', $intended ? ['intended' => $intended] : []);
        $registerAction = $isVendorModule
            ? route('vendor.register.store')
            : ($module ? route('module.register.store', ['module' => $module]) : route('register.store'));
        $registerUrl = $selectedModuleKey === 'vendor'
            ? route('vendor.register')
            : (($selectedModuleKey && isset($registrationModules[$selectedModuleKey]))
                ? route('module.register', ['module' => $selectedModuleKey])
                : route('register'));
        $loginUrl = $selectedModuleKey && isset($modules[$selectedModuleKey])
            ? route('module.login', ['module' => $selectedModuleKey])
            : route('login');
        $switchUrl = $isLogin ? route('register') : route('login');
    @endphp

    <main class="account-auth-card">
        <a class="account-auth-home" href="{{ route('home') }}">← Larevion ERP</a>
        <span class="vendor-eyebrow">{{ $isLogin ? 'Secure workspace access' : 'Workspace onboarding' }}</span>
        <h1>{{ $selectedModule['label'] ?? ($isLogin ? 'Sign in' : 'Create your account') }}</h1>
        <p>{{ $selectedModule ? ($isLogin ? 'Sign in to your dedicated '.$selectedModule['label'].' workspace.' : 'Create your dedicated '.$selectedModule['label'].' account.') : ($isLogin ? 'Choose your module so we can take you to the right workspace after authentication.' : 'Choose a module to create the correct account for your workspace.') }}</p>

        @if (session('status'))
            <div class="account-auth-error" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="account-auth-error" role="alert">{{ $errors->first() }}</div>
        @endif

        @if (! $module && $isLogin)
            <label class="account-auth-form">Workspace module
                <select name="module" form="auth-form" required data-auth-module>
                    <option value="auto" data-auth-action="{{ $loginAction }}">Choose automatically</option>
                    @foreach ($modules as $key => $moduleOption)
                        <option value="{{ $key }}" data-auth-action="{{ route('module.login.store', ['module' => $key]) }}" @if (app()->environment(['local', 'testing'])) data-demo-email="{{ config('portals.demo_credentials.'.$key.'.email') }}" data-demo-password="{{ config('portals.demo_credentials.'.$key.'.password') }}" @endif @selected($selectedModuleKey === $key)>{{ $moduleOption['label'] }}</option>
                    @endforeach
                </select>
            </label>
        @elseif (! $module && ! $isLogin)
            <label class="account-auth-form">Workspace module
                <select name="module" form="auth-form" required data-auth-module>
                    <option value="" data-auth-action="{{ route('register.store') }}">Select your module</option>
                    @foreach ($registrationModules as $key => $moduleOption)
                        <option value="{{ $key }}" data-auth-action="{{ $key === 'vendor' ? route('vendor.register.store') : route('register.store') }}" data-module-url="{{ $key === 'vendor' ? route('vendor.register') : route('module.register', ['module' => $key]) }}" data-role="{{ $moduleOption['role'] }}" @selected($selectedModuleKey === $key)>{{ $moduleOption['label'] }}</option>
                    @endforeach
                </select>
            </label>
        @else
            <div class="account-auth-context">
                <span>Workspace</span>
                <span><strong>{{ $selectedModule['label'] ?? 'Workspace' }}</strong>@if (! in_array($selectedRole, ['student', 'parent'], true) || $isLogin)<a class="account-auth-link" href="{{ $switchUrl }}">Change module</a>@endif</span>
            </div>
            <input type="hidden" name="module" value="{{ $module }}" form="auth-form">
        @endif

        @if ($demoCredentials)
            <div class="account-auth-demo" role="note"><strong>Demo credentials</strong><span>Email: <code>{{ $demoCredentials['email'] }}</code></span><span>Password: <code>{{ $demoCredentials['password'] }}</code></span></div>
        @elseif ($isLogin && ! $module && app()->environment(['local', 'testing']))
            <div class="account-auth-demo" role="note" data-demo-credentials hidden><strong>Demo credentials</strong><span>Email: <code data-demo-email></code></span><span>Password: <code data-demo-password></code></span></div>
        @endif

        @if (! $isLogin)
            <div class="account-auth-help">Student and Parent accounts may register without an invitation. Super Admin, school staff and other protected workspaces require a valid invitation token.</div>
        @endif

        <form id="auth-form" class="account-auth-form" method="POST" action="{{ $isLogin ? $loginAction : $registerAction }}" data-auth-form>
            @csrf
            @if ($isLogin)
                <label>Email address<input type="email" name="email" value="{{ old('email', $demoCredentials['email'] ?? '') }}" required autocomplete="email" autofocus data-auth-email>@error('email')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                <label>Password<input type="password" name="password" value="{{ $demoCredentials['password'] ?? '' }}" required autocomplete="current-password" data-auth-password>@error('password')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                <label><span><input type="checkbox" name="remember" value="1"> Keep me signed in</span></label>
            @else
                <div class="account-auth-vendor-fields" data-vendor-fields @if (! $isVendorModule) hidden @endif>
                    <label>Business name<input type="text" name="business_name" value="{{ old('business_name') }}" autocomplete="organization" @disabled(! $isVendorModule)>@error('business_name')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label>Phone (optional)<input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" @disabled(! $isVendorModule)>@error('phone')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                </div>
                <label>Email address <span data-email-hint>{{ $isVendorModule || ! $selectedModule ? 'required' : ($canRegisterWithoutInvitation ? '(required without an invitation)' : '(required only without an invitation)') }}</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="email">@error('email')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                <label data-invitation-field @if ($isVendorModule) hidden @endif>Invitation token <span data-token-hint>{{ $canRegisterWithoutInvitation ? '(optional)' : '(required)' }}</span><input type="text" name="invitation_token" value="{{ old('invitation_token') }}" autocomplete="one-time-code">@error('invitation_token')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                <label>Your name<input type="text" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                <label>Password<input type="password" name="password" required autocomplete="new-password">@error('password')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                <label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
                <label data-terms-field @if (! $isVendorModule) hidden @endif><span><input type="checkbox" name="terms" value="1" @checked(old('terms')) @disabled(! $isVendorModule)> I agree to the marketplace terms.</span>@error('terms')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            @endif
            <button class="ui-button ui-button--primary" type="submit">{{ $isLogin ? 'Sign in' : 'Create account' }}</button>
        </form>

        <div class="account-auth-meta">
            <a class="account-auth-link" href="{{ $isLogin ? $registerUrl : $loginUrl }}">{{ $isLogin ? 'Create an account' : 'Already registered? Sign in' }}</a>
            @if ($module)
                <a class="account-auth-link" href="{{ $switchUrl }}">{{ $isLogin ? 'Registration options' : 'Sign-in options' }}</a>
            @endif
        </div>
    </main>

    <script>
        (() => {
            const form = document.querySelector('[data-auth-form]');
            const moduleSelect = document.querySelector('[data-auth-module]');
            const vendorFields = document.querySelector('[data-vendor-fields]');
            const invitationField = document.querySelector('[data-invitation-field]');
            const termsField = document.querySelector('[data-terms-field]');
            const emailHint = document.querySelector('[data-email-hint]');
            const demoCredentials = document.querySelector('[data-demo-credentials]');
            const demoEmail = demoCredentials?.querySelector('[data-demo-email]');
            const demoPassword = demoCredentials?.querySelector('[data-demo-password]');
            const emailInput = form?.querySelector('[data-auth-email]');
            const passwordInput = form?.querySelector('[data-auth-password]');
            const syncModule = () => {
                const option = moduleSelect?.selectedOptions[0];
                const isVendor = option?.value === 'vendor';
                if (form && option?.dataset.authAction) form.action = option.dataset.authAction;
                if (demoCredentials) {
                    const hasDemoCredentials = Boolean(option?.dataset.demoEmail && option?.dataset.demoPassword);
                    demoCredentials.hidden = !hasDemoCredentials;
                    if (demoEmail) demoEmail.textContent = option?.dataset.demoEmail ?? '';
                    if (demoPassword) demoPassword.textContent = option?.dataset.demoPassword ?? '';
                    if (emailInput && hasDemoCredentials) emailInput.value = option.dataset.demoEmail;
                    if (passwordInput && hasDemoCredentials) passwordInput.value = option.dataset.demoPassword;
                }
                if (vendorFields) {
                    vendorFields.hidden = !isVendor;
                    vendorFields.querySelectorAll('input').forEach((input) => { input.disabled = !isVendor; input.required = isVendor && input.name === 'business_name'; });
                }
                if (invitationField) invitationField.hidden = isVendor;
                if (termsField) {
                    termsField.hidden = !isVendor;
                    const terms = termsField.querySelector('input');
                    if (terms) { terms.disabled = !isVendor; terms.required = isVendor; }
                }
                if (emailHint && !isVendor) {
                    const role = option?.dataset.role;
                    emailHint.textContent = ['student', 'parent'].includes(role) ? '(required without an invitation)' : '(required only without an invitation)';
                }
            };
            moduleSelect?.addEventListener('change', syncModule);
            syncModule();
        })();
    </script>
</body>
</html>

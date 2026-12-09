<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mode === 'login' ? 'Sign in' : 'Create account' }} · Larevion ERP</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
    @endif
    <style>{!! file_get_contents(resource_path('css/erp-2026.css')) !!}</style>
    <style>
        body.account-auth{min-height:100vh;display:grid;place-items:center;padding:32px;background:radial-gradient(ellipse at 8% 5%,#c7d2fe 0,transparent 34%),radial-gradient(ellipse at 95% 90%,#ccfbf1 0,transparent 31%),#f3f6fc}
        .account-auth-layout{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(420px,.95fr);width:min(100%,1100px);min-height:690px;overflow:hidden;border:1px solid rgba(255,255,255,.8);border-radius:26px;background:var(--surface);box-shadow:0 34px 100px rgba(30,41,89,.17)}
        .account-auth-story{position:relative;display:flex;flex-direction:column;justify-content:space-between;min-width:0;overflow:hidden;padding:38px;color:#fff;background:linear-gradient(145deg,#172554 0%,#312e81 52%,#0f766e 130%)}
        .account-auth-story:before,.account-auth-story:after{position:absolute;z-index:0;border:1px solid rgba(255,255,255,.12);border-radius:50%;content:"";pointer-events:none}
        .account-auth-story:before{top:-180px;right:-150px;width:460px;height:460px}.account-auth-story:after{right:-60px;bottom:-240px;width:500px;height:500px}
        .account-auth-story>*{position:relative;z-index:1}
        .account-auth-story-brand{display:inline-flex;align-items:center;gap:11px;width:max-content;color:#fff;text-decoration:none}
        .account-auth-story-brand__mark{display:grid;width:42px;height:42px;place-items:center;border:1px solid rgba(255,255,255,.2);border-radius:14px;background:rgba(255,255,255,.12);box-shadow:0 8px 20px rgba(15,23,42,.16)}
        .account-auth-story-brand strong{display:block;font-size:17px;letter-spacing:-.04em}.account-auth-story-brand small{display:block;margin-top:2px;color:#c7d2fe;font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
        .account-auth-story-copy{max-width:440px;margin:50px 0 34px}.account-auth-story-kicker{display:inline-flex;align-items:center;gap:8px;color:#a7f3d0;font-size:10px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}.account-auth-story-kicker i{width:7px;height:7px;border-radius:50%;background:#34d399;box-shadow:0 0 0 5px rgba(52,211,153,.14)}
        .account-auth-story h2{max-width:420px;margin:18px 0 13px;color:#fff;font-size:clamp(34px,4vw,48px);line-height:1.04;letter-spacing:-.065em}.account-auth-story-copy>p{max-width:390px;margin:0;color:#cbd5e1;font-size:14px;line-height:1.7}
        .account-auth-workspace-preview{padding:16px;border:1px solid rgba(255,255,255,.16);border-radius:18px;background:rgba(15,23,42,.24);box-shadow:0 18px 40px rgba(15,23,42,.15);backdrop-filter:blur(12px)}
        .account-auth-workspace-preview__head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:2px 1px 15px;color:#e2e8f0;font-size:10px;font-weight:700}.account-auth-workspace-preview__head span:last-child{display:inline-flex;align-items:center;gap:6px;color:#a7f3d0;font-size:9px}.account-auth-workspace-preview__head i{width:6px;height:6px;border-radius:50%;background:#34d399}
        .account-auth-workspace-preview__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.account-auth-workspace-preview__grid span{display:flex;align-items:center;gap:9px;min-height:54px;padding:10px;border:1px solid rgba(255,255,255,.11);border-radius:12px;background:rgba(255,255,255,.07);color:#f8fafc;font-size:10px;font-weight:700}.account-auth-workspace-preview__grid i{display:grid;width:29px;height:29px;flex:0 0 auto;place-items:center;border-radius:9px;background:rgba(129,140,248,.22);color:#c7d2fe}.account-auth-workspace-preview__grid span:nth-child(2) i{background:rgba(45,212,191,.18);color:#99f6e4}.account-auth-workspace-preview__grid span:nth-child(3) i{background:rgba(251,191,36,.16);color:#fde68a}.account-auth-workspace-preview__grid span:nth-child(4) i{background:rgba(192,132,252,.18);color:#e9d5ff}
        .account-auth-story-foot{display:flex;flex-wrap:wrap;gap:8px 16px;margin-top:23px;color:#cbd5e1;font-size:10px}.account-auth-story-foot span{display:inline-flex;align-items:center;gap:6px}.account-auth-story-foot .icon{color:#6ee7b7}
        .account-auth-card{align-self:center;width:100%;max-width:530px;margin:auto;padding:46px 48px;border:0;border-radius:0;background:var(--surface);box-shadow:none}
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
        @media(max-width:800px){body.account-auth{padding:18px}.account-auth-layout{grid-template-columns:1fr;width:min(100%,540px);min-height:0;border-radius:22px}.account-auth-story{display:none}.account-auth-card{padding:34px 30px}}
        @media(max-width:420px){body.account-auth{padding:10px}.account-auth-layout{border-radius:17px}.account-auth-card{padding:27px 21px}.account-auth-card h1{font-size:23px}}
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

    <div class="account-auth-layout">
    <aside class="account-auth-story" aria-label="About Larevion ERP">
        <a class="account-auth-story-brand" href="{{ route('home') }}"><span class="account-auth-story-brand__mark"><svg class="icon"><use href="#icon-school"/></svg></span><span><strong>Larevion</strong><small>School ERP</small></span></a>
        <div>
            <div class="account-auth-story-copy"><span class="account-auth-story-kicker"><i></i> One connected school workspace</span><h2>Every role has a place to move work forward.</h2><p>Bring school operations, teaching, learning, families, and approved vendors into a workspace designed around the people who use it.</p></div>
            <div class="account-auth-workspace-preview" aria-hidden="true"><div class="account-auth-workspace-preview__head"><span>Connected workspaces</span><span><i></i> Ready for your role</span></div><div class="account-auth-workspace-preview__grid"><span><i><svg class="icon icon-sm"><use href="#icon-users"/></svg></i>People & admissions</span><span><i><svg class="icon icon-sm"><use href="#icon-book"/></svg></i>Learning & academics</span><span><i><svg class="icon icon-sm"><use href="#icon-chart"/></svg></i>Finance & operations</span><span><i><svg class="icon icon-sm"><use href="#icon-store"/></svg></i>School marketplace</span></div></div>
        </div>
        <div class="account-auth-story-foot"><span><svg class="icon icon-sm"><use href="#icon-shield"/></svg> Role-aware access</span><span><svg class="icon icon-sm"><use href="#icon-check"/></svg> Tenant-scoped workspaces</span></div>
    </aside>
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
    </div>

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

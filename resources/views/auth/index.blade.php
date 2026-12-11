<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mode === 'login' ? 'Sign in' : 'Create account' }} · {{ config('app.name', 'Larevion') }}</title>
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

</head>
<body class="erp-auth-2026 account-auth">
    @php
        $isLogin = $mode === 'login';
        $selectedModuleKey = $module ?? request()->query('module', old('module'));
        $selectedModule = $selectedModule ?? ($selectedModuleKey ? ($modules[$selectedModuleKey] ?? null) : null);
        $isVendorModule = $selectedModuleKey === 'vendor';
        $selectedRole = $selectedModule['role'] ?? null;
        $schoolScopedRoles = ['school_admin', 'school_owner', 'principal', 'teacher', 'student', 'parent', 'accountant', 'hr', 'librarian', 'transport_manager'];
        $requiresSchoolIdentification = $isLogin && in_array($selectedRole, $schoolScopedRoles, true);
        $canRegisterWithoutInvitation = in_array($selectedRole, ['student', 'parent'], true);
        $demoCredentials = $isLogin && $selectedModule && app()->environment(['local', 'testing'])
            ? config('portals.demo_credentials.'.$selectedModuleKey)
            : null;
        $intended = request()->query('intended');
        $dedicatedLoginRoute = $selectedModule['login_route'] ?? null;
        $loginAction = $isLogin && $module && $dedicatedLoginRoute
            ? route($dedicatedLoginRoute.'.store', $intended ? ['intended' => $intended] : [], false)
            : route('login.store', $intended ? ['intended' => $intended] : [], false);
        $dedicatedRegisterRoute = $selectedModule['register_route'] ?? null;
        $registerAction = $isVendorModule
            ? route('vendor.register.store', [], false)
            : ($module
                ? route($dedicatedRegisterRoute.'.store', [], false)
                : route('register.store', [], false));
        $registerUrl = $selectedModuleKey === 'vendor'
            ? route('vendor.register', [], false)
            : (($selectedModuleKey && isset($registrationModules[$selectedModuleKey]))
                ? route($selectedModule['register_route'], [], false)
                : route('register', [], false));
        $loginUrl = $selectedModuleKey && isset($modules[$selectedModuleKey])
            ? route($modules[$selectedModuleKey]['login_route'], [], false)
            : route('login', [], false);
    @endphp

    <div class="account-auth-layout">
    <aside class="account-auth-story" aria-label="About {{ config('app.name', 'Larevion') }}">
        <a class="account-auth-story-brand" href="{{ route('home', [], false) }}"><span class="account-auth-story-brand__mark"><svg class="icon"><use href="#icon-school"/></svg></span><span><strong>{{ config('app.name', 'Larevion') }}</strong><small>School OS</small></span></a>
        <div>
            <div class="account-auth-story-copy"><span class="account-auth-story-kicker"><i></i> One connected school workspace</span><h2>Every role has a place to move work forward.</h2><p>Bring school operations, teaching, learning, families, and approved vendors into a workspace designed around the people who use it.</p></div>
            <div class="account-auth-workspace-preview" aria-hidden="true"><div class="account-auth-workspace-preview__head"><span>Connected workspaces</span><span><i></i> Ready for your role</span></div><div class="account-auth-workspace-preview__grid"><span><i><svg class="icon icon-sm"><use href="#icon-users"/></svg></i>People & admissions</span><span><i><svg class="icon icon-sm"><use href="#icon-book"/></svg></i>Learning & academics</span><span><i><svg class="icon icon-sm"><use href="#icon-chart"/></svg></i>Finance & operations</span><span><i><svg class="icon icon-sm"><use href="#icon-store"/></svg></i>School marketplace</span></div></div>
        </div>
        <div class="account-auth-story-foot"><span><svg class="icon icon-sm"><use href="#icon-shield"/></svg> Role-aware access</span><span><svg class="icon icon-sm"><use href="#icon-check"/></svg> Tenant-scoped workspaces</span></div>
    </aside>
    <main class="account-auth-card">
        <a class="account-auth-home" href="{{ route('home', [], false) }}">← {{ config('app.name', 'Larevion') }}</a>
        <span class="vendor-eyebrow">{{ $isLogin ? 'Secure workspace access' : 'Workspace onboarding' }}</span>
        <h1>{{ $selectedModule['label'] ?? ($isLogin ? 'Sign in' : 'Create your account') }}</h1>
        <p>{{ $selectedModule ? ($isLogin ? 'Sign in to your dedicated '.$selectedModule['label'].' workspace.' : 'Create your dedicated '.$selectedModule['label'].' account.') : ($isLogin ? 'Choose your module so we can take you to the right workspace after authentication.' : 'Choose a module to create the correct account for your workspace.') }}</p>

        @if (session('status'))
            <div class="account-auth-error" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="account-auth-error" role="alert">{{ $errors->first() }}</div>
        @endif

        @if ($mode === 'register' && ! $module)
            <section class="auth-workspace-choice" aria-label="Choose an account workspace">
                <div class="auth-workspace-choice__grid">
                    @foreach ($registrationModules as $key => $moduleOption)
                        <a class="auth-workspace-choice__card" href="{{ route($moduleOption['register_route'], [], false) }}">
                            <span class="auth-workspace-choice__icon auth-workspace-choice__icon--{{ $moduleOption['tone'] }}"><svg class="icon"><use href="#icon-{{ $moduleOption['icon'] }}"/></svg></span>
                            <span><strong>{{ $moduleOption['label'] }}</strong><small>{{ $moduleOption['description'] }}</small></span>
                            <svg class="icon icon-sm auth-workspace-choice__arrow"><use href="#icon-arrow"/></svg>
                        </a>
                    @endforeach
                </div>
                <div class="account-auth-meta"><a class="account-auth-link" href="{{ route('login', [], false) }}">Already have an account? Sign in</a></div>
            </section>
        @else
            @if (! $isLogin)
                <div class="account-auth-context"><span>Workspace</span><span><strong>{{ $selectedModule['label'] ?? 'Workspace' }}</strong></span></div>
            @endif

            <form id="auth-form" class="account-auth-form" method="POST" action="{{ $isLogin ? $loginAction : $registerAction }}" data-auth-form data-vendor-registration="{{ $isVendorModule ? 'true' : 'false' }}" data-registration-role="{{ $selectedRole ?? '' }}">
                @csrf
                @if ($isLogin)
                    @if (! $module)
                        <label class="account-auth-role-picker">Sign in as
                            <select name="module" data-auth-role-select required>
                                <option value="auto" @selected(($selectedModuleKey ?? 'auto') === 'auto')>Auto-detect my workspace</option>
                                @foreach ($modules as $moduleKey => $moduleOption)
                                    <option value="{{ $moduleKey }}" data-requires-school="{{ in_array($moduleOption['role'] ?? null, $schoolScopedRoles, true) ? 'true' : 'false' }}" @selected($selectedModuleKey === $moduleKey)>{{ $moduleOption['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                    @else
                        <input type="hidden" name="module" value="{{ $selectedModuleKey }}">
                        <div class="account-auth-context"><span>Role</span><span><strong>{{ $selectedModule['label'] ?? 'Workspace' }}</strong></span></div>
                    @endif
                    @if ($demoCredentials)
                        <div class="account-auth-demo" role="note"><strong>Demo credentials</strong><span>Email: <code>{{ $demoCredentials['email'] }}</code></span><span>Password: <code>{{ $demoCredentials['password'] }}</code></span></div>
                    @endif
                    <label class="account-auth-school-field" data-school-field>School workspace <span data-school-required-label>{{ $requiresSchoolIdentification ? '(required)' : '(optional)' }}</span><input type="text" name="school_slug" value="{{ old('school_slug') }}" placeholder="e.g. greenwood-academy" autocomplete="organization" data-school-input @if ($requiresSchoolIdentification) required @endif><small class="account-auth-field-hint" data-school-hint>Use the school workspace slug supplied by your school administrator.</small>@error('school_slug')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label>Email address or username<input type="text" name="login" value="{{ old('login', $demoCredentials['email'] ?? '') }}" required autocomplete="username" autofocus>@error('login')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label>Password<input type="password" name="password" value="{{ $demoCredentials['password'] ?? '' }}" required autocomplete="current-password">@error('password')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label><span><input type="checkbox" name="remember" value="1"> Keep me signed in</span><a class="account-auth-link" href="{{ route('password.request', [], false) }}">Forgot password?</a></label>
                @else
                    <input type="hidden" name="module" value="{{ $selectedModuleKey ?? '' }}">
                    <div class="account-auth-vendor-fields" data-vendor-fields @if (! $isVendorModule) hidden @endif>
                        <label>Business name<input type="text" name="business_name" value="{{ old('business_name') }}" autocomplete="organization" @disabled(! $isVendorModule)>@error('business_name')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                        <label>Phone (optional)<input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" @disabled(! $isVendorModule)>@error('phone')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    </div>
                    <label>Email address <span>{{ $isVendorModule || ! $selectedModule ? 'required' : ($canRegisterWithoutInvitation ? '(required without an invitation)' : '(required only without an invitation)') }}</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="email">@error('email')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label data-invitation-field @if ($isVendorModule) hidden @endif>Invitation token <span>{{ $canRegisterWithoutInvitation ? '(optional)' : '(required)' }}</span><input type="text" name="invitation_token" value="{{ old('invitation_token') }}" autocomplete="one-time-code">@error('invitation_token')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label>Your name<input type="text" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label>Password<input type="password" name="password" required autocomplete="new-password">@error('password')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
                    <label data-terms-field @if (! $isVendorModule) hidden @endif><span><input type="checkbox" name="terms" value="1" @checked(old('terms')) @disabled(! $isVendorModule)> I agree to the marketplace terms.</span>@error('terms')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                @endif
                <button class="ui-button ui-button--primary" type="submit">{{ $isLogin ? 'Sign in' : 'Create account' }}</button>
            </form>

            @if (! $isLogin || $selectedModuleKey === 'vendor' || $canRegisterWithoutInvitation)
                <div class="account-auth-meta"><a class="account-auth-link" href="{{ $isLogin ? $registerUrl : $loginUrl }}">{{ $isLogin ? 'Create an account' : 'Already registered? Sign in' }}</a></div>
            @endif
        @endif
    </main>
    </div>

    <script>
        (() => {
            const form = document.querySelector('[data-auth-form]');
            const vendorFields = document.querySelector('[data-vendor-fields]');
            const invitationField = document.querySelector('[data-invitation-field]');
            const termsField = document.querySelector('[data-terms-field]');
            const roleSelect = document.querySelector('[data-auth-role-select]');
            const schoolInput = document.querySelector('[data-school-input]');
            const schoolRequiredLabel = document.querySelector('[data-school-required-label]');
            const schoolHint = document.querySelector('[data-school-hint]');
            const isVendor = form?.dataset.vendorRegistration === 'true';
            const syncSchoolRequirement = () => {
                if (!schoolInput) {
                    return;
                }

                const selectedOption = roleSelect?.selectedOptions[0];
                const requiresSchool = selectedOption?.dataset.requiresSchool === 'true' || @json($requiresSchoolIdentification);
                schoolInput.required = requiresSchool;
                if (schoolRequiredLabel) {
                    schoolRequiredLabel.textContent = requiresSchool ? '(required)' : '(optional)';
                }
                if (schoolHint) {
                    schoolHint.textContent = requiresSchool
                        ? 'Use the school workspace slug supplied by your school administrator.'
                        : 'Platform and vendor accounts can leave this blank.';
                }
            };
            roleSelect?.addEventListener('change', syncSchoolRequirement);
            syncSchoolRequirement();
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
        })();
    </script>
</body>
</html>

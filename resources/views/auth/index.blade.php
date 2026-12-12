<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mode === 'login' ? 'Sign in' : 'Create account' }} · SchoolOS</title>
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

</head>
<body class="schoolos-access-page">
    @php
        $isLogin = $mode === 'login';
        $selectedModuleKey = $module ?? request()->query('module', old('module'));
        $selectedModule = $selectedModule ?? ($selectedModuleKey ? ($modules[$selectedModuleKey] ?? null) : null);
        $isVendorModule = $selectedModuleKey === 'vendor';
        $selectedRole = $selectedModule['role'] ?? null;
        $schoolScopedRoles = ['school_admin', 'school_owner', 'principal', 'teacher', 'student', 'parent', 'accountant', 'hr', 'librarian', 'transport_manager'];
        $requiresSchoolIdentification = $isLogin && in_array($selectedRole, $schoolScopedRoles, true);
        $requiresSchoolRegistration = ! $isLogin && in_array($selectedRole, $schoolScopedRoles, true);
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

    <div class="schoolos-access">
        @include('partials.schoolos-auth-brand')
        <main class="schoolos-access-form">
            <h1>{{ $isLogin ? 'Welcome back' : 'Create your account' }}</h1>
            <p>{{ $selectedModule ? 'Continue to your '.$selectedModule['label'].' workspace.' : 'Continue to your authorized SchoolOS workspace.' }}</p>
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

            <form id="auth-form" class="account-auth-form" method="POST" action="{{ $isLogin ? $loginAction : $registerAction }}" data-auth-form data-vendor-registration="{{ $isVendorModule ? 'true' : 'false' }}">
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
                    @endif
                    <details data-school-field @if ($requiresSchoolIdentification || old('school_slug') || $errors->has('school_slug')) open @endif>
                        <summary>School workspace <span data-school-required-label>{{ $requiresSchoolIdentification ? '(required)' : '(optional)' }}</span></summary>
                        <label class="account-auth-school-field">School workspace slug
                            <input type="text" name="school_slug" value="{{ old('school_slug') }}" placeholder="e.g. greenwood-academy" autocomplete="organization" data-school-input @if ($requiresSchoolIdentification) required @endif>
                            <small class="account-auth-field-hint">Use the slug supplied by your school administrator.</small>
                            @error('school_slug')<small class="account-auth-field-error">{{ $message }}</small>@enderror
                        </label>
                    </details>
                    <label>Email address or username<input type="text" name="login" value="{{ old('login') }}" required autocomplete="username" autofocus>@error('login')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label>Password<input type="password" name="password" required autocomplete="current-password">@error('password')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label><span><input type="checkbox" name="remember" value="1"> Keep me signed in</span><a class="account-auth-link" href="{{ route('password.request', [], false) }}">Forgot password?</a></label>
                @else
                    <input type="hidden" name="module" value="{{ $selectedModuleKey ?? '' }}">
                    @if ($requiresSchoolRegistration)
                        <label>School workspace <span>(required)</span><input type="text" name="school_slug" value="{{ old('school_slug') }}" placeholder="e.g. greenwood-academy" autocomplete="organization" required>@error('school_slug')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    @endif
                    <div class="account-auth-vendor-fields" data-vendor-fields @if (! $isVendorModule) hidden @endif>
                        <label>Business name<input type="text" name="business_name" value="{{ old('business_name') }}" autocomplete="organization" @disabled(! $isVendorModule)>@error('business_name')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                        <label>Phone (optional)<input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" @disabled(! $isVendorModule)>@error('phone')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    </div>
                    <label>Email address <span>(required)</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label>Your name<input type="text" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label>Password<input type="password" name="password" required autocomplete="new-password">@error('password')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                    <label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
                    <label data-terms-field @if (! $isVendorModule) hidden @endif><span><input type="checkbox" name="terms" value="1" @checked(old('terms')) @disabled(! $isVendorModule)> I agree to the marketplace terms.</span>@error('terms')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
                @endif
                <button class="ui-button ui-button--primary" type="submit">{{ $isLogin ? 'Sign in' : 'Create account' }}</button>
            </form>

            @if (! $isLogin || ! $selectedModule || $isVendorModule)
                <div class="account-auth-meta"><a class="account-auth-link" href="{{ $isLogin ? $registerUrl : $loginUrl }}">{{ $isLogin ? 'Create a vendor account' : 'Already registered? Sign in' }}</a></div>
            @endif
        @endif
        <a class="account-auth-link" href="{{ route('website.help-center') }}">Need help?</a>
        @include('partials.schoolos-policy-links')
    </main>
    </div>

    <script>
        (() => {
            const form = document.querySelector('[data-auth-form]');
            const vendorFields = document.querySelector('[data-vendor-fields]');
            const termsField = document.querySelector('[data-terms-field]');
            const roleSelect = document.querySelector('[data-auth-role-select]');
            const schoolInput = document.querySelector('[data-school-input]');
            const schoolField = document.querySelector('[data-school-field]');
            const schoolRequiredLabel = document.querySelector('[data-school-required-label]');
            const isVendor = form?.dataset.vendorRegistration === 'true';
            const syncSchoolRequirement = () => {
                if (!schoolInput) {
                    return;
                }

                const selectedOption = roleSelect?.selectedOptions[0];
                const requiresSchool = selectedOption ? selectedOption.dataset.requiresSchool === 'true' : @json($requiresSchoolIdentification);
                schoolInput.required = requiresSchool;
                if (requiresSchool && schoolField) {
                    schoolField.open = true;
                }
                if (schoolRequiredLabel) {
                    schoolRequiredLabel.textContent = requiresSchool ? '(required)' : '(optional)';
                }
            };
            roleSelect?.addEventListener('change', syncSchoolRequirement);
            schoolInput?.addEventListener('invalid', () => {
                if (schoolField) {
                    schoolField.open = true;
                }
            });
            syncSchoolRequirement();
            if (vendorFields) {
                vendorFields.hidden = !isVendor;
                vendorFields.querySelectorAll('input').forEach((input) => { input.disabled = !isVendor; input.required = isVendor && input.name === 'business_name'; });
            }
            if (termsField) {
                termsField.hidden = !isVendor;
                const terms = termsField.querySelector('input');
                if (terms) { terms.disabled = !isVendor; terms.required = isVendor; }
            }
        })();
    </script>
    @include('partials.workspace-toast-flash')
</body>
</html>

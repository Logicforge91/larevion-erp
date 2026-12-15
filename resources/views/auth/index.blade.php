@extends('layouts.auth')

@section('title', $mode === 'login' ? 'Sign in' : 'Create account')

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
    $loginAction = route('login.store', $intended ? ['intended' => $intended] : [], false);
    $registerAction = route('register.store', [], false);
    $registerUrl = route('register', $selectedModuleKey && isset($modules[$selectedModuleKey]) ? ['module' => $selectedModuleKey] : [], false);
    $loginUrl = route('login', $selectedModuleKey && isset($modules[$selectedModuleKey]) ? ['module' => $selectedModuleKey] : [], false);
@endphp

@section('content')
    <h2>{{ $isLogin ? 'Welcome back' : 'Create your account' }}</h2>
    <p>{{ $selectedModule ? 'Continue to your '.$selectedModule['label'].' workspace.' : 'Sign in once — EduNexa opens the workspace your account is authorised for.' }}</p>

    @if (session('status'))
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>{{ session('status') }}</span>
        </div>
    @endif
    @if (session('warning'))
        <div class="en-alert" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#icon-warning"/></svg><span>{{ session('warning') }}</span>
        </div>
    @endif
    @if ($errors->any())
        <div class="en-alert" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#icon-warning"/></svg><span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if ($mode === 'register' && ! $module)
        <div class="en-workspace-grid" data-en-workspace-grid aria-label="Choose an account workspace">
            @foreach ($registrationModules as $key => $moduleOption)
                <button type="button" data-en-workspace="{{ $key }}" data-href="{{ route('register', ['module' => $key], false) }}">
                    <svg class="icon" aria-hidden="true"><use href="#icon-{{ $moduleOption['icon'] }}"/></svg>
                    <span>{{ $moduleOption['label'] }}</span>
                </button>
            @endforeach
        </div>
        <p class="en-foot">School accounts are created by invitation from your school administrator.<br>
            <a class="en-link" href="{{ route('login', [], false) }}">Already have an account? Sign in</a></p>
    @elseif ($invitationOnly ?? false)
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-shield"/></svg>
            <span>Accounts for this workspace are created by invitation from your administrator. Ask them to send you an invitation, then use the sign-in page link in that invitation.</span>
        </div>
        <p class="en-foot"><a class="en-link" href="{{ route('login', [], false) }}">Already have an account? Sign in</a></p>
    @else
        @php($loginActiveTab = $errors->any() ? 'signin' : 'workspace')
        @if ($isLogin && ! $module)
            <div class="en-reg-tabs en-login-tabs" role="tablist" aria-label="Sign-in steps">
                <button type="button" role="tab" id="login-tab-workspace" aria-controls="login-panel-workspace" aria-selected="{{ $loginActiveTab === 'workspace' ? 'true' : 'false' }}" tabindex="{{ $loginActiveTab === 'workspace' ? '0' : '-1' }}" data-en-login-tab="workspace"><span aria-hidden="true">1</span>Workspace</button>
                <button type="button" role="tab" id="login-tab-signin" aria-controls="auth-form" aria-selected="{{ $loginActiveTab === 'signin' ? 'true' : 'false' }}" tabindex="{{ $loginActiveTab === 'signin' ? '0' : '-1' }}" data-en-login-tab="signin"><span aria-hidden="true">2</span>Sign in</button>
            </div>
            <div class="en-workspace-grid en-workspace-grid--login en-login-panel" id="login-panel-workspace" data-en-workspace-grid role="tabpanel" aria-labelledby="login-tab-workspace" tabindex="0" {{ $loginActiveTab === 'workspace' ? '' : 'hidden' }}>
                <button type="button" data-en-workspace="auto" class="{{ ($selectedModuleKey ?? 'auto') === 'auto' ? 'is-selected' : '' }}" aria-pressed="{{ ($selectedModuleKey ?? 'auto') === 'auto' ? 'true' : 'false' }}">
                    <svg class="icon" aria-hidden="true"><use href="#icon-grid"/></svg><span>Auto-detect</span>
                </button>
                @foreach (config('edunexa.workspaces') as $wsKey => $wsOption)
                    <button type="button" data-en-workspace="{{ $wsKey }}" class="{{ $selectedModuleKey === $wsKey ? 'is-selected' : '' }}" aria-pressed="{{ $selectedModuleKey === $wsKey ? 'true' : 'false' }}">
                        <svg class="icon" aria-hidden="true"><use href="#icon-{{ $wsOption['icon'] }}"/></svg><span>{{ $wsOption['label'] }}</span>
                    </button>
                @endforeach
                <div class="en-login-panel-nav">
                    <button class="en-reg-next" type="button" data-en-login-goto="signin">Continue to sign in <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></button>
                </div>
            </div>
        @elseif ($selectedModule)
            <div class="en-alert en-alert--success" role="status" style="margin-bottom:18px">
                <svg class="icon" aria-hidden="true"><use href="#icon-{{ $selectedModule['icon'] ?? 'school' }}"/></svg>
                <span>{{ $selectedModule['label'] }} workspace{{ $isVendorModule ? ' · marketplace vendor account' : '' }}</span>
            </div>
        @endif

        <form id="auth-form" method="POST" action="{{ $isLogin ? $loginAction : $registerAction }}" data-en-form data-vendor-registration="{{ $isVendorModule ? 'true' : 'false' }}" @if ($isLogin && ! $module) class="en-login-panel" role="tabpanel" aria-labelledby="login-tab-signin" tabindex="0" {{ $loginActiveTab === 'signin' ? '' : 'hidden' }} @endif>
            @csrf
            @if ($isLogin)
                @if (! $module)
                    <button class="en-reg-back en-login-back" type="button" data-en-login-goto="workspace"><svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg> Back to workspace</button>
                    <div class="en-field en-workspace-select-field">
                        <label class="en-field__label" for="auth-module">Workspace</label>
                        <select id="auth-module" class="en-input" name="module" data-en-workspace-select required>
                            <option value="auto" data-requires-school="false" @selected(($selectedModuleKey ?? 'auto') === 'auto')>Auto-detect my workspace</option>
                            @foreach ($modules as $moduleKey => $moduleOption)
                                <option value="{{ $moduleKey }}" data-requires-school="{{ in_array($moduleOption['role'] ?? null, $schoolScopedRoles, true) ? 'true' : 'false' }}" @selected($selectedModuleKey === $moduleKey)>{{ $moduleOption['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="module" value="{{ $selectedModuleKey }}">
                @endif

                <details data-school-field @if ($requiresSchoolIdentification || old('school_slug', is_string(request()->query('school_slug')) ? request()->query('school_slug') : '') || $errors->has('school_slug')) open @endif>
                    <summary class="en-field__label en-disclosure__summary">School workspace <span data-school-required-label>{{ $requiresSchoolIdentification ? '*' : '(optional)' }}</span></summary>
                    <div class="en-field">
                        <label class="en-field__label" for="school-slug">School workspace slug</label>
                        <div class="en-input-wrap">
                            <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-school"/></svg>
                            <input id="school-slug" class="en-input" type="text" name="school_slug" value="{{ old('school_slug', is_string(request()->query('school_slug')) ? request()->query('school_slug') : '') }}" placeholder="e.g. greenwood-academy" autocomplete="organization" data-school-input aria-invalid="{{ $errors->has('school_slug') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('school_slug') ? 'school-slug-error' : 'school-slug-hint' }}" @if ($requiresSchoolIdentification) required @endif>
                        </div>
                        <small class="en-field__hint" id="school-slug-hint">Use the slug supplied by your school administrator.</small>
                        @error('school_slug')<small class="en-field__error" id="school-slug-error">{{ $message }}</small>@enderror
                    </div>
                </details>

                <div class="en-field">
                    <label class="en-field__label" for="login">Email address or username <span aria-hidden="true">*</span></label>
                    <div class="en-input-wrap">
                        <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-users"/></svg>
                        <input id="login" class="en-input" type="text" name="login" value="{{ old('login') }}" required autocomplete="username" autofocus placeholder="you@school.edu" @if ($errors->has('login')) aria-invalid="true" aria-describedby="login-error" @endif>
                    </div>
                    @error('login')<small class="en-field__error" id="login-error">{{ $message }}</small>@enderror
                </div>

                <div class="en-field">
                    <label class="en-field__label" for="password">Password <span aria-hidden="true">*</span></label>
                    <div class="en-input-wrap">
                        <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-shield"/></svg>
                        <input id="password" class="en-input" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password" @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                        <button class="en-password-toggle" type="button" data-en-password-toggle aria-label="Show password" aria-pressed="false"><svg class="icon" aria-hidden="true"><use href="#icon-eye"/></svg></button>
                    </div>
                    @error('password')<small class="en-field__error" id="password-error">{{ $message }}</small>@enderror
                </div>

                <div class="en-row-between">
                    <label class="en-check-label"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me signed in</label>
                    <a class="en-link" href="{{ route('password.request', [], false) }}">Forgot password?</a>
                </div>
            @else
                <input type="hidden" name="module" value="{{ $selectedModuleKey ?? '' }}">
                @if ($requiresSchoolRegistration)
                    <div class="en-field">
                        <label class="en-field__label" for="reg-school">School workspace <span aria-hidden="true">*</span></label>
                        <div class="en-input-wrap">
                            <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-school"/></svg>
                            <input id="reg-school" class="en-input" type="text" name="school_slug" value="{{ old('school_slug') }}" placeholder="e.g. greenwood-academy" autocomplete="organization" required>
                        </div>
                        @error('school_slug')<small class="en-field__error">{{ $message }}</small>@enderror
                    </div>
                @endif
                <div data-vendor-fields @if (! $isVendorModule) hidden @endif>
                    <div class="en-field">
                        <label class="en-field__label" for="business-name">Business name <span aria-hidden="true">*</span></label>
                        <input id="business-name" class="en-input" type="text" name="business_name" value="{{ old('business_name') }}" autocomplete="organization" @disabled(! $isVendorModule)>
                        @error('business_name')<small class="en-field__error">{{ $message }}</small>@enderror
                    </div>
                    <div class="en-field">
                        <label class="en-field__label" for="phone">Phone (optional)</label>
                        <input id="phone" class="en-input" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" @disabled(! $isVendorModule)>
                        @error('phone')<small class="en-field__error">{{ $message }}</small>@enderror
                    </div>
                </div>
                <div class="en-field">
                    <label class="en-field__label" for="reg-email">Email address <span aria-hidden="true">*</span></label>
                    <div class="en-input-wrap">
                        <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-mail"/></svg>
                        <input id="reg-email" class="en-input" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@business.com" @if ($errors->has('email')) aria-invalid="true" aria-describedby="reg-email-error" @endif>
                    </div>
                    @error('email')<small class="en-field__error" id="reg-email-error">{{ $message }}</small>@enderror
                </div>
                <div class="en-field">
                    <label class="en-field__label" for="reg-name">Your name <span aria-hidden="true">*</span></label>
                    <input id="reg-name" class="en-input" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="Your full name" @if ($errors->has('name')) aria-invalid="true" aria-describedby="reg-name-error" @endif>
                    @error('name')<small class="en-field__error" id="reg-name-error">{{ $message }}</small>@enderror
                </div>
                <div class="en-field">
                    <label class="en-field__label" for="reg-password">Password <span aria-hidden="true">*</span></label>
                    <div class="en-input-wrap">
                        <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-shield"/></svg>
                        <input id="reg-password" class="en-input" type="password" name="password" required autocomplete="new-password" minlength="12" placeholder="At least 12 characters" @if ($errors->has('password')) aria-invalid="true" aria-describedby="reg-password-error" @endif>
                        <button class="en-password-toggle" type="button" data-en-password-toggle aria-label="Show password" aria-pressed="false"><svg class="icon" aria-hidden="true"><use href="#icon-eye"/></svg></button>
                    </div>
                    @error('password')<small class="en-field__error" id="reg-password-error">{{ $message }}</small>@enderror
                </div>
                <div class="en-field">
                    <label class="en-field__label" for="reg-password-confirmation">Confirm password <span aria-hidden="true">*</span></label>
                    <div class="en-input-wrap">
                        <svg class="icon en-input-icon" aria-hidden="true"><use href="#icon-shield"/></svg>
                        <input id="reg-password-confirmation" class="en-input" type="password" name="password_confirmation" required autocomplete="new-password" minlength="12" placeholder="Repeat your password" @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="reg-password-confirmation-error" @endif>
                        <button class="en-password-toggle" type="button" data-en-password-toggle aria-label="Show password" aria-pressed="false"><svg class="icon" aria-hidden="true"><use href="#icon-eye"/></svg></button>
                    </div>
                    @error('password_confirmation')<small class="en-field__error" id="reg-password-confirmation-error">{{ $message }}</small>@enderror
                </div>
                <label class="en-check-label" data-terms-field @if (! $isVendorModule) hidden @endif style="margin-bottom:16px">
                    <input type="checkbox" name="terms" value="1" @checked(old('terms')) @disabled(! $isVendorModule)> I agree to the marketplace terms.
                </label>
                @error('terms')<small class="en-field__error">{{ $message }}</small>@enderror
            @endif

            <button class="en-submit" type="submit">
                <span data-en-submit-label>{{ $isLogin ? 'Sign in to EduNexa' : 'Create account' }}</span>
                <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg>
            </button>
        </form>

        @if (! $isLogin || ! $selectedModule || $isVendorModule)
            <p class="en-foot"><a class="en-link" href="{{ $isLogin ? $registerUrl : $loginUrl }}">{{ $isLogin ? 'Create a vendor account' : 'Already registered? Sign in' }}</a></p>
        @endif
    @endif

    <p class="en-foot">
        <a class="en-link" href="{{ route('website.help-center', [], false) }}">Need help signing in?</a><br>
        <span>Protected by role-based access · EduNexa School ERP</span>
    </p>

    <script>
        (() => {
            const form = document.querySelector('[data-en-form]');
            const vendorFields = document.querySelector('[data-vendor-fields]');
            const termsField = document.querySelector('[data-terms-field]');
            const roleSelect = document.querySelector('[data-en-workspace-select]');
            const schoolInput = document.querySelector('[data-school-input]');
            const schoolField = document.querySelector('[data-school-field]');
            const schoolRequiredLabel = document.querySelector('[data-school-required-label]');
            const isVendor = form?.dataset.vendorRegistration === 'true';
            const syncSchoolRequirement = () => {
                if (!schoolInput) return;
                const selectedOption = roleSelect?.selectedOptions[0];
                const requiresSchool = selectedOption ? selectedOption.dataset.requiresSchool === 'true' : @json($requiresSchoolIdentification);
                schoolInput.required = requiresSchool;
                if (requiresSchool && schoolField) schoolField.open = true;
                if (schoolRequiredLabel) schoolRequiredLabel.textContent = requiresSchool ? '*' : '(optional)';
            };
            roleSelect?.addEventListener('change', syncSchoolRequirement);
            schoolInput?.addEventListener('invalid', () => { if (schoolField) schoolField.open = true; });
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
@endsection

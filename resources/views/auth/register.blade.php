<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create account · Larevion ERP</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    @endif
    <style>body.account-auth{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--canvas)}.account-auth-card{width:min(100%,500px);padding:32px;border:1px solid var(--line);border-radius:16px;background:var(--surface);box-shadow:var(--shadow-sm)}.account-auth-card h1{margin:10px 0;color:var(--ink);font-size:26px}.account-auth-card p{color:var(--muted);font-size:13px;line-height:1.55}.account-auth-form{display:grid;gap:14px;margin-top:22px}.account-auth-form label{display:grid;gap:7px;color:var(--ink-soft);font-size:12px;font-weight:700}.account-auth-form input,.account-auth-form select{width:100%;min-height:42px;padding:8px 11px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit}.account-auth-form .ui-button{justify-content:center}.account-auth-error{padding:10px;border-radius:8px;color:var(--danger);background:var(--red-soft);font-size:12px}.account-auth-field-error{color:var(--danger);font-size:11px;font-weight:500}.account-auth-context{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px;border:1px solid var(--line);border-radius:9px;background:var(--canvas);color:var(--ink-soft);font-size:12px}.account-auth-context strong{display:block;color:var(--ink);font-size:13px}.account-auth-help{padding:11px;border:1px solid var(--line);border-radius:9px;color:var(--muted);background:var(--canvas);font-size:11px;line-height:1.5}.account-auth-options{display:grid;gap:8px;padding:11px;border:1px solid var(--line);border-radius:9px;background:var(--canvas);color:var(--muted);font-size:11px}.account-auth-options-list{display:flex;flex-wrap:wrap;gap:7px}.account-auth-option{padding:5px 8px;border:1px solid var(--line);border-radius:999px;background:var(--surface);color:var(--brand-primary);font-size:11px}.account-auth-meta{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px 12px;margin-top:18px}.account-auth-link{color:var(--brand-primary);font-size:12px}.account-auth-home{display:inline-flex;align-items:center;gap:5px;color:var(--muted);font-size:12px}</style>
</head>
<body class="account-auth">
    @php
        $selectedModuleKey = $module ?? request()->query('module');
        $selectedModule = $selectedModule ?? ($selectedModuleKey ? ($modules[$selectedModuleKey] ?? null) : null);
        $canRegisterWithoutInvitation = in_array($selectedModule['role'] ?? null, ['student', 'parent'], true);
        $registerAction = $module ? route('module.register.store', ['module' => $module]) : route('register.store');
        $loginUrl = $selectedModuleKey && isset($modules[$selectedModuleKey])
            ? route('module.login', ['module' => $selectedModuleKey])
            : route('login');
    @endphp
    <main class="account-auth-card"><a class="account-auth-home" href="{{ route('home') }}">← Larevion ERP</a><span class="vendor-eyebrow">Workspace onboarding</span><h1>{{ $selectedModule['label'] ?? 'Create your account' }}</h1><p>{{ $selectedModule ? 'Create your dedicated '.$selectedModule['label'].' account.' : 'Use the invitation sent by your school or platform administrator.' }}</p>
        @if ($errors->any())<div class="account-auth-error" role="alert">{{ $errors->first() }}</div>@endif
        <div class="account-auth-help">Student and Parent accounts may register with an email address without an invitation token. Super Admin, school staff and other protected workspaces require a valid invitation. Vendors use the separate <a class="account-auth-link" href="{{ route('vendor.register') }}">vendor registration</a>.</div>
        @if (! $module)
            <nav class="account-auth-options" aria-label="Registration options"><span>Register for a workspace</span><div class="account-auth-options-list">@foreach ($modules as $key => $moduleOption)<a class="account-auth-option" href="{{ route('module.register', ['module' => $key]) }}">{{ $moduleOption['label'] }}</a>@endforeach<a class="account-auth-option" href="{{ route('vendor.register') }}">Vendor</a></div></nav>
        @endif
        <form class="account-auth-form" method="POST" action="{{ $registerAction }}">@csrf
            @if ($module)
                <div class="account-auth-context"><span>Workspace</span><span><strong>{{ $selectedModule['label'] }}</strong>@unless ($canRegisterWithoutInvitation)<a class="account-auth-link" href="{{ route('register') }}">Change module</a>@endunless</span></div>
                <input type="hidden" name="module" value="{{ $module }}">
            @else
                <label>Workspace module<select name="module" required data-registration-module><option value="">Select your module</option>@foreach ($modules as $key => $moduleOption)<option value="{{ $key }}" data-role="{{ $moduleOption['role'] }}" @selected(old('module') === $key)>{{ $moduleOption['label'] }}</option>@endforeach</select>@error('module')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            @endif
            <label>Email address <span data-email-hint>{{ $canRegisterWithoutInvitation ? '(required without an invitation)' : '(required only without an invitation)' }}</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="email">@error('email')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            <label>Invitation token <span data-token-hint>{{ $canRegisterWithoutInvitation ? '(optional)' : '(required)' }}</span><input type="text" name="invitation_token" value="{{ old('invitation_token') }}" autocomplete="one-time-code">@error('invitation_token')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            <label>Your name<input type="text" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            <label>Password<input type="password" name="password" required autocomplete="new-password">@error('password')<small class="account-auth-field-error">{{ $message }}</small>@enderror</label>
            <label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <button class="ui-button ui-button--primary" type="submit">Create account</button>
        </form>
        <div class="account-auth-meta"><a class="account-auth-link" href="{{ $loginUrl }}">Already registered? Sign in</a></div>
    </main>
    <script>
        (() => {
            const moduleSelect = document.querySelector('[data-registration-module]');
            const emailHint = document.querySelector('[data-email-hint]');
            const tokenHint = document.querySelector('[data-token-hint]');
            const updateHints = () => {
                const role = moduleSelect?.selectedOptions[0]?.dataset.role;
                const canRegisterWithoutInvitation = ['student', 'parent'].includes(role);
                if (emailHint) emailHint.textContent = canRegisterWithoutInvitation ? '(required without an invitation)' : '(required only without an invitation)';
                if (tokenHint) tokenHint.textContent = canRegisterWithoutInvitation ? '(optional)' : '(required)';
            };
            moduleSelect?.addEventListener('change', updateHints);
            updateHints();
        })();
    </script>
</body>
</html>

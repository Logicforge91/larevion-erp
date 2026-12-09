<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4F46E5">
    <meta name="description" content="Larevion ERP connects school operations, learning, families and marketplace partners.">
    <title>Larevion ERP · Connected school operations</title>
    <script>(() => { try { document.documentElement.dataset.theme = localStorage.getItem('larevion-theme') || 'light'; } catch (error) { document.documentElement.dataset.theme = 'light'; } })();</script>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}{!! file_get_contents(resource_path('css/erp-identity.css')) !!}</style>
    @endif
</head>
<body class="platform-home">
    @include('school-admin.partials.icons')
    <header class="platform-home-header">
        <a class="platform-home-brand" href="{{ route('home') }}" aria-label="Larevion ERP home"><span class="platform-home-brand__mark"><svg class="icon"><use href="#icon-school"/></svg></span><span><strong>Larevion</strong><small>ERP</small></span></a>
        <nav class="platform-home-nav" aria-label="Primary navigation"><a href="#modules">Portals</a><a href="#capabilities">Capabilities</a><a href="{{ route('school.public') }}">School website</a></nav>
        <div class="platform-home-actions"><button class="ui-button ui-button--icon" type="button" data-theme-toggle aria-label="Toggle dark mode"><span data-theme-icon>☾</span></button><a class="ui-button ui-button--quiet" href="{{ route('login') }}">Sign in</a><a class="ui-button ui-button--primary" href="{{ route('register') }}">Create account</a></div>
    </header>

    <main>
        <section class="platform-home-hero">
            <div class="platform-home-hero__copy"><span class="platform-home-eyebrow"><i></i> Connected school operations</span><h1>One calm workspace for every part of school life.</h1><p>Bring administration, teaching, learning, families and approved vendors together in a secure school ERP built for the way your community works.</p><div class="platform-home-hero__actions"><a class="ui-button ui-button--primary" href="#modules">Choose your workspace <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a><a class="ui-button ui-button--outline" href="{{ route('login') }}">Sign in to Larevion</a></div><div class="platform-home-trust"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg> Role-based access</span><span><svg class="icon icon-sm"><use href="#icon-check"/></svg> School-scoped data</span><span><svg class="icon icon-sm"><use href="#icon-check"/></svg> Web and mobile ready</span></div></div>
            <div class="platform-home-hero__visual" aria-label="Larevion workspace preview"><div class="platform-home-orbit platform-home-orbit--one"></div><div class="platform-home-orbit platform-home-orbit--two"></div><div class="platform-home-preview"><div class="platform-home-preview__top"><span class="platform-home-preview__dots"><i></i><i></i><i></i></span><span>School workspace</span><span class="platform-home-preview__status"><i></i> Live</span></div><div class="platform-home-preview__body"><aside><span class="platform-home-preview__logo"><svg class="icon icon-sm"><use href="#icon-school"/></svg></span><i></i><i></i><i></i><i></i></aside><div><span class="platform-home-preview__label">Today at a glance</span><strong>Everything in one view.</strong><div class="platform-home-preview__cards"><span><i></i><b></b><small></small></span><span><i></i><b></b><small></small></span><span><i></i><b></b><small></small></span></div><div class="platform-home-preview__chart"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div></div></div></div></div>
        </section>

        <section class="platform-home-section" id="modules"><div class="platform-home-section-heading"><div><span class="platform-home-eyebrow">ROLE-BASED PORTALS</span><h2>Start where your work happens.</h2><p>Choose a module to open its dedicated sign-in flow. Your permissions and school scope are enforced by the backend.</p></div><a class="platform-home-text-link" href="{{ route('login') }}">Open sign in <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div><div class="platform-home-module-grid">
            @foreach ($modules as $key => $module)
                @php
                    $loginRoute = $module['login_route'] ?? 'module.login';
                    $loginParameters = isset($module['login_route']) ? [] : ['module' => $key];
                    $registerRoute = $module['register_route'] ?? 'module.register';
                    $registerParameters = isset($module['register_route']) ? [] : ['module' => $key];
                @endphp
                <a class="platform-home-module-card" href="{{ route($loginRoute, $loginParameters) }}" data-module-login="{{ route('module.login', ['module' => $key]) }}" data-module-register="{{ route($registerRoute, $registerParameters) }}"><span class="platform-home-module-icon platform-home-module-icon--{{ $module['tone'] }}"><svg class="icon"><use href="#icon-{{ $module['icon'] }}"/></svg></span><span><strong>{{ $module['label'] }}</strong><small>{{ $module['description'] }}</small></span><svg class="icon icon-sm platform-home-module-arrow"><use href="#icon-arrow"/></svg></a>
            @endforeach
        </div></section>

        <section class="platform-home-section platform-home-section--capabilities" id="capabilities"><div class="platform-home-section-heading"><div><span class="platform-home-eyebrow">BUILT FOR YOUR SCHOOL</span><h2>Clear systems. Better decisions.</h2><p>Connect the operational details that keep schools moving while giving every role a focused experience.</p></div></div><div class="platform-home-capability-grid"><article><span class="platform-home-capability-icon platform-home-module-icon--purple"><svg class="icon"><use href="#icon-shield"/></svg></span><h3>Secure by role and school</h3><p>Permissions, tenant isolation and sensitive record controls keep every workspace focused.</p></article><article><span class="platform-home-capability-icon platform-home-module-icon--blue"><svg class="icon"><use href="#icon-chart"/></svg></span><h3>Live operational visibility</h3><p>Use attendance, academic, finance and activity records to understand what needs attention.</p></article><article><span class="platform-home-capability-icon platform-home-module-icon--green"><svg class="icon"><use href="#icon-users"/></svg></span><h3>One connected community</h3><p>Keep staff, learners, families and marketplace partners aligned from one platform.</p></article></div></section>

        <section class="platform-home-cta"><div><span class="platform-home-eyebrow">READY WHEN YOU ARE</span><h2>Open the right workspace in seconds.</h2><p>Use your invitation to create an account, or sign in with an existing school or vendor account.</p></div><div class="platform-home-cta__actions"><a class="ui-button ui-button--primary" href="{{ route('login') }}">Sign in</a><a class="ui-button ui-button--outline" href="{{ route('register') }}">Use an invitation</a></div></section>
    </main>
    <footer class="platform-home-footer"><span>© {{ now()->year }} Larevion ERP</span><span>Secure school operations, learning and community connections.</span><a href="{{ route('vendor.register') }}">Become a marketplace vendor</a></footer>
    <script>document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => { const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark'; document.documentElement.dataset.theme = next; localStorage.setItem('larevion-theme', next); });</script>
</body>
</html>

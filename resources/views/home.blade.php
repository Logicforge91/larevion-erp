<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#174B80">
    <meta name="description" content="{{ config('app.name', 'EduNexa') }} — one connected, role-based school platform for admissions, academics, fees and daily operations.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>{{ config('app.name', 'EduNexa') }} · School ERP</title>
    <style>
        *{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;color:#17243b;font:16px/1.55 system-ui,sans-serif}a{color:#174b80}h1,h2,h3,p{margin:0 0 .65em}h1{font-size:clamp(2.6rem,4vw,4rem);line-height:1.13;letter-spacing:-.04em}h2{line-height:1.2}small{display:block}section,header,footer{padding:clamp(24px,4vw,64px) max(5%,calc((100% - 1320px)/2))}header,nav,.actions{display:flex;align-items:center;flex-wrap:wrap;gap:1rem}header{justify-content:space-between;padding-top:16px;padding-bottom:16px}header strong{color:#174b80;font-size:1.6rem}nav a,footer a{text-decoration:none}a:hover{text-decoration:underline}.button,button{display:inline-flex;align-items:center;justify-content:center;min-height:44px;background:#174b80;color:white;border:0;padding:.72rem 1.3rem;border-radius:7px;font:inherit;text-decoration:none;cursor:pointer}.secondary{background:#e6edf5;color:#174b80}.pale,article,.lookup{background:#f1f5f9}.split,.grid,.stats,.foot{display:grid;gap:1.4rem}.split{grid-template-columns:1fr 1.1fr;align-items:center}.grid,.stats{grid-template-columns:repeat(3,minmax(0,1fr))}.preview,article,.lookup{padding:clamp(16px,2vw,32px);border-radius:12px}.preview,.roles article{background:white}.preview .grid,.preview .split{gap:.7rem;margin:.8rem 0}.preview article{padding:12px}.preview b{display:block}.bar{display:flex;align-items:center;gap:8px;font-size:.75rem}.bar i{display:block;height:9px;border-radius:4px;background:#0e827b}.stats{background:#174b80;color:white;padding-top:20px;padding-bottom:20px}.eyebrow{color:#0a675f;font-weight:700}.role{display:inline-flex;align-items:center;min-height:44px;font-size:.88rem;font-weight:600;margin:0 .4rem .55rem 0;padding:.5rem .85rem;border:1px solid #b9cbdd;border-radius:999px;background:#fff;color:#174b80;text-decoration:none}.role:hover{background:#e3edf7;text-decoration:none}.lookup input{flex:1;min-width:8rem;min-height:44px;padding:.8rem;border:1px solid #bdcad7;border-radius:6px}.skip{position:fixed;z-index:10;top:12px;left:12px;padding:10px 14px;border-radius:8px;background:#17243b;color:#fff;transform:translateY(-220%);transition:transform 180ms ease}.skip:focus-visible{transform:none;color:#fff;text-decoration:none}.foot{background:#17243b;color:white;grid-template-columns:2fr repeat(3,1fr)}footer a{display:block;color:#e6edf5;padding:.35rem 0}nav a{display:inline-flex;align-items:center;min-height:40px;padding:.4rem .3rem}.development-banner{background:linear-gradient(110deg,#0d2338,#174b80 65%,#0e827b);color:#fff;padding:14px max(5%,calc((100% - 1320px)/2));box-shadow:0 10px 26px rgba(23,75,128,.16)}.development-banner__inner{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:18px;max-width:1320px;margin:0 auto}.development-banner__badge{display:inline-flex;align-items:center;gap:8px;padding:8px 11px;border:1px solid rgba(255,255,255,.2);border-radius:999px;background:rgba(255,255,255,.1);font-size:.68rem;font-weight:800;letter-spacing:.09em;white-space:nowrap}.development-banner__dot{width:8px;height:8px;border-radius:50%;background:#f7c75d;box-shadow:0 0 0 5px rgba(247,199,93,.16);animation:banner-pulse 1.8s ease-in-out infinite}.development-banner p{margin:0;min-width:0}.development-banner strong{display:block;font-size:.98rem;color:#fff}.development-banner__message{display:block;color:#dcebf6;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;transition:opacity 180ms ease,transform 180ms ease}.development-banner__message.is-changing{opacity:0;transform:translateY(4px)}.development-banner__action{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border:1px solid rgba(255,255,255,.35);border-radius:8px;color:#fff;font-size:.86rem;font-weight:700;white-space:nowrap;text-decoration:none}.development-banner__action:hover{background:rgba(255,255,255,.12);text-decoration:none}.hero-section{background:radial-gradient(circle at 82% 16%,rgba(14,130,123,.15),transparent 28%),linear-gradient(135deg,#eef5fb,#f1f5f9)}.hero-kicker{display:inline-flex;align-items:center;gap:8px;margin-bottom:16px;color:#174b80;font-size:.76rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase}.hero-kicker i{width:9px;height:9px;border-radius:50%;background:#0e827b;box-shadow:0 0 0 5px #d5efec}a:focus-visible,button:focus-visible,input:focus-visible{outline:3px solid #0e827b;outline-offset:3px}@keyframes banner-pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.55;transform:scale(.75)}}
        @media(max-width:760px){.split,.grid,.foot{grid-template-columns:1fr}.stats{grid-template-columns:1fr}.preview .grid{grid-template-columns:repeat(3,1fr)}header nav{order:3;width:100%}.development-banner__inner{grid-template-columns:1fr;gap:10px}.development-banner__action{justify-self:start}.development-banner__message{white-space:normal}.hero-kicker{margin-bottom:10px}}
        @media(max-width:480px){.preview .grid{grid-template-columns:1fr}.preview .split{grid-template-columns:1fr}}
        @media(prefers-color-scheme:dark){body{background:#0a1622;color:#e8eef6}a{color:#7db1e2}.pale,article,.lookup{background:#122334}.preview,.roles article{background:#182c42}.secondary{background:#182c42;color:#bcd3ee}.stats{background:#0f3a66}.role{background:#182c42;color:#bcd3ee;border-color:#2e4a68}.lookup input{background:#0a1622;color:#e8eef6;border-color:#2e4a68}}
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.development-banner__dot{animation:none}.development-banner__message{transition:none}}
    </style>
    <style>
        .flash-notification{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:12px;max-width:620px;margin-top:26px;padding:14px 16px;border:1px solid rgba(23,75,128,.18);border-radius:16px;background:rgba(255,255,255,.78);box-shadow:0 16px 35px rgba(23,75,128,.12);backdrop-filter:blur(12px)}.flash-notification--notice{border-color:#f0cf86;box-shadow:0 16px 35px rgba(140,90,0,.12)}.flash-notification__signal{display:inline-flex;align-items:center;gap:8px;padding:7px 9px;border-radius:999px;background:#fff4d9;color:#8c5a00;font-size:.66rem;font-weight:800;letter-spacing:.08em;white-space:nowrap}.flash-notification__dot{width:7px;height:7px;border-radius:50%;background:#d99722;box-shadow:0 0 0 5px rgba(217,151,34,.15);animation:flash-pulse 1.8s ease-in-out infinite}.flash-notification__copy{min-width:0}.flash-notification__title{display:block;color:#174b80;font-size:.74rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase}.flash-notification__message{display:block;color:#526781;font-size:.86rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;transition:opacity 180ms ease,transform 180ms ease}.flash-notification__message.is-changing{opacity:0;transform:translateY(4px)}.flash-notification__meta{display:block;margin-top:3px;color:#7f8fa5;font-size:.72rem}.flash-notification__toggle{display:inline-flex;align-items:center;gap:5px;min-height:32px;padding:6px 9px;border:1px solid #c5d5e5;border-radius:8px;background:transparent;color:#174b80;font-size:.72rem;font-weight:700;cursor:pointer}.flash-notification__toggle:hover{background:#eef5fb}.flash-notification__toggle span:first-child{font-size:.8rem;line-height:1}.flash-notification__toggle[aria-pressed=true] span:first-child{font-size:.65rem}@keyframes flash-pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.5;transform:scale(.78)}}
        @media(max-width:760px){.flash-notification{grid-template-columns:auto minmax(0,1fr);gap:10px;margin-top:20px}.flash-notification__toggle{grid-column:2;justify-self:start}.flash-notification__message{white-space:normal}}
        @media(prefers-color-scheme:dark){.flash-notification{border-color:#2e4a68;background:rgba(18,35,52,.88)}.flash-notification--notice{border-color:#8b6b2b;box-shadow:0 16px 35px rgba(0,0,0,.2)}.flash-notification__signal{background:#493b1d;color:#f2ce7b}.flash-notification__title{color:#bcd3ee}.flash-notification__message{color:#b0c2d8}.flash-notification__meta{color:#8fa2bb}.flash-notification__toggle{border-color:#2e4a68;color:#bcd3ee}.flash-notification__toggle:hover{background:#182c42}}
        @media(prefers-reduced-motion:reduce){.flash-notification__dot{animation:none}.flash-notification__message{transition:none}}
    </style>
    <style>
        .flash-notification--advanced{grid-template-columns:minmax(0,1fr) auto;gap:14px;padding:17px 18px;overflow:hidden;position:relative}.flash-notification--advanced::before{content:"";position:absolute;inset:0 auto 0 0;width:4px;background:linear-gradient(#f3c85b,#d99722)}.flash-notification__heading{grid-column:1/-1;display:flex;align-items:center;justify-content:space-between;gap:12px}.flash-notification__heading .flash-notification__signal{padding:6px 9px}.flash-notification__status{display:inline-flex;align-items:center;gap:6px;color:#68809b;font-size:.66rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}.flash-notification__status i{width:6px;height:6px;border-radius:50%;background:#2baf78;box-shadow:0 0 0 4px rgba(43,175,120,.12)}.flash-notification__body{grid-column:1/-1;display:grid;grid-template-columns:auto minmax(0,1fr);align-items:center;gap:12px}.flash-notification__icon{display:grid;place-items:center;width:38px;height:38px;border:1px solid #f0cf86;border-radius:12px;background:#fff4d9;color:#8c5a00;font-size:1.15rem;font-weight:900}.flash-notification__body .flash-notification__title{font-size:.8rem}.flash-notification__body .flash-notification__message{font-size:.9rem}.flash-notification__footer{grid-column:1;display:grid;grid-template-columns:auto auto;align-items:center;gap:6px 10px}.flash-notification__progress-label,.flash-notification__progress-count{color:#7f8fa5;font-size:.65rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}.flash-notification__progress-count{justify-self:end;color:#174b80}.flash-notification__progress{grid-column:1/-1;height:4px;border-radius:999px;background:#e7edf3;overflow:hidden}.flash-notification__progress i{display:block;width:20%;height:100%;border-radius:inherit;background:linear-gradient(90deg,#d99722,#f3c85b);transition:width 220ms ease}.flash-notification--advanced .flash-notification__toggle{grid-column:2;align-self:end}.flash-notification--advanced .flash-notification__meta{font-size:.7rem}@media(max-width:760px){.flash-notification--advanced{grid-template-columns:1fr}.flash-notification--advanced .flash-notification__toggle{grid-column:1;justify-self:start}.flash-notification__heading{align-items:flex-start;flex-direction:column;gap:8px}.flash-notification__status{align-self:flex-start}}
        @media(prefers-color-scheme:dark){.flash-notification__status{color:#8fa2bb}.flash-notification__icon{border-color:#8b6b2b;background:#493b1d;color:#f2ce7b}.flash-notification__progress{background:#2b3d55}.flash-notification__progress-count{color:#bcd3ee}}
        @media(prefers-reduced-motion:reduce){.flash-notification__progress i{transition:none}}
    </style>
    <style>
        .flash-notification__updated{grid-column:1/-1;color:#8b9aae;font-size:.64rem}.flash-notification__actions{grid-column:2;display:flex;align-items:center;gap:6px}.flash-notification__control{display:inline-flex;align-items:center;justify-content:center;min-width:32px;min-height:32px;padding:6px 8px;border:1px solid #c5d5e5;border-radius:8px;background:transparent;color:#174b80;font-size:.8rem;font-weight:800;cursor:pointer}.flash-notification__control:hover{background:#eef5fb}.flash-notification__control--pause{gap:5px;min-width:74px;font-size:.7rem}.flash-notification__control:focus-visible{outline:3px solid #0e827b;outline-offset:2px}@media(max-width:760px){.flash-notification__actions{grid-column:1;justify-self:start}}@media(prefers-color-scheme:dark){.flash-notification__updated{color:#8fa2bb}.flash-notification__control{border-color:#2e4a68;color:#bcd3ee}.flash-notification__control:hover{background:#182c42}}
    </style>
    <style>
        .laravel-services-flash{max-width:none;margin-top:0}
        .laravel-services-flash .flash-notification__message{white-space:normal;font-size:.95rem}
        .laravel-services-flash .flash-notification__icon{font-size:1rem}
        .laravel-services-flash a:focus-visible{outline:3px solid #0e827b;outline-offset:2px}
        @media(prefers-reduced-motion:reduce){.laravel-services-flash .flash-notification__message{transition:none}}
    </style>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header><strong>{{ config('app.name', 'EduNexa') }}</strong><nav aria-label="Main navigation"><a href="#features">Features</a><a href="#portals">Workspaces</a><a href="#schools">For schools</a><a href="{{ route('website.help-center') }}">Support</a></nav><div class="actions"><a class="button secondary" href="{{ route('login') }}">Sign in</a><a class="button" href="{{ route('website.demo') }}">Book a demo</a></div></header>
<div class="development-banner" role="status" aria-live="polite" aria-atomic="true"><div class="development-banner__inner"><span class="development-banner__badge"><i class="development-banner__dot" aria-hidden="true"></i>BUILDING IN PUBLIC</span><p><strong>EduNexa is under development · Please do not log in until further notice.</strong><span class="development-banner__message" data-development-message>We’re shaping a calmer way to run every school day.</span></p><a class="development-banner__action" href="{{ route('website.demo') }}">Join the journey <span aria-hidden="true">↗</span></a></div></div>
<main id="main" tabindex="-1">
    <section class="split pale hero-section">
        <div><span class="hero-kicker"><i aria-hidden="true"></i>{{ $content['eyebrow'] }}</span><h1>@foreach ($content['title_lines'] as $line){{ $line }}@if (! $loop->last)<br>@endif @endforeach</h1><p>{{ $content['summary'] }}</p><p class="actions"><a class="button" href="{{ route('website.demo') }}">Request a demo</a><a class="button secondary" href="#schools">Find your school</a></p><small>For school leaders, staff, students and families.</small><div class="flash-notification flash-notification--notice flash-notification--advanced" role="status" aria-live="polite" aria-atomic="true"><div class="flash-notification__heading"><span class="flash-notification__signal"><i class="flash-notification__dot" aria-hidden="true"></i>SERVICE NOTICE</span><span class="flash-notification__status"><i aria-hidden="true"></i>Live build</span></div><div class="flash-notification__body"><span class="flash-notification__icon" aria-hidden="true">!</span><span class="flash-notification__copy"><strong class="flash-notification__title" data-flash-title>LOGIN ACCESS PAUSED</strong><span class="flash-notification__message" data-flash-message>Please do not log in until further notice.</span><small class="flash-notification__meta" data-flash-meta>We’re preparing a safer, smoother launch. Thank you for your patience.</small></span></div><div class="flash-notification__footer"><span class="flash-notification__progress-label">Update stream</span><span class="flash-notification__progress-count" data-flash-progress-count>01 / 05</span><span class="flash-notification__progress"><i data-flash-progress-bar></i></span><span class="flash-notification__updated">Updated <time data-flash-time>just now</time></span></div><div class="flash-notification__actions"><button class="flash-notification__control" type="button" data-flash-prev aria-label="Show previous update">←</button><button class="flash-notification__control flash-notification__control--pause" type="button" data-flash-toggle aria-label="Pause live updates" aria-pressed="false"><span aria-hidden="true">Ⅱ</span><span data-flash-toggle-label>Pause</span></button><button class="flash-notification__control" type="button" data-flash-next aria-label="Show next update">→</button></div></div></div>
        <aside class="preview"><strong>{{ config('app.name', 'EduNexa') }} / School overview</strong><small>Live platform overview</small><div class="grid">@foreach ($previewStats as $stat)<article><small>{{ $stat['label'] }}</small><b>{{ $stat['value'] }}</b></article>@endforeach</div><div class="split"><article><b>Recent attendance</b>@forelse ($previewBars as $bar)<div class="bar" role="img" aria-label="{{ $bar['label'] }} attendance {{ $bar['width'] }} percent">{{ $bar['label'] }} <i aria-hidden="true" style="width:{{ $bar['width'] }}%"></i></div>@empty<small>No attendance recorded yet</small>@endforelse</article><article><b>Upcoming tasks</b><small>{!! e(implode('<br>', $previewTasks)) !!}</small></article></div><small>Aggregated live totals · Your authorized school data stays scoped to your workspace.</small></aside>
    </section>
    <section class="stats" aria-label="Platform overview">@foreach ($content['stats'] as $stat)<div><strong>{{ $stat[0] }}</strong><small>{{ $stat[1] }}</small></div>@endforeach</section>
    <section id="features"><h2>{{ $content['features_title'] }}</h2><p>{{ $content['features_summary'] }}</p><div class="grid">
        @foreach ($content['features'] as $feature)
            <article><small class="eyebrow">{{ sprintf('%02d',$loop->iteration) }}</small><h3>{{ $feature[0] }}</h3><p>{{ $feature[1] }}</p></article>
        @endforeach
    </div></section>
    <section id="portals" class="roles pale"><h2>A workspace for every role</h2><p>Sign in to see the features assigned by your school or platform administrator.</p><div class="grid">
        @foreach (['Leadership'=>['super_admin','school_owner','school_admin','principal'],'Learning'=>['teacher','student','parent'],'Operations'=>['accountant','hr','librarian','transport_manager']] as $group=>$roles)
            <article><h3>{{ $group }}</h3>@foreach ($roles as $role)
                @php($portal = collect(array_merge($managementPortals,$learnerPortals))->firstWhere('role',$role))
                <a class="role edunexa-home-{{ in_array($role,['student','parent']) ? 'role' : 'team' }}-card--{{ $portal['tone'] }}" href="{{ $portal['login_url'] }}">{{ $portal['label'] }}</a>
            @endforeach</article>
        @endforeach
    </div></section>
    <section class="split" id="schools"><div class="lookup"><h2>Already part of a school?</h2><p><label for="school-code">Enter the school code shared by your administrator.</label></p><form class="actions" action="{{ route('login') }}"><input id="school-code" name="school_slug" placeholder="Enter school code" required maxlength="150"><button>Continue</button></form></div><div><h2>Bring {{ config('app.name', 'EduNexa') }} to your school</h2><p>Explore modules, discuss onboarding and request a product demonstration.</p><a class="button" href="{{ route('website.demo') }}">Book a demo</a></div></section>
    <section aria-label="Laravel development services">
        <div class="flash-notification flash-notification--notice flash-notification--advanced laravel-services-flash" role="status" aria-live="polite" aria-atomic="true">
            <div class="flash-notification__heading"><span class="flash-notification__signal"><i class="flash-notification__dot" aria-hidden="true"></i>Laravel services</span><span class="flash-notification__status"><i aria-hidden="true"></i>Available for projects</span></div>
            <div class="flash-notification__body">
                <span class="flash-notification__icon" aria-hidden="true">@</span>
                <span class="flash-notification__copy">
                    <strong class="flash-notification__title" data-laravel-title>Need a Laravel website?</strong>
                    <span class="flash-notification__message" data-laravel-message>Professional website development services using the Laravel framework.</span>
                    <small class="flash-notification__meta" data-laravel-meta>Thank you for your time and consideration — I would be pleased to assist you.</small>
                </span>
            </div>
            <div class="flash-notification__footer">
                <span class="flash-notification__progress-label">Service updates</span>
                <span class="flash-notification__progress-count" data-laravel-progress-count>01 / 03</span>
                <span class="flash-notification__progress"><i data-laravel-progress-bar style="width:33.33%"></i></span>
                <span class="flash-notification__updated">Email · logicforge073@gmail.com</span>
            </div>
            <div class="flash-notification__actions">
                <a class="flash-notification__control flash-notification__control--pause" href="mailto:logicforge073@gmail.com?subject=Laravel%20website%20development%20enquiry">Email me <span aria-hidden="true">↗</span></a>
                <button class="flash-notification__control" type="button" data-laravel-prev aria-label="Show previous service update">←</button>
                <button class="flash-notification__control flash-notification__control--pause" type="button" data-laravel-toggle aria-label="Pause service updates" aria-pressed="false"><span aria-hidden="true">❚❚</span><span data-laravel-toggle-label>Pause</span></button>
                <button class="flash-notification__control" type="button" data-laravel-next aria-label="Show next service update">→</button>
            </div>
        </div>
    </section>
</main>
<footer class="foot"><div><strong>{{ config('app.name', 'EduNexa') }}</strong><small>One school operating system.<br>School management, connected.</small></div><div><strong>Product</strong><a href="#features">Features</a><a href="{{ route('website.demo') }}">School onboarding</a><a href="{{ route('website.help-center') }}">Help center</a></div><div><strong>Company</strong><a href="{{ route('website.about') }}">About</a><a href="{{ route('website.contact') }}">Contact</a><a href="{{ route('website.privacy') }}">Privacy policy</a></div><div><strong>Access</strong><a href="{{ route('login') }}">School sign in</a><a href="{{ $vendorPortal['login_url'] }}">Vendor sign in</a><a href="{{ $vendorPortal['register_url'] }}">Vendor registration</a><a href="{{ route('website.terms') }}">Terms of service</a><small>© {{ config('app.name', 'EduNexa') }} {{ $currentYear }}</small></div></footer>
<script>
    (() => {
        const message = document.querySelector('[data-development-message]');
        const messages = [
            'We’re shaping a calmer way to run every school day.',
            'Admissions, academics and finance are coming together in one workspace.',
            'Early schools can help us turn good ideas into useful tools.',
        ];

        if (!message || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        let index = 0;

        window.setInterval(() => {
            message.classList.add('is-changing');

            window.setTimeout(() => {
                index = (index + 1) % messages.length;
                message.textContent = messages[index];
                message.classList.remove('is-changing');
            }, 180);
        }, 4600);
    })();

    (() => {
        const title = document.querySelector('[data-flash-title]');
        const message = document.querySelector('[data-flash-message]');
        const toggle = document.querySelector('[data-flash-toggle]');
        const toggleLabel = document.querySelector('[data-flash-toggle-label]');
        const previous = document.querySelector('[data-flash-prev]');
        const next = document.querySelector('[data-flash-next]');
        const meta = document.querySelector('[data-flash-meta]');
        const updated = document.querySelector('[data-flash-time]');
        const progressCount = document.querySelector('[data-flash-progress-count]');
        const progressBar = document.querySelector('[data-flash-progress-bar]');
        const flashMessages = [
            ['LOGIN ACCESS PAUSED', 'Please do not log in until further notice.', 'We’re preparing a safer, smoother launch. Thank you for your patience.'],
            ['EARLY ACCESS', 'School leaders are helping shape a calmer school day.', 'Your feedback helps us build the right first release.'],
            ['ONE CLEAR VIEW', 'Admissions, academics and fees are finding their place together.', 'Less switching. More time for the people who matter.'],
            ['MADE FOR PEOPLE', 'Every role gets the right tools without the busywork.', 'Thoughtful workflows are taking shape behind the scenes.'],
            ['NEXT UP', 'A more connected school day starts with one conversation.', 'We’ll share the next milestone when it is ready.'],
        ];

        if (!title || !message || !toggle || !previous || !next || !meta || !updated || !progressCount || !progressBar) {
            return;
        }

        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let index = 0;
        let isPaused = reducedMotion;
        let timer;

        const updateProgress = () => {
            const current = String(index + 1).padStart(2, '0');
            const total = String(flashMessages.length).padStart(2, '0');

            progressCount.textContent = `${current} / ${total}`;
            progressBar.style.width = `${((index + 1) / flashMessages.length) * 100}%`;
        };

        const updateTime = () => {
            updated.textContent = new Intl.DateTimeFormat([], { hour: 'numeric', minute: '2-digit' }).format(new Date());
        };

        const updateToggle = () => {
            const label = isPaused ? 'Resume' : 'Pause';
            toggle.setAttribute('aria-label', `${label} live updates`);
            toggle.setAttribute('aria-pressed', String(isPaused));
            toggleLabel.textContent = label;
        };

        const showNextMessage = () => {
            if (isPaused) {
                return;
            }

            message.classList.add('is-changing');

            window.setTimeout(() => {
                index = (index + 1) % flashMessages.length;
                title.textContent = flashMessages[index][0];
                message.textContent = flashMessages[index][1];
                meta.textContent = flashMessages[index][2];
                message.classList.remove('is-changing');
                updateProgress();
                updateTime();
            }, 180);
        };

        const startTimer = () => {
            window.clearInterval(timer);
            timer = window.setInterval(showNextMessage, 5200);
        };

        if (reducedMotion) {
            toggle.hidden = true;
        } else {
            startTimer();
        }

        updateProgress();
        updateTime();
        toggle.addEventListener('click', () => {
            isPaused = !isPaused;
            updateToggle();

            if (isPaused) {
                window.clearInterval(timer);
            } else {
                startTimer();
            }
        });

        previous.addEventListener('click', () => {
            isPaused = true;
            updateToggle();
            index = (index - 1 + flashMessages.length) % flashMessages.length;
            title.textContent = flashMessages[index][0];
            message.textContent = flashMessages[index][1];
            meta.textContent = flashMessages[index][2];
            updateProgress();
            updateTime();
        });

        next.addEventListener('click', () => {
            isPaused = true;
            updateToggle();
            index = (index + 1) % flashMessages.length;
            title.textContent = flashMessages[index][0];
            message.textContent = flashMessages[index][1];
            meta.textContent = flashMessages[index][2];
            updateProgress();
            updateTime();
        });

        updateToggle();
    })();

    (() => {
        const title = document.querySelector('[data-laravel-title]');
        const message = document.querySelector('[data-laravel-message]');
        const meta = document.querySelector('[data-laravel-meta]');
        const toggle = document.querySelector('[data-laravel-toggle]');
        const toggleLabel = document.querySelector('[data-laravel-toggle-label]');
        const previous = document.querySelector('[data-laravel-prev]');
        const next = document.querySelector('[data-laravel-next]');
        const progressCount = document.querySelector('[data-laravel-progress-count]');
        const progressBar = document.querySelector('[data-laravel-progress-bar]');
        const slides = [
            ['Need a Laravel website?', 'Professional website development services using the Laravel framework.', 'Thank you for your time and consideration — I would be pleased to assist you.'],
            ['Let’s discuss your requirements', 'Please feel free to contact me to discuss your requirements.', 'Share your idea, timeline or questions to get started.'],
            ['Get in touch today', 'logicforge073@gmail.com', 'Tap “Email me” to start a conversation about your project.'],
        ];

        if (!title || !message || !meta || !toggle || !toggleLabel || !previous || !next || !progressCount || !progressBar) {
            return;
        }

        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let index = 0;
        let isPaused = reducedMotion;
        let timer;

        const updateProgress = () => {
            progressCount.textContent = `${String(index + 1).padStart(2, '0')} / ${String(slides.length).padStart(2, '0')}`;
            progressBar.style.width = `${((index + 1) / slides.length) * 100}%`;
        };

        const updateToggle = () => {
            const label = isPaused ? 'Resume' : 'Pause';
            toggle.setAttribute('aria-label', `${label} service updates`);
            toggle.setAttribute('aria-pressed', String(isPaused));
            toggleLabel.textContent = label;
        };

        const showSlide = (nextIndex) => {
            index = (nextIndex + slides.length) % slides.length;
            message.classList.add('is-changing');
            window.setTimeout(() => {
                [title.textContent, message.textContent, meta.textContent] = slides[index];
                message.classList.remove('is-changing');
                updateProgress();
            }, 180);
        };

        const stopTimer = () => {
            window.clearInterval(timer);
        };

        const startTimer = () => {
            stopTimer();
            timer = window.setInterval(() => showSlide(index + 1), 5200);
        };

        const pause = () => {
            isPaused = true;
            stopTimer();
            updateToggle();
        };

        if (reducedMotion) {
            toggle.hidden = true;
        } else {
            startTimer();
        }

        toggle.addEventListener('click', () => {
            isPaused = !isPaused;
            if (isPaused) {
                stopTimer();
            } else {
                startTimer();
            }
            updateToggle();
        });
        previous.addEventListener('click', () => {
            pause();
            showSlide(index - 1);
        });
        next.addEventListener('click', () => {
            pause();
            showSlide(index + 1);
        });

        updateProgress();
        updateToggle();
    })();
</script>
</body>
</html>

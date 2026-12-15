<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EduNexa · School ERP</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        *{box-sizing:border-box}body{margin:0;color:#17243b;font:16px/1.55 system-ui,sans-serif}a{color:#174b80}h1,h2,h3,p{margin:0 0 .65em}h1{font-size:clamp(2.6rem,4vw,4rem);line-height:1.13;letter-spacing:-.04em}h2{line-height:1.2}small{display:block}section,header,footer{padding:clamp(24px,4vw,64px) max(5%,calc((100% - 1320px)/2))}header,nav,.actions{display:flex;align-items:center;flex-wrap:wrap;gap:1rem}header{justify-content:space-between;padding-top:16px;padding-bottom:16px}header strong{color:#174b80;font-size:1.6rem}nav a,footer a{text-decoration:none}a:hover{text-decoration:underline}.button,button{display:inline-block;background:#174b80;color:white;border:0;padding:.72rem 1.3rem;border-radius:7px;font:inherit;text-decoration:none;cursor:pointer}.secondary{background:#e6edf5;color:#174b80}.pale,article,.lookup{background:#f1f5f9}.split,.grid,.stats,.foot{display:grid;gap:1.4rem}.split{grid-template-columns:1fr 1.1fr;align-items:center}.grid,.stats{grid-template-columns:repeat(3,minmax(0,1fr))}.preview,article,.lookup{padding:clamp(16px,2vw,32px);border-radius:12px}.preview,.roles article{background:white}.preview .grid,.preview .split{gap:.7rem;margin:.8rem 0}.preview article{padding:12px}.preview b{display:block}.bar{display:flex;align-items:center;gap:8px;font-size:.75rem}.bar i{display:block;height:9px;border-radius:4px;background:#0e827b}.stats{background:#174b80;color:white;padding-top:20px;padding-bottom:20px}.eyebrow{color:#0e827b;font-weight:700}.role{display:inline-block;font-size:.88rem;margin-right:.4rem}.lookup input{flex:1;min-width:8rem;padding:.8rem;border:1px solid #bdcad7;border-radius:6px}.foot{background:#17243b;color:white;grid-template-columns:2fr repeat(3,1fr)}footer a{display:block;color:#e6edf5}.development-banner{background:linear-gradient(110deg,#0d2338,#174b80 65%,#0e827b);color:#fff;padding:14px max(5%,calc((100% - 1320px)/2));box-shadow:0 10px 26px rgba(23,75,128,.16)}.development-banner__inner{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:18px;max-width:1320px;margin:0 auto}.development-banner__badge{display:inline-flex;align-items:center;gap:8px;padding:8px 11px;border:1px solid rgba(255,255,255,.2);border-radius:999px;background:rgba(255,255,255,.1);font-size:.68rem;font-weight:800;letter-spacing:.09em;white-space:nowrap}.development-banner__dot{width:8px;height:8px;border-radius:50%;background:#f7c75d;box-shadow:0 0 0 5px rgba(247,199,93,.16);animation:banner-pulse 1.8s ease-in-out infinite}.development-banner p{margin:0;min-width:0}.development-banner strong{display:block;font-size:.98rem;color:#fff}.development-banner__message{display:block;color:#dcebf6;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;transition:opacity 180ms ease,transform 180ms ease}.development-banner__message.is-changing{opacity:0;transform:translateY(4px)}.development-banner__action{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border:1px solid rgba(255,255,255,.35);border-radius:8px;color:#fff;font-size:.86rem;font-weight:700;white-space:nowrap;text-decoration:none}.development-banner__action:hover{background:rgba(255,255,255,.12);text-decoration:none}.hero-section{background:radial-gradient(circle at 82% 16%,rgba(14,130,123,.15),transparent 28%),linear-gradient(135deg,#eef5fb,#f1f5f9)}.hero-kicker{display:inline-flex;align-items:center;gap:8px;margin-bottom:16px;color:#174b80;font-size:.76rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase}.hero-kicker i{width:9px;height:9px;border-radius:50%;background:#0e827b;box-shadow:0 0 0 5px #d5efec}a:focus-visible,button:focus-visible,input:focus-visible{outline:3px solid #0e827b;outline-offset:3px}@keyframes banner-pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.55;transform:scale(.75)}
        }@media(max-width:760px){.split,.grid,.foot{grid-template-columns:1fr}.stats{grid-template-columns:1fr}.preview .grid{grid-template-columns:repeat(3,1fr)}header nav{order:3;width:100%}.development-banner__inner{grid-template-columns:1fr;gap:10px}.development-banner__action{justify-self:start}.development-banner__message{white-space:normal}.hero-kicker{margin-bottom:10px}}@media(prefers-reduced-motion:reduce){.development-banner__dot{animation:none}.development-banner__message{transition:none}}
    </style>
</head>
<body>
<header><strong>EduNexa</strong><nav aria-label="Main navigation"><a href="#features">Features</a><a href="#portals">Workspaces</a><a href="#schools">For schools</a><a href="{{ route('website.help-center') }}">Support</a></nav><div class="actions"><a class="button secondary" href="{{ route('login') }}">Sign in</a><a class="button" href="{{ route('website.demo') }}">Book a demo</a></div></header>
<div class="development-banner" role="status" aria-live="polite" aria-atomic="true"><div class="development-banner__inner"><span class="development-banner__badge"><i class="development-banner__dot" aria-hidden="true"></i>BUILDING IN PUBLIC</span><p><strong>EduNexa is under development</strong><span class="development-banner__message" data-development-message>We’re shaping a calmer way to run every school day.</span></p><a class="development-banner__action" href="{{ route('website.demo') }}">Join the journey <span aria-hidden="true">↗</span></a></div></div>
<main>
    <section class="split pale hero-section">
        <div><span class="hero-kicker"><i aria-hidden="true"></i>ONE CONNECTED SCHOOL PLATFORM</span><h1>Every school.<br>Every role.<br>One EduNexa.</h1><p>Bring admissions, academics, fees and daily school operations together in a secure, role-based workspace.</p><p class="actions"><a class="button" href="{{ route('website.demo') }}">Request a demo</a><a class="button secondary" href="#schools">Find your school</a></p><small>For school leaders, staff, students and families.</small></div>
        <aside class="preview"><strong>EduNexa / School overview</strong><small>Sample workspace</small><div class="grid">@foreach (['Students'=>'1,248','Attendance'=>'94%','Fees collected'=>'₹8.4L'] as $label=>$value)<article><small>{{ $label }}</small><b>{{ $value }}</b></article>@endforeach</div><div class="split"><article><b>Weekly attendance</b>@foreach (['Mon'=>80,'Tue'=>73,'Wed'=>86,'Thu'=>77] as $day=>$width)<div class="bar">{{ $day }} <i style="width:{{ $width }}%"></i></div>@endforeach</article><article><b>Upcoming tasks</b><small>Admissions to review<br>Attendance register<br>Fee reconciliation</small></article></div><small>Illustrative records only · Your authorized school data stays scoped to your workspace.</small></aside>
    </section>
    <section class="stats" aria-label="Platform overview">@foreach (['Multi-school'=>'Tenant-scoped workspaces','11 role workspaces'=>'Permission-aware access','Connected operations'=>'One shared school workflow'] as $label=>$copy)<div><strong>{{ $label }}</strong><small>{{ $copy }}</small></div>@endforeach</section>
    <section id="features"><h2>Everything your school needs</h2><p>Choose modules that fit your school’s workflows and subscription.</p><div class="grid">
        @foreach (['Admissions & student records'=>'Applications, enrollments, classes and student profiles.', 'Academics & examinations'=>'Timetables, attendance, assignments, marks and results.', 'Fees & accounting'=>'Invoices, payments, receipts and financial reporting.', 'HR & payroll'=>'Staff records, leave, attendance and salary workflows.', 'Library & transport'=>'Catalog, circulation, routes, vehicles and rider allocation.', 'Communication & services'=>'Notices, meetings, events and school service requests.'] as $label=>$copy)
            <article><small class="eyebrow">{{ sprintf('%02d',$loop->iteration) }}</small><h3>{{ $label }}</h3><p>{{ $copy }}</p></article>
        @endforeach
    </div></section>
    <section id="portals" class="roles pale"><h2>A workspace for every role</h2><p>Sign in to see the features assigned by your school or platform administrator.</p><div class="grid">
        @foreach (['Leadership'=>['super_admin','school_owner','school_admin','principal'],'Learning'=>['teacher','student','parent'],'Operations'=>['accountant','hr','librarian','transport_manager']] as $group=>$roles)
            <article><h3>{{ $group }}</h3>@foreach ($roles as $role)
                @php($portal = collect(array_merge($managementPortals,$learnerPortals))->firstWhere('role',$role))
                <a class="role larevion-home-{{ in_array($role,['student','parent']) ? 'role' : 'team' }}-card--{{ $portal['tone'] }}" href="{{ $portal['login_url'] }}">{{ $portal['label'] }}</a>
            @endforeach</article>
        @endforeach
    </div></section>
    <section class="split" id="schools"><div class="lookup"><h2>Already part of a school?</h2><p><label for="school-code">Enter the school code shared by your administrator.</label></p><form class="actions" action="{{ route('login') }}"><input id="school-code" name="school_slug" placeholder="Enter school code" required maxlength="150"><button>Continue</button></form></div><div><h2>Bring EduNexa to your school</h2><p>Explore modules, discuss onboarding and request a product demonstration.</p><a class="button" href="{{ route('website.demo') }}">Book a demo</a></div></section>
</main>
<footer class="foot"><div><strong>EduNexa</strong><small>One school operating system.<br>School management, connected.</small></div><div><strong>Product</strong><a href="#features">Features</a><a href="{{ route('website.demo') }}">School onboarding</a><a href="{{ route('website.help-center') }}">Help center</a></div><div><strong>Company</strong><a href="{{ route('website.about') }}">About</a><a href="{{ route('website.contact') }}">Contact</a><a href="{{ route('website.privacy') }}">Privacy policy</a></div><div><strong>Access</strong><a href="{{ route('login') }}">School sign in</a><a href="{{ $vendorPortal['login_url'] }}">Vendor sign in</a><a href="{{ $vendorPortal['register_url'] }}">Vendor registration</a><a href="{{ route('website.terms') }}">Terms of service</a><small>© EduNexa {{ $currentYear }}</small></div></footer>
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
</script>
</body>
</html>

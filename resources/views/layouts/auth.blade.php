<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#174B80">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script>document.documentElement.classList.add('js');</script>
    <title>@yield('title', 'Sign in') · {{ config('app.name', 'EduNexa') }}</title>
    @include('partials.workspace-theme')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@1,9..144,560;1,9..144,650&display=swap" rel="stylesheet">
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/edunexa.js', 'resources/css/home.css', 'resources/css/auth.css'])
    @endif
</head>
<body class="en-page">
    @include('school-admin.partials.icons')
    <a class="skip-link" href="#content">Skip to content</a>
    <div class="en-shell">
        <aside class="en-brand" aria-label="About {{ config('app.name', 'EduNexa') }}">
            <a class="en-brand__logo" href="{{ route('home', [], false) }}">
                <span class="en-brand__mark" aria-hidden="true">E</span>
                <span><strong>Edu<em>Nexa</em></strong><span>School ERP</span></span>
            </a>

            <div class="en-brand__hero">
                <span class="edunexa-home-kicker"><i aria-hidden="true"></i>Secure sign-in</span>
                <h1>One sign-in.<br>Every role in your <em>school.</em></h1>
                <p>Platform, ownership, administration, academics, finance and family — eleven permission-aware workspaces behind a single secure login.</p>
                <ul class="en-brand__features">
                    <li><span class="en-check"><svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg></span>Auto-detects your authorised workspace</li>
                    <li><span class="en-check"><svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg></span>School-scoped access, verified server-side</li>
                    <li><span class="en-check"><svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg></span>Optional email verification (MFA) built in</li>
                </ul>
                <div class="en-preview" aria-hidden="true">
                    <div class="en-preview__top"><span><i></i>School overview</span><span>Live totals</span></div>
                    <div class="en-preview__bars"><i style="height:38%"></i><i style="height:58%"></i><i style="height:46%"></i><i style="height:74%"></i><i style="height:64%"></i><i style="height:88%"></i></div>
                    <p>Your school day, at a glance — the same live preview shown on the home page.</p>
                </div>
            </div>

            @include('partials.home-spectrum')

            <div class="en-brand__workspaces">
                <small>11 role workspaces</small>
                <div class="en-brand__chips">
                    @foreach (config('edunexa.workspaces') as $ws)
                        <span>{{ $ws['label'] }}</span>
                    @endforeach
                </div>
            </div>
        </aside>

        <main class="en-form-side" id="content" tabindex="-1">
            <div class="en-card">
                <a class="en-home-link" href="{{ route('home', [], false) }}"><svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg> Back to home</a>
                @yield('content')
                <div class="en-trust" aria-label="Security assurances">
                    <span><svg class="icon" aria-hidden="true"><use href="#icon-shield"/></svg>Role-based access</span>
                    <span><svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg>School-scoped data</span>
                    <span><svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg>Secure session</span>
                </div>
            </div>
        </main>
    </div>
    @include('partials.workspace-toast-flash')
    @stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $summary }}">
    <title>{{ $label }} · {{ config('app.name', 'EduNexa') }}</title>
    @if ($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="edunexa-site">
    <a class="visually-hidden-focusable" href="#content">Skip to content</a>
    @include('partials.edunexa-header')
    <main id="content">
        <section class="edunexa-intro" aria-labelledby="page-title">
            <div>
                <small>School management / Cloud ERP</small>
                <h1 id="page-title">{{ $title }}</h1>
                <p>{{ $summary }}</p>
                <div class="edunexa-intro-actions">
                    <a href="{{ $primaryUrl ?? route('home').'#portals' }}">{{ $primaryLabel ?? 'Get started' }}</a>
                    <a href="{{ request()->routeIs('website.features') ? '#explore' : route('website.features') }}">Explore features</a>
                </div>
            </div>
            <aside>
                <h2>School overview</h2>
                <p>Choose your workspace to view your school activity.</p>
                <div class="edunexa-workspaces">
                    <a href="{{ route('login', ['module' => 'student'], false) }}">Student portal</a>
                    <a href="{{ route('login', ['module' => 'parent'], false) }}">Parent portal</a>
                </div>
            </aside>
        </section>
        <section class="edunexa-explore" id="explore">
            @section('explore')
            <h2>Explore {{ strtolower($label) }}</h2>
            <div class="row g-3">
                @foreach ($cards as [$heading, $description, $destination])
                    <div class="col-md-4">
                        <article class="card h-100 p-4">
                            <small class="edunexa-card-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</small>
                            <h3 class="h5">
                                @if ($destination)
                                    <a href="{{ str_contains($destination, '?') ? url($destination) : route($destination) }}">{{ $heading }}</a>
                                @else
                                    {{ $heading }}
                                @endif
                            </h3>
                            <p>{{ $description }}</p>
                        </article>
                    </div>
                @endforeach
            </div>
            @show
        </section>
        @yield('workspaces')
    </main>
    <footer class="edunexa-footer">
        <div>
            <strong>{{ config('app.name', 'EduNexa') }}</strong>
            <small>© {{ now()->year }} {{ config('app.name', 'EduNexa') }}</small>
        </div>
        <nav aria-label="Footer navigation">
            @foreach (['website.features' => 'Product', 'website.help-center' => 'Resources', 'website.privacy' => 'Privacy', 'website.terms' => 'Terms', 'website.contact' => 'Support'] as $destination => $linkLabel)
                <a href="{{ route($destination) }}" @if(request()->routeIs($destination)) aria-current="page" @endif>{{ $linkLabel }}</a>
            @endforeach
        </nav>
    </footer>
    @include('partials.workspace-toast-flash')
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Current operational status of {{ config('app.name', 'EduNexa') }} services.">
    <title>System status · {{ config('app.name', 'EduNexa') }}</title>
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
                <h1 id="page-title">System status</h1>
                <p>Last checked {{ $checkedAt->format('d M Y H:i') }}.</p>
            </div>
        </section>
        <section class="edunexa-explore" id="explore">
            <h2>Services</h2>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="card-title">Web application</h3>
                            <p class="card-text">Operational</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="card-title">Database</h3>
                            <p class="card-text">{{ $databaseOperational ? 'Operational' : 'Unavailable — please try again shortly.' }}</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="card-title">School workspaces</h3>
                            <p class="card-text">{{ $workspacesOperational ? 'Operational' : 'Unavailable — please try again shortly.' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
    <footer class="edunexa-footer">
        <div>
            <strong>{{ config('app.name', 'EduNexa') }}</strong>
            <small>© {{ now()->year }} {{ config('app.name', 'EduNexa') }}</small>
        </div>
        <nav aria-label="Footer navigation">
            @foreach (['website.features' => 'Product', 'website.help-center' => 'Resources', 'website.privacy' => 'Privacy', 'website.terms' => 'Terms', 'website.accessibility' => 'Accessibility', 'website.status' => 'Status', 'website.contact' => 'Support'] as $destination => $linkLabel)
                <a href="{{ route($destination) }}" @if(request()->routeIs($destination)) aria-current="page" @endif>{{ $linkLabel }}</a>
            @endforeach
        </nav>
    </footer>
    @include('partials.workspace-toast-flash')
</body>
</html>

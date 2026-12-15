<header class="edunexa-header">
    <a class="edunexa-wordmark" href="{{ route('home') }}"><span aria-hidden="true">{{ strtoupper(substr(config('app.name', 'EduNexa'), 0, 1)) }}</span> {{ config('app.name', 'EduNexa') }}</a>
    <nav class="edunexa-header-nav" aria-label="Main navigation">
        @foreach (['home' => 'Home', 'website.features' => 'Features', 'website.solutions' => 'Solutions', 'website.pricing' => 'Pricing', 'website.about' => 'About', 'website.contact' => 'Contact'] as $destination => $labelText)
            <a class="text-decoration-none" href="{{ route($destination) }}" @if(request()->routeIs($destination)) aria-current="page" @endif>{{ $labelText }}</a>
        @endforeach
    </nav>
    <div class="edunexa-header-actions">
        <a href="{{ route('login') }}">Sign in</a>
        <a href="{{ route('website.demo') }}">Book demo</a>
    </div>
</header>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0F172A">
        <title>{{ $screenConfig['title'] }} — {{ $school->name ?: 'School' }} Marketplace</title>
        @include('partials.workspace-head', ['preferSystemTheme' => true, 'extraEntries' => ['resources/js/edunexa.js']])
    </head>
    <body class="erp-2026 marketplace-portal marketplace-portal--{{ $screenConfig['kind'] }}">
        <a class="skip-link" href="#marketplace-main-content">Skip to main content</a>
        @include('school-admin.partials.icons')
        <div class="marketplace-shell">
            @php $supportItem = collect($navigationGroups)->pluck('items')->collapse()->firstWhere('screen', 'support'); @endphp
            <x-app-sidebar
                brand-name="Larevion" brand-accent="" brand-descriptor="School marketplace" brand-icon="store"
                aria-label="Marketplace navigation"
                :groups="$navigationGroups" active-key="{{ $screen }}"
                :badges="['cart' => count($cartItems)]"
                context-label="Purchasing for" context-title="{{ $school->name ?: 'School workspace' }}"
                :show-user="false"
                :support="$supportItem ? ['title' => 'Need help?', 'copy' => 'Marketplace support is online', 'href' => $supportItem['href'], 'label' => 'Contact support'] : null"
            />
            <div class="marketplace-main-panel">
                @include('marketplace.partials.header')
                @include('marketplace.partials.screen')
            </div>
        </div>
        @include('marketplace.partials.scripts')
        @include('partials.workspace-toast-flash')
    </body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0F172A">
        <title>{{ $screenConfig['title'] }} — {{ $vendor['name'] }} · {{ config('app.name', 'Larevion') }}</title>
        @include('partials.workspace-head', ['preferSystemTheme' => true, 'extraEntries' => ['resources/js/edunexa.js']])
    </head>
    <body class="erp-2026 vendor-portal vendor-portal--{{ $module }}">
        <a class="skip-link" href="#vendor-main-content">Skip to main content</a>
        @include('school-admin.partials.icons')
        <div class="app-shell">
            @php $supportItem = collect($sidebarGroups)->pluck('items')->collapse()->pluck('children')->collapse()->firstWhere('screen', 'customer-support'); @endphp
            <x-app-sidebar
                brand-name="larevion" brand-accent="market" brand-icon="marketplace"
                aria-label="Vendor Portal navigation"
                :groups="$sidebarGroups" active-key="{{ $activeSidebarKey }}"
                context-label="Vendor Portal" context-title="{{ $vendor['name'] }}" context-subtitle="{{ $vendor['schools'] }} schools"
                user-name="{{ $vendor['name'] }}" user-role-label="Vendor administrator" :user-initials="$vendor['initials']"
                :support="$supportItem ? ['title' => 'Need a hand?', 'copy' => 'Vendor guidance, fulfilment tips and marketplace support.', 'href' => $supportItem['href'], 'label' => 'Open support'] : null"
            />
            <div class="main-panel">
                @include('vendor.partials.header')
                @include('vendor.partials.modules.' . $module)
            </div>
        </div>
        @include('vendor.partials.scripts')
        @include('partials.workspace-toast-flash')
    </body>
</html>

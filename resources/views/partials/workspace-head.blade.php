@include('partials.workspace-theme')
@if ($hasViteAssets)
    @vite(['resources/css/app.css', 'resources/js/app.js', ...($extraEntries ?? [])])
@endif

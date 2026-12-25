<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student ID cards · {{ $school->name }}</title>
    @include('partials.favicon')
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/css/documents.css'])
    @endif
</head>
<body class="document-print document-print--id-cards">
    <header class="toolbar"><strong>{{ $school->name }} · ID card print preview</strong><button type="button" onclick="window.print()">Print cards</button></header>
    <main class="cards">@foreach ($cards as $card)<article class="card"><strong>{{ $school->name }}</strong><span>{{ $card['name'] }}</span><small>{{ $card['admission_number'] }}</small><small>{{ $card['class_name'] ?: 'Student' }}</small></article>@endforeach</main>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $status }} · {{ $title }}</title>
    <style>
        body { margin: 0; display: grid; place-items: center; min-height: 100vh; font: 1rem/1.5 system-ui, sans-serif; color: #18243a; background: #f4f6fa; }
        main { box-sizing: border-box; width: min(34rem, calc(100% - 2rem)); padding: clamp(1.25rem, 5vw, 2.5rem); background: white; border: 1px solid #dbe2ed; border-radius: 1rem; }
        h1 { margin: .25rem 0 .75rem; line-height: 1.2; }
        a { color: #294ac7; }
        .actions { display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 1.5rem; }
        code { overflow-wrap: anywhere; }
    </style>
</head>
<body>
    <main>
        <span>HTTP {{ $status }}</span>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        @if ($reference)
            <p>Reference <code>{{ $reference }}</code></p>
        @endif
        <div class="actions">
            <a href="/">Return home</a>
            @if (in_array($status, [401, 419], true))
                <a href="/login">Sign in</a>
            @endif
        </div>
    </main>
</body>
</html>

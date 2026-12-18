<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $status }} · {{ $title }}</title>
    @include('partials.favicon')
    <style>
        body { margin: 0; display: grid; place-items: center; min-height: 100vh; font: 1rem/1.5 system-ui, sans-serif; color: #18243a; background: #f4f6fa; }
        main { box-sizing: border-box; width: min(34rem, calc(100% - 2rem)); padding: clamp(1.25rem, 5vw, 2.5rem); background: white; border: 1px solid #dbe2ed; border-radius: 1rem; }
        h1 { margin: .25rem 0 .75rem; line-height: 1.2; }
        a { color: #174b80; font-weight: 600; }
        a:focus-visible, button:focus-visible { outline: 3px solid #174b80; outline-offset: 3px; }
        @media (prefers-color-scheme: dark) {
            body { color: #e6edf7; background: #0d1524; }
            main { background: #16213a; border-color: #2a3a5c; }
            a { color: #7db1e2; }
            a:focus-visible, button:focus-visible { outline-color: #7db1e2; }
        }
        .actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1.25rem; margin-top: 1.5rem; }
        .actions a { display: inline-flex; align-items: center; min-height: 44px; padding: 0 .25rem; }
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

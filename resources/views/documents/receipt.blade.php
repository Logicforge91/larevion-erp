<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $receipt->receipt_number }}</title>
    @include('partials.favicon')
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/css/documents.css'])
    @endif
</head>
<body class="document-print document-print--receipt"><button type="button" onclick="window.print()">Print receipt</button><main class="receipt"><h1>{{ $school->name }}</h1><p class="muted">Payment receipt</p><div class="row"><strong>Receipt number</strong><span>{{ $receipt->receipt_number }}</span></div><div class="row"><strong>Issued</strong><span>{{ $receipt->issued_at->format('d M Y H:i') }}</span></div><div class="row"><strong>Student</strong><span>{{ $receipt->payment?->student?->full_name ?? 'School account' }}</span></div><div class="row"><strong>Invoice</strong><span>{{ $receipt->invoice?->invoice_number ?? '—' }}</span></div><div class="row"><strong>Payment</strong><span>{{ $receipt->payment?->payment_number ?? '—' }}</span></div><div class="row"><strong>Amount</strong><span>{{ $receipt->currency }} {{ $receipt->amount() }}</span></div><p class="muted">This receipt confirms a recorded payment. Keep it for your records.</p></main></body>
</html>

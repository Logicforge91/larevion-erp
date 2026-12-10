<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student ID cards · {{ $school->name }}</title>
    <style>
        :root{font-family:Arial,sans-serif;color:#172554}body{margin:0;padding:24px;background:#eef2ff}.toolbar{display:flex;justify-content:space-between;align-items:center;max-width:1000px;margin:0 auto 18px}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:16px;max-width:1000px;margin:auto}.card{display:grid;align-content:start;gap:10px;min-height:170px;padding:20px;border:1px solid #dbeafe;border-top:7px solid #4f46e5;border-radius:12px;background:white;box-shadow:0 8px 20px #17255412}.card strong{font-size:13px;color:#4f46e5}.card span{margin-top:15px;font-size:22px;font-weight:800}.card small{font-size:12px;color:#475569}@media print{body{padding:0;background:white}.toolbar{display:none}.cards{grid-template-columns:repeat(2,1fr);gap:8mm}.card{box-shadow:none;break-inside:avoid}}
    </style>
</head>
<body>
    <header class="toolbar"><strong>{{ $school->name }} · ID card print preview</strong><button type="button" onclick="window.print()">Print cards</button></header>
    <main class="cards">@foreach ($cards as $card)<article class="card"><strong>{{ $school->name }}</strong><span>{{ $card['name'] }}</span><small>{{ $card['admission_number'] }}</small><small>{{ $card['class_name'] ?: 'Student' }}</small></article>@endforeach</main>
</body>
</html>

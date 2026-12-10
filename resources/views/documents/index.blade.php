<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F172A">
    <title>Documents & credentials — {{ $school->name }} · {{ config('app.name', 'Larevion') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/css/erp-identity.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
        <link rel="stylesheet" href="{{ asset('css/erp-identity.css') }}">
    @endif
</head>
<body class="erp-2026 school-admin-portal operations-module operations-module--certificates">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    @include('school-admin.partials.icons')
    <div class="app-shell">
        @include('school-admin.partials.sidebar')
        <div class="overlay" id="schoolAdminOverlay"></div>
        <div class="main-panel">
            @include('school-admin.partials.header')
            <main class="operations-content document-center" id="main-content">
                <header class="document-center__hero">
                    <div><span class="document-center__eyebrow">Records & credentials</span><h1>Document center</h1><p>Private school records, verified files and printable student credentials.</p></div>
                    <span class="document-center__secure"><svg class="icon icon-sm"><use href="#icon-check"/></svg> Private workspace</span>
                </header>

                @if (session('status'))
                    <div class="document-center__notice" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="document-center__errors" role="alert"><strong>Please check the form.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif

                <section class="document-center__grid" aria-label="Document management tools">
                    @if (auth()->user()?->role === 'school_admin' || auth()->user()?->role === 'super_admin' || auth()->user()?->role === 'principal' || auth()->user()?->role === 'accountant' || auth()->user()?->role === 'hr')
                        <article class="module-card document-center__card">
                            <div class="document-center__section-heading"><div><span class="document-center__eyebrow">Secure intake</span><h2>Upload a document</h2></div><span class="document-center__icon"><svg class="icon"><use href="#icon-report"/></svg></span></div>
                            <form method="POST" action="{{ route('school-admin.documents.store') }}" enctype="multipart/form-data" class="document-center__form">
                                @csrf
                                <label>Student <span>Optional for staff records</span><select name="student_id"><option value="">Select student</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->full_name }} · {{ $student->admission_number }}</option>@endforeach</select></label>
                                <label>Document type<select name="type" required><option value="student-record">Student record</option><option value="identity">Identity</option><option value="medical">Medical record</option><option value="staff-record">Staff record</option><option value="other">Other</option></select></label>
                                <label>Title<input type="text" name="title" maxlength="180" placeholder="e.g. Transfer certificate"></label>
                                <label>File <span>PDF, JPG or PNG · up to {{ config('documents.max_size_kb') }} KB</span><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required></label>
                                <label>Expires on <span>Optional</span><input type="date" name="expires_on"></label>
                                <button class="ui-button ui-button--primary" type="submit">Upload for review</button>
                            </form>
                        </article>
                    @endif

                    @if (auth()->user()?->role === 'school_admin' || auth()->user()?->role === 'super_admin' || auth()->user()?->role === 'principal')
                        <article class="module-card document-center__card">
                            <div class="document-center__section-heading"><div><span class="document-center__eyebrow">Reusable layouts</span><h2>Create a template</h2></div><span class="document-center__icon document-center__icon--blue"><svg class="icon"><use href="#icon-graduation"/></svg></span></div>
                            <form method="POST" action="{{ route('school-admin.document-templates.store') }}" class="document-center__form">
                                @csrf
                                <label>Template name<input type="text" name="name" maxlength="150" required></label>
                                <div class="document-center__form-row"><label>Code<input type="text" name="code" maxlength="80" pattern="[A-Za-z0-9_-]+" required></label><label>Kind<select name="type"><option value="certificate">Certificate</option><option value="id-card">ID card</option><option value="receipt">Receipt</option><option value="payslip">Payslip</option></select></label></div>
                                <label>Heading<input type="text" name="content[title]" maxlength="180" required></label>
                                <label>Body<textarea name="content[body]" rows="3" maxlength="10000" placeholder="Use student and school details shown in the preview"></textarea></label>
                                <label>Footer<input type="text" name="content[footer]" maxlength="500"></label>
                                <button class="ui-button ui-button--outline" type="submit">Save template</button>
                            </form>
                        </article>
                    @endif

                    @if (in_array(auth()->user()?->role, ['school_admin', 'super_admin', 'principal', 'hr'], true))
                        <article class="module-card document-center__card">
                            <div class="document-center__section-heading"><div><span class="document-center__eyebrow">Sequential issue</span><h2>Generate certificate</h2></div><span class="document-center__icon document-center__icon--green"><svg class="icon"><use href="#icon-check"/></svg></span></div>
                            <form method="POST" action="{{ route('school-admin.certificates.generate') }}" class="document-center__form">
                                @csrf
                                <label>Student<select name="student_id" required><option value="">Select student</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->full_name }} · {{ $student->admission_number }}</option>@endforeach</select></label>
                                <label>Certificate type<input type="text" name="certificate_type" maxlength="50" value="completion" required></label>
                                <label>Template<select name="template_id"><option value="">Default certificate</option>@foreach ($certificateTemplates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select></label>
                                <button class="ui-button ui-button--primary" type="submit">Generate PDF</button>
                            </form>
                        </article>
                    @endif

                    @if (in_array(auth()->user()?->role, ['school_admin', 'super_admin', 'principal', 'hr'], true))
                        <article class="module-card document-center__card">
                            <div class="document-center__section-heading"><div><span class="document-center__eyebrow">Batch preview</span><h2>Preview ID cards</h2></div><span class="document-center__icon document-center__icon--orange"><svg class="icon"><use href="#icon-student"/></svg></span></div>
                            <form method="POST" action="{{ route('school-admin.id-cards.preview') }}" class="document-center__form">
                                @csrf
                                <label>Choose students <span>Up to 200 · Ctrl/Cmd to select multiple</span><select name="student_ids[]" multiple size="5" required>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->full_name }} · {{ $student->admission_number }}</option>@endforeach</select></label>
                                <button class="ui-button ui-button--outline" type="submit">Preview selection</button>
                            </form>
                        </article>
                    @endif
                </section>

                @if (session('id_card_preview'))
                    <section class="document-center__preview" aria-labelledby="id-preview-heading">
                        <div class="document-center__section-heading"><div><span class="document-center__eyebrow">Print preview</span><h2 id="id-preview-heading">Selected ID cards</h2></div><button type="button" class="ui-button ui-button--outline" onclick="window.print()">Print cards</button></div>
                        <div class="document-center__id-grid">@foreach (session('id_card_preview') as $card)<article class="document-center__id-card"><strong>{{ $school->name }}</strong><span>{{ $card['name'] }}</span><small>{{ $card['admission_number'] }}</small><small>{{ $card['class_name'] ?: 'Student' }}</small></article>@endforeach</div>
                    </section>
                @endif

                <section class="module-card document-center__table-card" aria-labelledby="document-list-heading">
                    <div class="document-center__section-heading"><div><span class="document-center__eyebrow">Private records</span><h2 id="document-list-heading">Document library</h2></div><form method="GET" class="document-center__filter"><label class="sr-only" for="document-status">Filter by review status</label><select id="document-status" name="status" onchange="this.form.submit()"><option value="">All review statuses</option>@foreach (['pending', 'verified', 'rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></form></div>
                    <div class="document-center__table-wrap"><table class="document-center__table"><thead><tr><th scope="col">Document</th><th scope="col">Student / owner</th><th scope="col">Type</th><th scope="col">Version</th><th scope="col">Review</th><th scope="col">Updated</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>
                        @forelse ($documents as $document)
                            <tr><td><strong>{{ $document->title }}</strong><small>{{ $document->original_name }} · {{ number_format($document->size / 1024, 0) }} KB</small></td><td>{{ $document->student?->full_name ?? 'Staff / school record' }}</td><td>{{ str($document->type)->replace('-', ' ')->title() }}</td><td><a href="{{ route('school-admin.documents.index', ['document' => $document->id]) }}">View {{ $document->current_version }} version{{ $document->current_version === 1 ? '' : 's' }}</a></td><td><span class="document-center__status document-center__status--{{ $document->status }}">{{ ucfirst($document->status) }}</span>@if($document->review_note)<small>{{ $document->review_note }}</small>@endif</td><td>{{ $document->updated_at->format('d M Y') }}</td><td class="document-center__actions"><a class="ui-button ui-button--quiet" href="{{ route('school-admin.documents.download', $document->id) }}">Download</a>@if (in_array(auth()->user()?->role, ['school_admin', 'super_admin', 'principal', 'hr'], true) && $document->status === 'pending')<form method="POST" action="{{ route('school-admin.documents.review', $document->id) }}">@csrf<input type="hidden" name="status" value="verified"><button class="ui-button ui-button--quiet" type="submit">Verify</button></form>@endif</td></tr>
                        @empty
                            <tr><td colspan="7"><div class="document-center__empty"><strong>No documents found</strong><span>Uploaded records will appear here for review.</span></div></td></tr>
                        @endforelse
                    </tbody></table></div>
                    <div class="document-center__pagination">{{ $documents->links() }}</div>
                </section>

                @if ($historyDocument)
                    <section class="module-card document-center__table-card" aria-labelledby="version-history-heading">
                        <div class="document-center__section-heading"><div><span class="document-center__eyebrow">Immutable file versions</span><h2 id="version-history-heading">Version history · {{ $historyDocument->title }}</h2></div></div>
                        <div class="document-center__table-wrap"><table class="document-center__table"><thead><tr><th scope="col">Version</th><th scope="col">File</th><th scope="col">Type</th><th scope="col">Size</th><th scope="col">Uploaded</th><th scope="col">File</th></tr></thead><tbody>@foreach($historyDocument->versions as $version)<tr><td>v{{ $version->version }}</td><td>{{ $version->original_name }}</td><td>{{ $version->mime_type }}</td><td>{{ number_format($version->size / 1024, 0) }} KB</td><td>{{ $version->created_at->format('d M Y H:i') }}</td><td><a class="ui-button ui-button--quiet" href="{{ route('school-admin.documents.versions.download', ['document' => $historyDocument->id, 'version' => $version->id]) }}">Download</a></td></tr>@endforeach</tbody></table></div>
                    </section>
                @endif

                <section class="module-card document-center__table-card" aria-labelledby="certificate-list-heading">
                    <div class="document-center__section-heading"><div><span class="document-center__eyebrow">Issued and queued</span><h2 id="certificate-list-heading">Recent certificates</h2></div></div>
                    <div class="document-center__table-wrap"><table class="document-center__table"><thead><tr><th scope="col">Certificate</th><th scope="col">Student</th><th scope="col">Issued</th><th scope="col">Status</th><th scope="col">Output</th></tr></thead><tbody>@forelse($certificates as $certificate)<tr><td><strong>{{ $certificate->certificate_number }}</strong><small>{{ str($certificate->certificate_type)->replace('-', ' ')->title() }}</small></td><td>{{ $certificate->student?->full_name }}</td><td>{{ $certificate->issued_on->format('d M Y') }}</td><td><span class="document-center__status document-center__status--{{ $certificate->status }}">{{ ucfirst($certificate->status) }}</span></td><td>@if($certificate->path)<a class="ui-button ui-button--quiet" href="{{ route('school-admin.certificates.download', $certificate->id) }}">Preview / print</a>@else<span>Preparing PDF</span>@endif</td></tr>@empty<tr><td colspan="5"><div class="document-center__empty"><strong>No certificates yet</strong><span>Generate a certificate to see its issue status here.</span></div></td></tr>@endforelse</tbody></table></div>
                </section>

                @if ($receipts->isNotEmpty())
                    <section class="module-card document-center__table-card" aria-labelledby="receipt-list-heading">
                        <div class="document-center__section-heading"><div><span class="document-center__eyebrow">Recorded payments</span><h2 id="receipt-list-heading">Recent receipts</h2></div></div>
                        <div class="document-center__table-wrap"><table class="document-center__table"><thead><tr><th scope="col">Receipt</th><th scope="col">Student</th><th scope="col">Payment</th><th scope="col">Amount</th><th scope="col">Issued</th><th scope="col">Print</th></tr></thead><tbody>@foreach($receipts as $receipt)<tr><td><strong>{{ $receipt->receipt_number }}</strong></td><td>{{ $receipt->payment?->student?->full_name ?? 'School account' }}</td><td>{{ $receipt->payment?->payment_number }}</td><td>{{ $receipt->currency }} {{ $receipt->amount() }}</td><td>{{ $receipt->issued_at->format('d M Y') }}</td><td><a class="ui-button ui-button--quiet" href="{{ route('school-admin.payment-receipts.print', $receipt->id) }}">Print / save</a></td></tr>@endforeach</tbody></table></div>
                    </section>
                @endif
            </main>
        </div>
    </div>
    @include('school-admin.partials.scripts')
    <style>
        .document-center { display: grid; gap: 20px; padding: 26px clamp(14px, 3vw, 34px) 44px; }
        .document-center__hero, .document-center__section-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .document-center__hero h1, .document-center__section-heading h2 { margin: 5px 0; color: var(--ink); letter-spacing: -.04em; }
        .document-center__hero h1 { font-size: clamp(27px, 3vw, 36px); }
        .document-center__hero p { margin: 0; color: var(--muted); }
        .document-center__eyebrow { color: var(--brand-primary); font-size: 10px; font-weight: 900; letter-spacing: .12em; text-transform: uppercase; }
        .document-center__secure { display: inline-flex; align-items: center; gap: 7px; padding: 9px 12px; color: var(--success); border: 1px solid var(--line); border-radius: 999px; background: var(--surface); font-size: 11px; font-weight: 800; }
        .document-center__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .document-center__card, .document-center__table-card, .document-center__preview { padding: 20px; }
        .document-center__section-heading { margin-bottom: 16px; }
        .document-center__section-heading h2 { font-size: 17px; }
        .document-center__icon { display: grid; width: 38px; height: 38px; place-items: center; color: #6d28d9; border-radius: 11px; background: var(--purple-soft); }
        .document-center__icon--blue { color: #0369a1; background: var(--blue-soft); }
        .document-center__icon--green { color: #15803d; background: var(--green-soft); }
        .document-center__icon--orange { color: #a16207; background: var(--orange-soft); }
        .document-center__form { display: grid; gap: 12px; }
        .document-center__form label { display: grid; gap: 6px; color: var(--ink-soft); font-size: 11px; font-weight: 800; }
        .document-center__form label > span { color: var(--muted); font-size: 10px; font-weight: 500; }
        .document-center__form input, .document-center__form select, .document-center__form textarea, .document-center__filter select { width: 100%; min-height: 40px; padding: 9px 10px; color: var(--ink); border: 1px solid var(--line); border-radius: 8px; background: var(--surface); font: inherit; font-size: 12px; }
        .document-center__form select[multiple] { min-height: 120px; }
        .document-center__form textarea { resize: vertical; }
        .document-center__form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .document-center__notice, .document-center__errors { padding: 12px 15px; color: var(--ink); border: 1px solid var(--line); border-radius: 10px; background: var(--green-soft); font-size: 12px; }
        .document-center__errors { background: var(--red-soft); }.document-center__errors ul { margin-bottom: 0; }
        .document-center__filter { width: min(220px, 45%); }
        .document-center__table-wrap { overflow-x: auto; }
        .document-center__table { width: 100%; border-collapse: collapse; text-align: left; font-size: 11px; }
        .document-center__table th { padding: 10px; color: var(--muted); border-bottom: 1px solid var(--line); font-size: 9px; letter-spacing: .08em; text-transform: uppercase; white-space: nowrap; }
        .document-center__table td { padding: 12px 10px; color: var(--ink-soft); border-bottom: 1px solid var(--line); vertical-align: middle; }
        .document-center__table td strong, .document-center__table td small { display: block; }.document-center__table td strong { color: var(--ink); }.document-center__table td small { margin-top: 4px; color: var(--muted); font-size: 9px; }
        .document-center__status { display: inline-flex; padding: 5px 8px; color: #a16207; border-radius: 999px; background: var(--orange-soft); font-size: 9px; font-weight: 800; }
        .document-center__status--verified, .document-center__status--issued { color: #15803d; background: var(--green-soft); }.document-center__status--rejected, .document-center__status--failed { color: #b91c1c; background: var(--red-soft); }
        .document-center__actions { display: flex; align-items: center; gap: 5px; white-space: nowrap; }.document-center__actions .ui-button { min-height: 30px; padding: 0 8px; }
        .document-center__empty { display: grid; justify-items: center; gap: 5px; padding: 30px 10px; color: var(--muted); }.document-center__empty strong { color: var(--ink); }
        .document-center__pagination { display: flex; justify-content: flex-end; margin-top: 14px; }
        .document-center__preview { border: 1px solid var(--line); border-radius: 12px; background: var(--surface); }
        .document-center__id-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px; }
        .document-center__id-card { display: grid; gap: 7px; min-height: 140px; padding: 17px; color: var(--ink); border: 1px solid var(--line); border-left: 5px solid var(--brand-primary); border-radius: 10px; background: var(--surface); box-shadow: var(--shadow-sm); }
        .document-center__id-card span { font-size: 19px; font-weight: 800; }.document-center__id-card small { color: var(--muted); }
        @media (max-width: 780px) { .document-center__grid { grid-template-columns: 1fr; }.document-center__hero { align-items: flex-start; flex-direction: column; } }
        @media print { .sidebar, .header, .document-center__hero, .document-center__grid, .document-center__table-card, .document-center__section-heading button { display: none !important; }.document-center__preview { border: 0; }.document-center__id-grid { grid-template-columns: 1fr 1fr; }.document-center__id-card { break-inside: avoid; } }
    </style>
</body>
</html>

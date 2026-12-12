<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F172A">
    <title>Documents & credentials — {{ $school->name }} · {{ config('app.name', 'Larevion') }}</title>
    @include('partials.workspace-head', ['preferSystemTheme' => true])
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
    @include('partials.workspace-toast-flash')
</body>
</html>

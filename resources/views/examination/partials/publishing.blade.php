<main class="content school-admin-content examination-content" id="main-content" tabindex="-1" data-examination-workspace>
    <div class="exam-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Result publishing</strong></div>
    <section class="page-heading examination-page-heading">
        <div><div class="eyebrow"><i></i> Results workflow</div><h1>Result publishing</h1><p>Preview, approve and publish verified results.</p></div>
        <div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.examinations.screen', ['screen' => 'report-card']) }}">Preview report card</a></div>
    </section>
    <section class="exam-publishing-layout">
        <article class="module-card exam-publish-list">
            <div class="module-card__heading"><div><h2>Result batches</h2><p>Each batch moves through preview, approval and publishing.</p></div></div>
            @forelse($publishBatches as $batch)
                <div class="exam-batch" data-publish-batch>
                    <div><strong>{{ $batch['exam'] }}</strong><span>{{ $batch['status'] }}</span></div>
                    <div class="exam-row-actions"><button type="button" data-publish-action="preview" data-exam-id="{{ $batch['id'] }}">Preview</button>@if (in_array($batch['status'], ['Results calculated', 'Calculated'], true))<button type="button" data-publish-action="approval" data-exam-id="{{ $batch['id'] }}">Approve</button>@elseif ($batch['status'] === 'Approved')<button type="button" data-publish-action="publish" data-exam-id="{{ $batch['id'] }}">Publish</button>@endif</div>
                </div>
            @empty
                <div class="listing-empty"><strong>No result batches found</strong><span>Verified result batches will appear here after marks are calculated.</span></div>
            @endforelse
        </article>
        <aside class="module-card exam-publish-preview"><div class="module-card__heading"><h2>Publishing checklist</h2></div><div class="listing-empty"><strong>Use Preview before approval</strong><span>Results can be approved only after all verified marks are calculated.</span></div></aside>
    </section>
</main>

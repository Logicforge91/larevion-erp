<main class="content schoolos-dashboard rd-dashboard rd-dashboard--librarian" id="main-content" tabindex="-1" data-role-dashboard="librarian">
    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow">Librarian / Dashboard</span>
            <h1>Dashboard</h1>
            <p>Live catalogue, circulation and overdue follow-ups for {{ $school->name }}. Every count comes from your library records.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="btn btn-primary" data-rd-open="rd-book-dialog" @disabled(! ($roleDashboardData['canCreate'] ?? false))><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Add catalogue record</button>
            <a class="btn btn-quiet" href="{{ $roleDashboardData['libraryUrl'] }}"><svg class="icon icon-sm"><use href="#icon-book" /></svg>Open library</a>
        </div>
    </section>

    <x-rd.metric-grid :metrics="$roleDashboardData['metrics'] ?? []" label="Library summary" />

    <section class="rd-grid-2">
        <div class="panel">
            <div class="panel-heading"><div><h2>Overdue follow-ups</h2><p class="panel-subtitle">Items needing attention</p></div><a href="{{ $roleDashboardData['overdueUrl'] }}">Overdue queue</a></div>
            <x-rd.record-list :items="collect($roleDashboardData['overdueList'] ?? [])->map(fn ($item) => ['title' => $item['title'], 'copy' => $item['copy'] ?? '', 'icon' => 'warning', 'tone' => 'orange', 'detailId' => $item['detailId'] ?? null])->all()" empty-title="Nothing overdue" empty-copy="Overdue loans will appear here for follow-up." />
        </div>

        <div class="panel">
            <div class="panel-heading"><div><h2>Recent circulation</h2><p class="panel-subtitle">Issues and returns</p></div><a href="{{ $roleDashboardData['issueUrl'] }}">Issues</a></div>
            <x-rd.record-list :items="collect($roleDashboardData['activity'] ?? [])->map(fn ($item) => ['title' => $item['title'], 'copy' => trim(($item['copy'] ?? '').' · '.($item['status'] ?? '')), 'meta' => $item['time'] ?? '', 'detailId' => $item['detailId'] ?? null])->all()" empty-title="No circulation yet" empty-copy="Issued and returned books will appear here." />
        </div>
    </section>

    <x-rd.record-dialog
        id="rd-book-dialog"
        :action="route('school-admin.workspace.records.store', ['module' => 'library', 'screen' => 'catalogue'])"
        eyebrow="Library"
        title="Add catalogue record"
        submit="Add to catalogue"
        name-label="Book / resource title"
        detail-label="Author / edition"
        detail-placeholder="Author, ISBN or edition"
        owner-placeholder="e.g. Library desk"
        notes-placeholder="Shelf location or notes"
        :statuses="$roleDashboardData['recordStatuses'] ?? []" />
</main>

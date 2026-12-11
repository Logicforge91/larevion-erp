<main class="content rd-dashboard rd-dashboard--librarian" id="main-content" tabindex="-1" data-role-dashboard="librarian">
    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow">Library operations</span>
            <h1>Library command centre</h1>
            <p>Live catalogue, circulation and overdue follow-ups for {{ $school->name }}. Every count comes from your library records.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="btn btn-primary" data-rd-open="rd-book-dialog" @disabled(! ($roleDashboardData['canCreate'] ?? false))><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Add catalogue record</button>
            <a class="btn btn-quiet" href="{{ route('school-admin.operations.index', ['module' => 'library']) }}"><svg class="icon icon-sm"><use href="#icon-book" /></svg>Open library</a>
        </div>
    </section>

    <section class="metrics school-admin-metrics" aria-label="Library summary">
        @foreach ($roleDashboardData['metrics'] ?? [] as $metric)
            <div class="metric" @if (! empty($metric['detailId'])) role="button" tabindex="0" data-rd-detail="{{ $metric['detailId'] }}" aria-haspopup="dialog" @endif>
                <div class="metric-icon {{ $metric['tone'] }}"><svg class="icon"><use href="#icon-{{ $metric['icon'] }}" /></svg></div>
                <div class="metric-copy"><strong>{{ $metric['value'] }}</strong><span>{{ $metric['label'] }}</span></div>
            </div>
        @endforeach
    </section>

    <section class="rd-grid-2">
        <div class="panel">
            <div class="panel-heading"><div><h2>Overdue follow-ups</h2><p class="panel-subtitle">Items needing attention</p></div><a href="{{ route('school-admin.operations.screen', ['module' => 'library', 'screen' => 'overdue']) }}">Overdue queue</a></div>
            <div class="rd-list">
                @forelse ($roleDashboardData['overdueList'] ?? [] as $item)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--orange"><svg class="icon icon-sm"><use href="#icon-warning" /></svg></span>
                        <span><strong>{{ $item['title'] }}</strong><small>{{ $item['copy'] }}</small></span>
                        @if (! empty($item['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $item['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>Nothing overdue</strong><span>Overdue loans will appear here for follow-up.</span></div>
                @endforelse
            </div>
        </div>

        <div class="panel">
            <div class="panel-heading"><div><h2>Recent circulation</h2><p class="panel-subtitle">Issues and returns</p></div><a href="{{ route('school-admin.operations.screen', ['module' => 'library', 'screen' => 'issue']) }}">Issues</a></div>
            <div class="rd-list">
                @forelse ($roleDashboardData['activity'] ?? [] as $item)
                    <div class="rd-list-item">
                        <span><strong>{{ $item['title'] }}</strong><small>{{ $item['copy'] }} · {{ $item['status'] ?? '' }}</small><small>{{ $item['time'] ?? '' }}</small></span>
                        @if (! empty($item['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $item['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No circulation yet</strong><span>Issued and returned books will appear here.</span></div>
                @endforelse
            </div>
        </div>
    </section>

    <dialog class="rd-dialog" id="rd-book-dialog" aria-labelledby="rd-book-title">
        <form class="rd-dialog__panel rd-form" method="post" action="{{ route('school-admin.workspace.records.store', ['module' => 'library', 'screen' => 'catalogue']) }}">
            @csrf
            <div class="rd-dialog__head">
                <div><span class="rd-dialog__eyebrow">Library</span><h2 id="rd-book-title">Add catalogue record</h2></div>
                <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
            </div>
            <label><span>Book / resource title</span><input name="name" required maxlength="180" placeholder="Title"></label>
            <label><span>Author / edition</span><input name="detail" maxlength="255" placeholder="Author, ISBN or edition"></label>
            <div class="rd-form__grid">
                <label><span>Owner</span><input name="owner" maxlength="180" placeholder="e.g. Library desk"></label>
                <label><span>Status</span><select name="status" required><option value="active">Available</option><option value="draft">Draft</option><option value="pending">Pending</option></select></label>
            </div>
            <label><span>Notes</span><textarea name="notes" rows="3" maxlength="5000" placeholder="Shelf location or notes"></textarea></label>
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Add to catalogue</button>
            </div>
        </form>
    </dialog>
</main>

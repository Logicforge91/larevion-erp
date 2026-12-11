<main class="content rd-dashboard rd-dashboard--transport_manager" id="main-content" tabindex="-1" data-role-dashboard="transport_manager">
    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow">Transport operations</span>
            <h1>Transport control room</h1>
            <p>Routes, vehicles, drivers and maintenance for {{ $school->name }} — live from your transport records.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="btn btn-primary" data-rd-open="rd-route-dialog" @disabled(! ($roleDashboardData['canCreate'] ?? false))><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Add route record</button>
            <a class="btn btn-quiet" href="{{ route('school-admin.operations.index', ['module' => 'transport']) }}"><svg class="icon icon-sm"><use href="#icon-branch" /></svg>Open transport</a>
        </div>
    </section>

    <section class="metrics school-admin-metrics" aria-label="Transport summary">
        @foreach ($roleDashboardData['metrics'] ?? [] as $metric)
            <div class="metric" @if (! empty($metric['detailId'])) role="button" tabindex="0" data-rd-detail="{{ $metric['detailId'] }}" aria-haspopup="dialog" @endif>
                <div class="metric-icon {{ $metric['tone'] }}"><svg class="icon"><use href="#icon-{{ $metric['icon'] }}" /></svg></div>
                <div class="metric-copy"><strong>{{ $metric['value'] }}</strong><span>{{ $metric['label'] }}</span></div>
            </div>
        @endforeach
    </section>

    <section class="rd-grid-2">
        <div class="panel">
            <div class="panel-heading"><div><h2>Configured routes</h2><p class="panel-subtitle">Route builder records</p></div><a href="{{ route('school-admin.operations.screen', ['module' => 'transport', 'screen' => 'route-builder']) }}">Route builder</a></div>
            <div class="rd-list">
                @forelse ($roleDashboardData['routes'] ?? [] as $route)
                    <div class="rd-list-item">
                        <span class="portal-stat-icon portal-stat-icon--blue"><svg class="icon icon-sm"><use href="#icon-branch" /></svg></span>
                        <span><strong>{{ $route['title'] }}</strong><small>{{ $route['copy'] }} · {{ $route['status'] ?? '' }}</small></span>
                        @if (! empty($route['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $route['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No routes configured</strong><span>Routes built in the transport module will appear here.</span></div>
                @endforelse
            </div>
        </div>

        <div class="panel">
            <div class="panel-heading"><div><h2>Recent transport activity</h2><p class="panel-subtitle">Vehicles, drivers &amp; maintenance</p></div><a href="{{ route('school-admin.operations.screen', ['module' => 'transport', 'screen' => 'maintenance']) }}">Maintenance</a></div>
            <div class="rd-list">
                @forelse ($roleDashboardData['activity'] ?? [] as $item)
                    <div class="rd-list-item">
                        <span><strong>{{ $item['title'] }}</strong><small>{{ $item['copy'] }} · {{ $item['status'] ?? '' }}</small><small>{{ $item['time'] ?? '' }}</small></span>
                        @if (! empty($item['detailId']))<button type="button" class="portal-row-button" data-rd-detail="{{ $item['detailId'] }}" aria-haspopup="dialog">View</button>@endif
                    </div>
                @empty
                    <div class="rd-empty-note"><strong>No transport records yet</strong><span>Vehicle, driver and maintenance records will appear here.</span></div>
                @endforelse
            </div>
        </div>
    </section>

    <dialog class="rd-dialog" id="rd-route-dialog" aria-labelledby="rd-route-title">
        <form class="rd-dialog__panel rd-form" method="post" action="{{ route('school-admin.workspace.records.store', ['module' => 'transport', 'screen' => 'route-builder']) }}">
            @csrf
            <div class="rd-dialog__head">
                <div><span class="rd-dialog__eyebrow">Transport</span><h2 id="rd-route-title">Add route record</h2></div>
                <button type="button" class="rd-dialog__close" data-rd-close aria-label="Close"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
            </div>
            <label><span>Route name</span><input name="name" required maxlength="180" placeholder="e.g. Route 4 — Northgate"></label>
            <label><span>Stops / coverage</span><input name="detail" maxlength="255" placeholder="Main stops served"></label>
            <div class="rd-form__grid">
                <label><span>Driver / owner</span><input name="owner" maxlength="180" placeholder="Assigned driver"></label>
                <label><span>Status</span><select name="status" required><option value="active">Active</option><option value="draft">Draft</option><option value="pending">Pending</option></select></label>
            </div>
            <label><span>Notes</span><textarea name="notes" rows="3" maxlength="5000" placeholder="Schedule or operational notes"></textarea></label>
            <div class="rd-dialog__actions">
                <button type="button" class="portal-outline-button" data-rd-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Add route record</button>
            </div>
        </form>
    </dialog>
</main>

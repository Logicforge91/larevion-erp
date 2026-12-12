<main class="content schoolos-dashboard rd-dashboard rd-dashboard--transport_manager" id="main-content" tabindex="-1" data-role-dashboard="transport_manager">
    <section class="rd-hero">
        <div>
            <span class="portal-eyebrow">Transport Manager / Dashboard</span>
            <h1>Dashboard</h1>
            <p>Routes, vehicles, drivers and maintenance for {{ $school->name }} — live from your transport records.</p>
        </div>
        <div class="rd-hero__actions">
            <button type="button" class="btn btn-primary" data-rd-open="rd-route-dialog" @disabled(! ($roleDashboardData['canCreate'] ?? false))><svg class="icon icon-sm"><use href="#icon-plus" /></svg>Add route record</button>
            <a class="btn btn-quiet" href="{{ $roleDashboardData['transportUrl'] }}"><svg class="icon icon-sm"><use href="#icon-branch" /></svg>Open transport</a>
        </div>
    </section>

    <x-rd.metric-grid :metrics="$roleDashboardData['metrics'] ?? []" label="Transport summary" />

    <section class="rd-grid-2">
        <div class="panel">
            <div class="panel-heading"><div><h2>Configured routes</h2><p class="panel-subtitle">Route builder records</p></div><a href="{{ $roleDashboardData['routeBuilderUrl'] }}">Route builder</a></div>
            <x-rd.record-list :items="collect($roleDashboardData['routes'] ?? [])->map(fn ($route) => ['title' => $route['title'], 'copy' => trim(($route['copy'] ?? '').' · '.($route['status'] ?? '')), 'icon' => 'branch', 'tone' => 'blue', 'detailId' => $route['detailId'] ?? null])->all()" empty-title="No routes configured" empty-copy="Routes built in the transport module will appear here." />
        </div>

        <div class="panel">
            <div class="panel-heading"><div><h2>Recent transport activity</h2><p class="panel-subtitle">Vehicles, drivers &amp; maintenance</p></div><a href="{{ $roleDashboardData['maintenanceUrl'] }}">Maintenance</a></div>
            <x-rd.record-list :items="collect($roleDashboardData['activity'] ?? [])->map(fn ($item) => ['title' => $item['title'], 'copy' => trim(($item['copy'] ?? '').' · '.($item['status'] ?? '')), 'meta' => $item['time'] ?? '', 'detailId' => $item['detailId'] ?? null])->all()" empty-title="No transport records yet" empty-copy="Vehicle, driver and maintenance records will appear here." />
        </div>
    </section>

    <x-rd.record-dialog
        id="rd-route-dialog"
        :action="route('school-admin.workspace.records.store', ['module' => 'transport', 'screen' => 'route-builder'])"
        eyebrow="Transport"
        title="Add route record"
        submit="Add route record"
        name-label="Route name"
        name-placeholder="e.g. Route 4 — Northgate"
        detail-label="Stops / coverage"
        detail-placeholder="Main stops served"
        owner-label="Driver / owner"
        owner-placeholder="Assigned driver"
        notes-placeholder="Schedule or operational notes"
        :statuses="$roleDashboardData['recordStatuses'] ?? []" />
</main>

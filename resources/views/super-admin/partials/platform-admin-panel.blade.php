@if ($module === 'reports')
    <section class="operations-stat-grid" aria-label="Platform reporting snapshot">
        @foreach ($settingsMetrics as $metric)
            <article class="operations-stat-card">
                <div class="operations-stat-icon"><svg class="icon icon-sm"><use href="#icon-chart"/></svg></div>
                <strong>{{ number_format((int) $metric['value']) }}</strong>
                <span>{{ $metric['label'] }}</span>
                <small>{{ $metric['detail'] }}</small>
            </article>
        @endforeach
    </section>

    <section class="module-card super-admin-listing" id="module-export">
        <div class="module-card__heading">
            <div>
                <h2>Platform health snapshot</h2>
                <p>A decision-ready view of the multi-vendor school ERP operating footprint.</p>
            </div>
            <x-ui.badge status="information">Live data</x-ui.badge>
        </div>
        <div class="super-admin-table-wrap">
            <table class="data-table super-admin-table">
                <thead><tr><th>Signal</th><th>Value</th><th>Operating meaning</th></tr></thead>
                <tbody>
                    @foreach ($settingsMetrics as $metric)
                        <tr>
                            <td><strong>{{ $metric['label'] }}</strong></td>
                            <td>{{ number_format((int) $metric['value']) }}</td>
                            <td>{{ $metric['detail'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@elseif ($module === 'system-settings')
    <section class="operations-stat-grid" aria-label="System health summary">
        @foreach ($settingsMetrics as $metric)
            <article class="operations-stat-card">
                <div class="operations-stat-icon"><svg class="icon icon-sm"><use href="#icon-settings"/></svg></div>
                <strong>{{ number_format((int) $metric['value']) }}</strong>
                <span>{{ $metric['label'] }}</span>
                <small>{{ $metric['detail'] }}</small>
            </article>
        @endforeach
    </section>

    <section class="module-card">
        <div class="module-card__heading">
            <div>
                <h2>Runtime configuration</h2>
                <p>Safe values visible to administrators. Secrets remain in deployment configuration.</p>
            </div>
            <x-ui.badge status="information">Read-only overview</x-ui.badge>
        </div>
        <div class="super-admin-table-wrap">
            <table class="data-table super-admin-table">
                <thead><tr><th>Setting</th><th>Current value</th><th>Purpose</th></tr></thead>
                <tbody>
                    @foreach ($settingsOverview as $setting)
                        <tr><td><strong>{{ $setting['label'] }}</strong></td><td><code>{{ $setting['value'] }}</code></td><td>{{ $setting['detail'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="module-card">
        <div class="module-card__heading">
            <div>
                <h2>Cache maintenance</h2>
                <p>Keep the application cache, routes and configuration current after deployments or settings changes.</p>
            </div>
            <x-ui.badge status="active">Automatic enabled</x-ui.badge>
        </div>
        <div class="module-form-actions">
            <div>
                <strong>Automatic cleanup</strong>
                <p>Runs daily at 03:00 through the Laravel scheduler.</p>
            </div>
            <form method="POST" action="{{ route('super-admin.system-settings.cache.clear') }}" data-confirm="Clear the application caches now?">
                @csrf
                <button class="ui-button ui-button--primary" type="submit">Clear caches now</button>
            </form>
        </div>
        <p class="form-help">Both automatic and manual cleanup use the application Kernel and the separate <code>app:cache-clear</code> command to run <code>config:cache</code>, <code>cache:clear</code>, <code>route:clear</code>, <code>config:clear</code> and <code>optimize:clear</code>.</p>
    </section>
@endif

<main class="portal-content portal-role-dashboard" id="portal-main-content" tabindex="-1">
    <div class="portal-breadcrumb"><span>{{ $portal['portalLabel'] }}</span><i>/</i><strong>Overview</strong></div>
    <section class="portal-role-hero">
        <div>
            <span class="portal-eyebrow">{{ $portal['eyebrow'] }}</span>
            <h1>{{ $portal['greeting'] }}, {{ $portal['name'] }}</h1>
            <p>{{ $portal['welcomeCopy'] }} Keep collections, balances and reconciliation moving from one finance workspace.</p>
        </div>
        <a class="portal-primary-button" href="{{ $portal['quickRoute'] }}"><svg class="icon icon-sm"><use href="#icon-calculator"/></svg>{{ $portal['quickLabel'] }}</a>
    </section>
    <section class="portal-role-context"><span class="portal-role-context__icon"><svg class="icon icon-sm"><use href="#icon-calculator"/></svg></span><span><small>Finance workspace</small><strong>{{ $portal['school'] }}</strong></span><span class="portal-identity-status"><i></i>Authorized access</span></section>
    <section class="portal-stat-grid" aria-label="Finance summary">
        @foreach ($portal['stats'] as $stat)
            <article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--{{ $stat['tone'] }}"><svg class="icon icon-sm"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span><strong>{{ $stat['value'] }}</strong><b>{{ $stat['label'] }}</b><small>{{ $stat['hint'] }}</small></span></article>
        @endforeach
    </section>
    <section class="portal-section"><div class="portal-section-heading"><div><span class="portal-eyebrow">Finance operations</span><h2>Daily work queue</h2></div><a class="portal-text-button" href="{{ $portal['quickRoute'] }}">Open fee management <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div><div class="portal-role-card-grid">
        @foreach ($portal['learning'] as $item)
            <a class="portal-role-card portal-role-card--{{ $item['tone'] }}" href="{{ $item['href'] ?? $portal['quickRoute'] }}"><span><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}"/></svg></span><strong>{{ $item['label'] }}</strong><small>{{ $item['hint'] }}</small><svg class="icon icon-sm portal-role-card__arrow"><use href="#icon-arrow"/></svg></a>
        @endforeach
    </div></section>
    <section class="portal-lower-grid"><article class="portal-panel"><div class="portal-section-heading"><div><span class="portal-eyebrow">Live records</span><h2>Recent transactions</h2></div></div><div class="portal-empty-state"><strong>No transactions recorded</strong><span>Collections, invoices and refunds will appear here after they are recorded.</span></div></article><aside class="portal-panel portal-help-panel"><span class="portal-help-panel__icon"><svg class="icon"><use href="#icon-shield"/></svg></span><span class="portal-eyebrow">Financial controls</span><h2>Review before posting</h2><p>Financial actions remain school-scoped and can be reviewed from the finance modules.</p></aside></section>
</main>

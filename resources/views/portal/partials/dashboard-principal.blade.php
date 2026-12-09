<main class="portal-content portal-role-dashboard" id="portal-main-content" tabindex="-1">
    <div class="portal-breadcrumb"><span>{{ $portal['portalLabel'] }}</span><i>/</i><strong>Overview</strong></div>
    <section class="portal-role-hero">
        <div>
            <span class="portal-eyebrow">{{ $portal['eyebrow'] }}</span>
            <h1>{{ $portal['greeting'] }}, {{ $portal['name'] }}</h1>
            <p>{{ $portal['welcomeCopy'] }} Review the signals that need leadership attention today.</p>
        </div>
        <a class="portal-primary-button" href="{{ $portal['quickRoute'] }}"><svg class="icon icon-sm"><use href="#icon-chart"/></svg>{{ $portal['quickLabel'] }}</a>
    </section>
    <section class="portal-role-context"><span class="portal-role-context__icon"><svg class="icon icon-sm"><use href="#icon-school"/></svg></span><span><small>Current school</small><strong>{{ $portal['school'] }}</strong></span><span class="portal-identity-status"><i></i>Leadership access</span></section>
    <section class="portal-stat-grid" aria-label="Leadership summary">
        @foreach ($portal['stats'] as $stat)
            <article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--{{ $stat['tone'] }}"><svg class="icon icon-sm"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span><strong>{{ $stat['value'] }}</strong><b>{{ $stat['label'] }}</b><small>{{ $stat['hint'] }}</small></span></article>
        @endforeach
    </section>
    <section class="portal-section"><div class="portal-section-heading"><div><span class="portal-eyebrow">Leadership workspace</span><h2>Priority areas</h2></div><a class="portal-text-button" href="{{ $portal['quickRoute'] }}">Open academics <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div><div class="portal-role-card-grid">
        @foreach ($portal['learning'] as $item)
            <a class="portal-role-card portal-role-card--{{ $item['tone'] }}" href="{{ $item['href'] ?? $portal['quickRoute'] }}"><span><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}"/></svg></span><strong>{{ $item['label'] }}</strong><small>{{ $item['hint'] }}</small><svg class="icon icon-sm portal-role-card__arrow"><use href="#icon-arrow"/></svg></a>
        @endforeach
    </div></section>
    <section class="portal-lower-grid"><article class="portal-panel"><div class="portal-section-heading"><div><span class="portal-eyebrow">Live records</span><h2>Recent activity</h2></div></div><div class="portal-empty-state"><strong>No activity recorded</strong><span>Approvals, attendance changes and academic updates will appear here.</span></div></article><aside class="portal-panel portal-help-panel"><span class="portal-help-panel__icon"><svg class="icon"><use href="#icon-shield"/></svg></span><span class="portal-eyebrow">Protected workspace</span><h2>School-scoped decisions</h2><p>Only records belonging to your authorized school are available in this portal.</p></aside></section>
</main>

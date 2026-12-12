<main class="portal-content rd-dashboard" id="portal-main-content" tabindex="-1">
    <div class="portal-breadcrumb"><span>{{ $portal['portalLabel'] }}</span><i>/</i><strong>Home</strong></div>
    <section class="portal-welcome-row"><div><span class="portal-eyebrow">{{ $portal['eyebrow'] }}</span><h1>{{ $portal['greeting'] }}, {{ $portal['name'] }}</h1><p>{{ $portal['welcomeCopy'] }}</p></div><button class="portal-primary-button" type="button" data-portal-toast="Workspace action opened"><svg class="icon icon-sm"><use href="#icon-plus"/></svg>Quick action</button></section>
    <section class="portal-teacher-identity"><span class="portal-teacher-identity__avatar">{{ $portal['initials'] }}</span><span><small>Current workspace</small><strong>{{ $portal['child']['class'] }}</strong></span><span class="portal-identity-status"><i></i>Authorized access</span></section>
    <section class="portal-stat-grid portal-stat-grid--teacher" aria-label="{{ $portal['portalLabel'] }} summary">
        @foreach ($portal['stats'] as $stat)
            <article class="portal-stat-card"><span class="portal-stat-icon portal-stat-icon--{{ $stat['tone'] }}"><svg class="icon icon-sm"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span><strong>{{ $stat['value'] }}</strong><b>{{ $stat['label'] }}</b><small>{{ $stat['hint'] }}</small></span></article>
        @endforeach
    </section>
    <section class="portal-section"><div class="portal-section-heading"><div><span class="portal-eyebrow">Workspace shortcuts</span><h2>Quick access</h2></div></div><div class="portal-learning-grid">
        @foreach ($portal['learning'] as $item)
            <a class="portal-learning-card portal-learning-card--{{ $item['tone'] }}" href="{{ $item['href'] ?? $portal['quickRoute'] ?? $portal['homeRoute'] }}"><span><svg class="icon icon-sm"><use href="#icon-{{ $item['icon'] }}"/></svg></span><strong>{{ $item['label'] }}</strong><small>{{ $item['hint'] }}</small><svg class="icon icon-sm portal-learning-card__arrow"><use href="#icon-chevron-right"/></svg></a>
        @endforeach
    </div></section>
    <section class="portal-lower-grid"><article class="portal-panel"><div class="portal-section-heading"><div><span class="portal-eyebrow">Live workspace data</span><h2>Recent activity</h2></div></div><div class="portal-empty-state"><strong>No activity recorded</strong><span>Authorized changes and workflow updates will appear here.</span></div></article><aside class="portal-panel portal-help-panel"><span class="portal-help-panel__icon"><svg class="icon"><use href="#icon-question"/></svg></span><span class="portal-eyebrow">Need help?</span><h2>Contact the school office</h2><p>Use the help desk when you need assistance with this workspace.</p></aside></section>
</main>

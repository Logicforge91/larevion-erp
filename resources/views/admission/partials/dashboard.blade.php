<main class="content school-admin-content admission-content" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><strong>Admission</strong></div>
    <section class="page-heading admission-page-heading">
        <div><div class="eyebrow"><i></i> Admissions workspace</div><h1>Admission dashboard</h1><p>Track enquiries, applications, approvals and available places across {{ $school->name }}.</p></div>
        <div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}">View enquiries</a><a class="btn btn-primary" href="{{ route('school-admin.admissions.create') }}"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> New application</a></div>
    </section>

    <section class="admission-stat-grid" aria-label="Admission overview">
        @foreach ($metrics as $metric)
            <article class="admission-stat-card"><div class="admission-stat-card__top"><span class="admission-stat-icon {{ $metric['tone'] }}"><svg class="icon"><use href="#icon-{{ $metric['icon'] }}"/></svg></span><span class="admission-stat-trend {{ $metric['tone'] }}">{{ $metric['change'] }}</span></div><strong>{{ $metric['value'] }}</strong><span>{{ $metric['label'] }}</span></article>
        @endforeach
    </section>

    <section class="admission-dashboard-grid">
        <article class="module-card admission-pipeline-card">
            <div class="module-card__heading"><div><h2>Admission pipeline</h2><p>Current academic year · 2026 / 27</p></div><a class="inline-link" href="{{ route('school-admin.admissions.screen', ['screen' => 'applications']) }}">View applications</a></div>
            <div class="admission-pipeline"><div><span class="admission-pipeline__icon blue"><svg class="icon"><use href="#icon-users"/></svg></span><strong>186</strong><small>Enquiries</small><em>+12%</em></div><div><span class="admission-pipeline__icon purple"><svg class="icon"><use href="#icon-report"/></svg></span><strong>74</strong><small>Applications</small><em>40% conversion</em></div><div><span class="admission-pipeline__icon orange"><svg class="icon"><use href="#icon-clock"/></svg></span><strong>18</strong><small>Under review</small><em>6 need action</em></div><div><span class="admission-pipeline__icon green"><svg class="icon"><use href="#icon-check"/></svg></span><strong>42</strong><small>Confirmed</small><em>+8 this term</em></div></div>
            <div class="admission-funnel"><div><span style="width: 92%"></span><small>Enquiries</small></div><div><span style="width: 66%"></span><small>Applications</small></div><div><span style="width: 42%"></span><small>Approvals</small></div><div><span style="width: 27%"></span><small>Admissions</small></div></div>
        </article>
        <article class="module-card admission-vacancy-card">
            <div class="module-card__heading"><div><h2>Vacancies by class</h2><p>Places available for new admissions</p></div><a class="inline-link" href="{{ route('school-admin.admissions.screen', ['screen' => 'waiting-list']) }}">Waiting list</a></div>
            <div class="admission-vacancy-list">
                @foreach ($vacancies as $vacancy)
                    <div class="admission-vacancy-row"><div class="admission-vacancy-row__title"><span><strong>{{ $vacancy['class'] }}</strong><small>{{ $vacancy['section'] }} sections</small></span><b>{{ $vacancy['available'] }} open</b></div><div class="admission-vacancy-bar"><span class="{{ $vacancy['tone'] }}" style="width: {{ round(((int) $vacancy['enrolled'] / (int) $vacancy['capacity']) * 100) }}%"></span></div><small class="admission-vacancy-meta">{{ $vacancy['enrolled'] }} enrolled of {{ $vacancy['capacity'] }} seats</small></div>
                @endforeach
            </div>
        </article>
    </section>

    <section class="admission-dashboard-grid admission-dashboard-grid--lower">
        <article class="module-card">
            <div class="module-card__heading"><div><h2>Recent enquiries</h2><p>Follow-up activity from prospective families</p></div><a class="inline-link" href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}">View all</a></div>
            <div class="admission-mini-list">
                @foreach (array_slice($enquiries, 0, 3) as $enquiry)
                    <a class="admission-mini-list__item" href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}"><span class="school-avatar">{{ $enquiry['initials'] }}</span><span><strong>{{ $enquiry['name'] }}</strong><small>{{ $enquiry['class'] }} · {{ $enquiry['source'] }}</small></span><x-ui.badge :status="$enquiry['tone']">{{ $enquiry['status'] }}</x-ui.badge></a>
                @endforeach
            </div>
        </article>
        <article class="module-card">
            <div class="module-card__heading"><div><h2>Next actions</h2><p>Keep the admissions team moving</p></div><span class="admission-action-count">6 due</span></div>
            <div class="admission-action-list"><a href="{{ route('school-admin.admissions.screen', ['screen' => 'approvals']) }}"><span class="quick-action-icon orange">!</span><span><strong>3 applications ready for approval</strong><small>Review verification checklists</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a><a href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}"><span class="quick-action-icon blue"><svg class="icon"><use href="#icon-bell"/></svg></span><span><strong>2 enquiry follow-ups due today</strong><small>Respond before 16:00</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a><a href="{{ route('school-admin.admissions.screen', ['screen' => 'waiting-list']) }}"><span class="quick-action-icon purple"><svg class="icon"><use href="#icon-users"/></svg></span><span><strong>1 family on the waiting list</strong><small>Year 8 has a new opening</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a></div>
        </article>
    </section>
</main>

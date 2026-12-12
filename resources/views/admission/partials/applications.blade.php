<main class="content school-admin-content admission-content figma-listing-page figma-desktop-screen" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><strong>Admissions</strong></div>
    <section class="page-heading admission-page-heading">
        <div><h1>Admissions</h1><p>Manage admissions within your authorized workspace.</p></div>
        <div class="heading-actions"><button class="btn btn-quiet" type="button" data-export-admission>Export</button><a class="btn btn-primary" href="{{ route('school-admin.admissions.create') }}">New record</a></div>
    </section>

    <section class="module-card admission-list-card">
        <div class="module-toolbar figma-filter-bar">
            <label class="listing-search" for="application-search"><span class="sr-only">Search admissions</span><input id="application-search" type="search" placeholder="Search admissions" data-admission-search></label>
            <select class="module-select" data-admission-filter="status" aria-label="Filter by status"><option value="">All statuses</option><option value="under-review">Under review</option><option value="approved">Approved</option><option value="documents-needed">Documents needed</option><option value="rejected">Rejected</option></select>
            <select class="module-select" data-admission-filter="class" aria-label="Filter by class"><option value="">Current period</option>@foreach ($classOptions as $class)<option value="{{ strtolower($class) }}">{{ $class }}</option>@endforeach</select>
            <button class="btn btn-quiet" type="button" data-admission-clear>Clear filters</button>
            <button class="btn btn-primary" type="button" data-admission-apply>Apply</button>
        </div>
        <div class="module-meta"><strong>Admissions overview</strong><span><span data-visible-count>{{ count($applications) }}</span> records shown</span></div>
        <div class="module-table-wrap">
            <table class="data-table module-table admission-table" data-admission-table>
                <thead><tr><th>Name / reference</th><th>Class / group</th><th>Updated</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach ($applications as $application)
                        <tr data-admission-row data-search="{{ strtolower($application['number'].' '.$application['name'].' '.$application['guardian']) }}" data-class="{{ strtolower($application['class']) }}" data-status="{{ strtolower(str_replace(' ', '-', $application['status'])) }}">
                            <td><a class="application-number" href="{{ route('school-admin.admissions.details', ['application' => $application['number']]) }}">{{ $application['name'] }}</a><small class="table-subtext">{{ $application['number'] }}</small></td>
                            <td>{{ $application['class'] ?: 'Current scope' }}</td>
                            <td><span class="muted-text">{{ $application['submitted'] }}</span></td>
                            <td><x-ui.badge :status="$application['tone']">{{ $application['status'] }}</x-ui.badge></td>
                            <td><a class="listing-action" href="{{ route('school-admin.admissions.details', ['application' => $application['number']]) }}">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="listing-empty" data-admission-empty hidden><strong>No applications found</strong><span>Try another search or filter.</span></div>
        </div>
        <div class="admission-pagination"><span>Showing 1&ndash;{{ count($applications) }} of {{ count($applications) }} records</span><div><button class="btn btn-quiet" type="button" disabled>Previous</button><button class="btn btn-quiet" type="button" disabled>Next</button></div></div>
    </section>
    <aside class="figma-scope-notice">Access is scoped to your assigned school, campus and permissions.</aside>
</main>
<section class="figma-mobile-screen" aria-label="Admissions queue">
    <header><a href="{{ route('school-admin.dashboard') }}">SchoolOS</a><button type="button" data-mobile-menu>Menu</button></header>
    <div class="figma-mobile-content"><p class="figma-mobile-crumb">school admin / Mobile</p><h1>Admissions queue</h1><p class="figma-mobile-subtitle">Authorized sample workspace</p><label class="figma-mobile-search"><span class="sr-only">Search records</span><input type="search" placeholder="Search records" data-mobile-record-search></label><div class="figma-mobile-records">@foreach(array_slice($applications, 0, 3) as $application)<article data-mobile-record data-search="{{ strtolower($application['number'].' '.$application['name'].' '.$application['class']) }}"><strong>{{ $application['number'] }} · {{ $application['class'] }}</strong><span>View authorized details</span><a href="{{ route('school-admin.admissions.details', ['application' => $application['number']]) }}">View</a></article>@endforeach</div><a class="figma-mobile-primary" href="{{ count($applications) ? route('school-admin.admissions.details', ['application' => $applications[0]['number']]) : route('school-admin.admissions.index') }}">Review application</a><a class="figma-mobile-reference" href="#main-content">Desktop reference</a></div>
    <nav><a class="is-active" href="{{ route('school-admin.dashboard') }}">Home</a><span>Tasks</span><span>Alerts</span><span>Profile</span></nav>
</section>

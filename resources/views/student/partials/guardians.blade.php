<main class="content school-admin-content student-content figma-listing-page" id="main-content" tabindex="-1">
    <div class="student-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><strong>Guardians</strong></div>
    <section class="page-heading student-page-heading">
        <div><h1>Guardians</h1><p>Manage guardians within your authorized workspace.</p></div>
        <div class="heading-actions"><button class="btn btn-quiet" type="button" data-student-export>Export</button><button class="btn btn-primary" type="button">New record</button></div>
    </section>
    <section class="module-card student-list-card">
        <div class="student-filter-bar figma-filter-bar">
            <label class="listing-search" for="guardian-search"><span class="sr-only">Search guardians</span><input id="guardian-search" type="search" placeholder="Search guardians" data-student-search></label>
            <select class="student-filter-select" data-student-filter="status" aria-label="Filter by status"><option value="">All statuses</option><option value="active">Active</option><option value="pending">Pending</option></select>
            <select class="student-filter-select" data-student-filter="group" aria-label="Filter by period"><option value="">Current period</option></select>
            <button class="btn btn-quiet" type="button" data-student-reset>Clear filters</button><button class="btn btn-primary" type="button" data-student-apply>Apply</button>
        </div>
        <div class="student-list-meta"><strong>Guardians overview</strong><span><span data-student-visible-count>{{ count($guardians) }}</span> records shown</span></div>
        <div class="student-table-wrap">
            <table class="data-table student-table" data-student-table><thead><tr><th>Name / reference</th><th>Class / group</th><th>Updated</th><th>Status</th><th>Action</th></tr></thead><tbody>
                @foreach ($guardians as $guardian)
                    <tr data-student-row data-search="{{ strtolower($guardian['name'].' '.$guardian['reference'].' '.$guardian['students'].' '.$guardian['group']) }}" data-group="" data-status="{{ strtolower($guardian['status']) }}"><td><span class="student-row-link"><span><strong>{{ $guardian['name'] }}</strong><small>{{ $guardian['reference'] }}</small></span></span></td><td title="{{ $guardian['students'] }}">{{ $guardian['group'] }}</td><td>{{ $guardian['updated'] }}</td><td><x-ui.badge :status="$guardian['tone']">{{ $guardian['status'] }}</x-ui.badge></td><td><button class="student-view-link" type="button">View</button></td></tr>
                @endforeach
            </tbody></table>
            <div class="student-empty" data-student-empty @if(count($guardians)) hidden @endif><strong>No guardians found</strong><span>Try another status or search term.</span></div>
        </div>
        <div class="student-list-footer"><span>Showing 1&ndash;<strong data-student-footer-count>{{ count($guardians) }}</strong> of {{ count($guardians) }} records</span><span><button class="btn btn-quiet" type="button" disabled>Previous</button><button class="btn btn-quiet" type="button" disabled>Next</button></span></div>
    </section>
    <aside class="figma-scope-notice">Access is scoped to your assigned school, campus and permissions.</aside>
</main>

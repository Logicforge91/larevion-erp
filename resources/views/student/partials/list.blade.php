<main class="content school-admin-content student-content figma-listing-page figma-desktop-screen" id="main-content" tabindex="-1">
    <div class="student-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><strong>Students</strong></div>
    @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
    <section class="page-heading student-page-heading">
        <div><h1>Students</h1><p>Manage students within your authorized workspace.</p></div>
        <div class="heading-actions"><button class="btn btn-quiet" type="button" data-student-export>Export</button><a class="btn btn-primary" href="{{ route('school-admin.students.create') }}">New record</a></div>
    </section>

    <section class="module-card student-list-card">
        <div class="student-filter-bar figma-filter-bar">
            <label class="listing-search" for="student-search"><span class="sr-only">Search students</span><input id="student-search" type="search" placeholder="Search students" data-student-search></label>
            <select class="student-filter-select" data-student-filter="status" aria-label="Filter by status"><option value="">All statuses</option>@foreach ($statusOptions as $status)<option value="{{ strtolower($status) }}">{{ $status }}</option>@endforeach</select>
            <select class="student-filter-select" data-student-filter="class" aria-label="Filter by class"><option value="">Current period</option>@foreach ($classOptions as $class)<option value="{{ strtolower($class) }}">{{ $class }}</option>@endforeach</select>
            <button class="btn btn-quiet" type="button" data-student-reset>Clear filters</button>
            <button class="btn btn-primary" type="button" data-student-apply>Apply</button>
        </div>
        <div class="student-list-meta"><strong>Students overview</strong><span><span data-student-visible-count>{{ count($students) }}</span> records shown</span></div>
        <div class="student-table-wrap">
            <table class="data-table student-table" data-student-table>
                <thead><tr><th>Name / reference</th><th>Class / group</th><th>Updated</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach ($students as $student)
                        <tr data-student-row data-search="{{ strtolower($student['name'].' '.$student['admission_number'].' '.$student['class']) }}" data-class="{{ strtolower($student['class_name']) }}" data-status="{{ strtolower($student['status']) }}">
                            <td><a class="student-row-link" href="{{ route('school-admin.students.show', ['admissionNumber' => $student['admission_number']]) }}"><span><strong>{{ $student['name'] }}</strong><small>{{ $student['admission_number'] }}</small></span></a></td>
                            <td>{{ $student['class'] ?: 'Current scope' }}</td>
                            <td>{{ $student['updated'] }}</td>
                            <td><x-ui.badge :status="$student['tone']">{{ $student['status'] }}</x-ui.badge></td>
                            <td><a class="student-view-link" href="{{ route('school-admin.students.show', ['admissionNumber' => $student['admission_number']]) }}">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="student-empty" data-student-empty hidden><strong>No students found</strong><span>Try another class, status or search term.</span></div>
        </div>
        <div class="student-list-footer"><span>Showing 1&ndash;<strong data-student-footer-count>{{ count($students) }}</strong> of {{ count($students) }} records</span><span><button class="btn btn-quiet" type="button" disabled>Previous</button><button class="btn btn-quiet" type="button" disabled>Next</button></span></div>
    </section>
    <aside class="figma-scope-notice">Access is scoped to your assigned school, campus and permissions.</aside>
</main>
<section class="figma-mobile-screen" aria-label="Student directory">
    <header><a href="{{ route('school-admin.dashboard') }}">SchoolOS</a><button type="button" data-mobile-menu>Menu</button></header>
    <div class="figma-mobile-content"><p class="figma-mobile-crumb">school admin / Mobile</p><h1>Student directory</h1><p class="figma-mobile-subtitle">Authorized sample workspace</p><label class="figma-mobile-search"><span class="sr-only">Search records</span><input type="search" placeholder="Search records" data-mobile-record-search></label><div class="figma-mobile-records">@foreach(array_slice($students, 0, 3) as $student)<article data-mobile-record data-search="{{ strtolower($student['name'].' '.$student['admission_number'].' '.$student['class']) }}"><strong>{{ $student['name'] }} · {{ $student['class'] }}</strong><span>View authorized details</span><a href="{{ route('school-admin.students.show', ['admissionNumber' => $student['admission_number']]) }}">View</a></article>@endforeach</div><a class="figma-mobile-primary" href="{{ count($students) ? route('school-admin.students.show', ['admissionNumber' => $students[0]['admission_number']]) : route('school-admin.students.index') }}">View student</a><a class="figma-mobile-reference" href="#main-content">Desktop reference</a></div>
    <nav><a class="is-active" href="{{ route('school-admin.dashboard') }}">Home</a><span>Tasks</span><span>Alerts</span><span>Profile</span></nav>
</section>

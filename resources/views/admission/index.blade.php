@extends('layouts.edunexa')

@section('title')
Admissions
@endsection
@section('module-class')
erp-2026 school-admin-portal admission-module
@endsection
@section('content')
@switch($screen)
@case('applications')
<div class="content school-admin-content admission-content figma-listing-page figma-desktop-screen" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><strong>Admissions</strong></div>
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
</div>
<section class="figma-mobile-screen" aria-label="Admissions queue">
    <header><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">EduNexa</a><button type="button" data-mobile-menu>Menu</button></header>
    <div class="figma-mobile-content"><p class="figma-mobile-crumb">{{ $school->name ?: 'School workspace' }} / Mobile</p><h1>Admissions queue</h1><p class="figma-mobile-subtitle">{{ $school->name ?: 'School workspace' }}</p><label class="figma-mobile-search"><span class="sr-only">Search records</span><input type="search" placeholder="Search records" data-mobile-record-search></label><div class="figma-mobile-records">@foreach(array_slice($applications, 0, 3) as $application)<article data-mobile-record data-search="{{ strtolower($application['number'].' '.$application['name'].' '.$application['class']) }}"><strong>{{ $application['number'] }} Â· {{ $application['class'] }}</strong><span>View authorized details</span><a href="{{ route('school-admin.admissions.details', ['application' => $application['number']]) }}">View</a></article>@endforeach</div><a class="figma-mobile-primary" href="{{ count($applications) ? route('school-admin.admissions.details', ['application' => $applications[0]['number']]) : route('school-admin.admissions.index') }}">Review application</a><a class="figma-mobile-reference" href="#main-content">Desktop reference</a></div>
    <nav><a class="is-active" href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Home</a><span>Tasks</span><span>Alerts</span><span>Profile</span></nav>
</section>
@break
@case('approvals')
<div class="content school-admin-content admission-content" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.admissions.index') }}">Admission</a><span>/</span><strong>Approvals</strong></div>
    @if (session('status'))
        <div class="vendor-success-notice" role="status">{{ session('status') }}</div>
    @endif
    <section class="page-heading admission-page-heading"><div><div class="eyebrow"><i></i> Admission management</div><h1>Admission approval</h1><p>Verify each application before confirming a place for the student.</p></div><div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.admissions.screen', ['screen' => 'applications']) }}">Back to applications</a></div></section>

    <section class="admission-approval-layout"><div class="module-card admission-approval-list"><div class="module-card__heading"><div><h2>Pending approval</h2><p>{{ count($approvalRequests) }} applications need a decision</p></div><span class="admission-action-count">{{ count($approvalRequests) }} pending</span></div><div class="approval-request-list">
        @foreach ($approvalRequests as $request)
            <a class="approval-request {{ $loop->first ? 'is-selected' : '' }}" href="{{ route('school-admin.admissions.details', ['application' => $request['number']]) }}"><span class="school-avatar">{{ strtoupper(substr($request['name'], 0, 1).substr(strstr($request['name'], ' '), 1, 1)) }}</span><span><strong>{{ $request['name'] }}</strong><small>{{ $request['number'] }} Â· {{ $request['class'] }}</small></span><span><x-ui.badge :status="$request['tone']">{{ $request['status'] }}</x-ui.badge><small>{{ $request['submitted'] }}</small></span></a>
        @endforeach
    </div></div>
    @if (filled($approvalRequests)) @php($selectedApproval = $approvalRequests[0])<div class="module-card admission-checklist-card"><div class="module-card__heading"><div><p class="eyebrow">{{ $selectedApproval['number'] }}</p><h2>Verification checklist</h2><p>Review {{ $selectedApproval['name'] }}â€™s application before making a decision.</p></div><x-ui.badge :status="$selectedApproval['tone']">{{ $selectedApproval['status'] }}</x-ui.badge></div><div class="approval-profile"><span class="school-avatar school-avatar--large">{{ $selectedApproval['initials'] ?? 'â€”' }}</span><div><strong>{{ $selectedApproval['name'] }}</strong><span>{{ $selectedApproval['class'] }} Â· {{ $academicYear }} intake</span><small>Submitted {{ $selectedApproval['submitted'] }}</small></div></div><div class="verification-list"><label><input type="checkbox"><span><strong>Student details verified</strong><small>Confirm personal information against submitted documents.</small></span><b class="is-pending">Pending</b></label><label><input type="checkbox"><span><strong>Guardian contact verified</strong><small>Confirm phone and email with the family.</small></span><b class="is-pending">Pending</b></label><label><input type="checkbox"><span><strong>Academic placement reviewed</strong><small>Confirm the requested class has available capacity.</small></span><b class="is-pending">Pending</b></label><label><input type="checkbox"><span><strong>Documents complete</strong><small>{{ $selectedApproval['documents'] }} attached to this application.</small></span><b class="is-pending">Pending</b></label></div><div class="approval-decision"><form method="POST" action="{{ route('school-admin.admissions.approve', ['application' => $selectedApproval['number']]) }}"><label class="ui-field"><span class="ui-field__label">Decision note</span><textarea class="ui-field__input" name="reason" rows="3" placeholder="Add a note for the family and admissions team" required></textarea></label>@csrf<div><button class="ui-button ui-button--outline" type="submit" formaction="{{ route('school-admin.admissions.reject', ['application' => $selectedApproval['number']]) }}">Reject application</button><button class="ui-button ui-button--primary" type="submit">Approve application</button></div></form></div></div>@else<div class="module-card admission-checklist-card listing-empty"><strong>No applications pending approval</strong><span>Submitted applications will appear here for verification.</span></div>@endif</section>
</div>
@break
@case('create-enquiry')
<div class="content school-admin-content admission-content" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.admissions.index') }}">Admission</a><span>/</span><a href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}">Enquiries</a><span>/</span><strong>Create enquiry</strong></div>
    <section class="page-heading admission-page-heading"><div><div class="eyebrow"><i></i> Admission management</div><h1>Create enquiry</h1><p>Capture the familyâ€™s first conversation and schedule the next follow-up.</p></div></section>
    <form class="module-card admission-form-card admission-enquiry-form" method="POST" action="{{ route('school-admin.admissions.enquiries.store') }}">
        @csrf
        @if ($errors->any())
            <div class="vendor-error-notice" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="admission-form-heading"><h2>Enquiry details</h2><p>Keep contact details clear so the admissions team can follow up quickly.</p></div>
        <div class="admission-field-grid">
            <label class="admission-field"><span class="admission-field__label">Student first name <sup>*</sup></span><input class="admission-field__input" type="text" name="first_name" value="{{ old('first_name') }}" placeholder="Enter first name" required></label>
            <label class="admission-field"><span class="admission-field__label">Student last name</span><input class="admission-field__input" type="text" name="last_name" value="{{ old('last_name') }}" placeholder="Enter last name"></label>
            <label class="admission-field"><span class="admission-field__label">Guardian contact <sup>*</sup></span><input class="admission-field__input" type="text" name="guardian_contact" value="{{ old('guardian_contact') }}" placeholder="Phone or email" required></label>
            <label class="admission-field"><span class="admission-field__label">Preferred class <sup>*</sup></span><input class="admission-field__input" type="text" name="class_name" value="{{ old('class_name') }}" list="admission-class-options" placeholder="Select or enter class" required><datalist id="admission-class-options">@foreach ($classOptions as $class)<option value="{{ $class }}">@endforeach</datalist></label>
            <label class="admission-field"><span class="admission-field__label">Enquiry source <sup>*</sup></span><select class="admission-field__input" name="source" required><option value="">Select source</option><option value="Website" @selected(old('source') === 'Website')>Website</option><option value="Referral" @selected(old('source') === 'Referral')>Referral</option><option value="Open day" @selected(old('source') === 'Open day')>Open day</option><option value="Marketplace" @selected(old('source') === 'Marketplace')>Marketplace</option><option value="Phone call" @selected(old('source') === 'Phone call')>Phone call</option></select></label>
            <label class="admission-field"><span class="admission-field__label">Follow-up date</span><input class="admission-field__input" type="date" name="follow_up_at" value="{{ old('follow_up_at') }}"></label>
            <label class="admission-field admission-field--wide"><span class="admission-field__label">Notes</span><textarea class="admission-field__input" name="notes" rows="5" placeholder="Add context from the conversation">{{ old('notes') }}</textarea></label>
        </div>
        <div class="module-form-actions"><span>New enquiry Â· All required fields marked *</span><a class="ui-button ui-button--quiet" href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}">Cancel</a><button class="ui-button ui-button--primary" type="submit">Save enquiry</button></div>
    </form>
</div>
@break
@case('create')
<div class="content school-admin-content admission-content" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.admissions.index') }}">Admission</a><span>/</span><strong>New application</strong></div>
    <section class="page-heading admission-page-heading"><div><div class="eyebrow"><i></i> Admission registration</div><h1>Create application</h1><p>Complete the application in five steps. You can save a draft and return to it later.</p></div><div class="heading-actions"><span class="admission-config-note"><svg class="icon icon-sm"><use href="#icon-settings"/></svg> School-configured form</span></div></section>

    <form class="module-card admission-form-card" method="POST" action="{{ route('school-admin.admissions.applications.store') }}" enctype="multipart/form-data" data-admission-wizard novalidate>
        @csrf
        @if ($errors->any())
            <div class="vendor-error-notice" role="alert">Please correct the application fields and try again.</div>
        @endif
        <div class="admission-form-card__top"><div><h2>Student personal information</h2><p>Fields marked with <strong>*</strong> are required. Your school can show, hide and require fields from Settings.</p></div><span class="admission-draft-status" data-draft-status>Draft not saved</span></div>
        <div class="admission-stepper" role="tablist" aria-label="Application steps">
            @foreach ($formSections as $index => $section)
                <button class="admission-step {{ $index === 0 ? 'is-current' : '' }}" type="button" role="tab" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" data-admission-step="{{ $index }}"><span>{{ $index + 1 }}</span><strong>{{ $section['label'] }}</strong><small>{{ $section['description'] }}</small></button>
            @endforeach
        </div>

        @foreach ($formSections as $index => $section)
            <section class="admission-form-step {{ $index === 0 ? 'is-active' : '' }}" data-admission-step-panel="{{ $index }}" role="tabpanel" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                <div class="admission-form-heading"><p class="eyebrow">Step {{ $index + 1 }} of {{ count($formSections) }}</p><h2>{{ $section['label'] }} information</h2><p>{{ $section['description'] }}</p></div>
                @if ($section['key'] === 'review')
                    <div class="admission-review-banner"><span class="admission-review-banner__icon"><svg class="icon"><use href="#icon-check"/></svg></span><div><strong>Ready to review</strong><p>Check the details below. You can go back to any step before saving the application.</p></div></div>
                    <div class="admission-review-grid"><div><span>Applicant</span><strong data-review-value="first_name,last_name">Not provided</strong></div><div><span>Preferred class</span><strong data-review-value="class">Not provided</strong></div><div><span>Date of birth</span><strong data-review-value="date_of_birth">Not provided</strong></div><div><span>Guardian</span><strong data-review-value="guardian_name">Not provided</strong></div><div><span>Guardian phone</span><strong data-review-value="guardian_phone">Not provided</strong></div><div><span>Documents</span><strong data-review-files>0 files attached</strong></div></div><label class="admission-consent"><input type="checkbox" required><span>I confirm that the information provided is accurate and the school may verify the submitted documents.</span></label>
                @else
                    <div class="admission-field-grid">
                        @foreach ($section['fields'] as $field)
                            @if ($field['visible'])
                                <label class="admission-field {{ ($field['wide'] ?? false) ? 'admission-field--wide' : '' }} {{ $field['type'] === 'file' ? 'admission-field--file' : '' }}">
                                    <span class="admission-field__label">{{ $field['label'] }} @if ($field['required'])<sup>*</sup>@elseif ($field['optional'] ?? false)<em>(optional)</em>@endif</span>
                                    @if ($field['type'] === 'select')
                                        <select class="admission-field__input" name="{{ $field['name'] }}" {{ $field['required'] ? 'required' : '' }} data-admission-value="{{ $field['name'] }}"><option value="">{{ $field['placeholder'] }}</option>@foreach ($field['options'] as $option)<option>{{ $option }}</option>@endforeach</select>
                                    @elseif ($field['type'] === 'textarea')
                                        <textarea class="admission-field__input" name="{{ $field['name'] }}" rows="4" placeholder="{{ $field['placeholder'] }}" {{ $field['required'] ? 'required' : '' }} data-admission-value="{{ $field['name'] }}"></textarea>
                                    @elseif ($field['type'] === 'file')
                                        <span class="admission-file-drop" data-file-drop><input type="file" name="{{ $field['name'] }}" accept="{{ $field['accept'] }}" {{ $field['required'] ? 'required' : '' }} data-admission-file><span class="admission-file-drop__icon"><svg class="icon"><use href="#icon-upload"/></svg></span><strong>Upload {{ strtolower($field['label']) }}</strong><small>{{ $field['accept'] }} Â· 5 MB max</small><em data-file-name>Choose file or drag and drop</em></span>
                                    @else
                                        <input class="admission-field__input" type="{{ $field['type'] }}" name="{{ $field['name'] }}" placeholder="{{ $field['placeholder'] ?? '' }}" {{ $field['required'] ? 'required' : '' }} data-admission-value="{{ $field['name'] }}">
                                    @endif
                                </label>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach

        <div class="module-form-actions admission-form-actions"><span data-step-status>Step 1 of {{ count($formSections) }} Â· Personal information</span><a class="ui-button ui-button--quiet" href="{{ route('school-admin.admissions.index') }}">Cancel</a><button class="ui-button ui-button--outline" type="button" data-step-back disabled>Back</button><button class="ui-button ui-button--outline" type="submit" name="_action" value="draft" data-save-draft>Save draft</button><button class="ui-button ui-button--primary" type="button" data-step-next>Save &amp; continue</button></div>
    </form>
</div>
@break
@case('dashboard')
<div class="content school-admin-content admission-content dashboard-overview" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><strong>Admission</strong></div>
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
            <div class="module-card__heading"><div><h2>Admission pipeline</h2><p>Current academic year Â· {{ $academicYear }}</p></div><a class="inline-link" href="{{ route('school-admin.admissions.screen', ['screen' => 'applications']) }}">View applications</a></div>
            <div class="admission-pipeline">@foreach ($pipeline as $stage)<div><span class="admission-pipeline__icon {{ $stage['tone'] }}"><svg class="icon"><use href="#icon-{{ $stage['icon'] }}"/></svg></span><strong>{{ $stage['value'] }}</strong><small>{{ $stage['label'] }}</small><em>Live records</em></div>@endforeach</div>
            <div class="admission-funnel">@foreach ($pipeline as $stage)<div><span></span><small>{{ $stage['label'] }}</small></div>@endforeach</div>
        </article>
        <article class="module-card admission-vacancy-card">
            <div class="module-card__heading"><div><h2>Vacancies by class</h2><p>Places available for new admissions</p></div><a class="inline-link" href="{{ route('school-admin.admissions.screen', ['screen' => 'waiting-list']) }}">Waiting list</a></div>
            <div class="admission-vacancy-list">
                @foreach ($vacancies as $vacancy)
                    <div class="admission-vacancy-row"><div class="admission-vacancy-row__title"><span><strong>{{ $vacancy['class'] }}</strong><small>{{ $vacancy['section'] }} sections</small></span><b>{{ $vacancy['available'] }} open</b></div><div class="admission-vacancy-bar"><span class="{{ $vacancy['tone'] }}"></span></div><small class="admission-vacancy-meta">{{ $vacancy['enrolled'] }} enrolled of {{ $vacancy['capacity'] }} seats</small></div>
                @endforeach
            </div>
        </article>
    </section>

    <section class="admission-dashboard-grid admission-dashboard-grid--lower">
        <article class="module-card">
            <div class="module-card__heading"><div><h2>Recent enquiries</h2><p>Follow-up activity from prospective families</p></div><a class="inline-link" href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}">View all</a></div>
            <div class="admission-mini-list">
                @foreach (array_slice($enquiries, 0, 3) as $enquiry)
                    <a class="admission-mini-list__item" href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}"><span class="school-avatar">{{ $enquiry['initials'] }}</span><span><strong>{{ $enquiry['name'] }}</strong><small>{{ $enquiry['class'] }} Â· {{ $enquiry['source'] }}</small></span><x-ui.badge :status="$enquiry['tone']">{{ $enquiry['status'] }}</x-ui.badge></a>
                @endforeach
                @if (blank($enquiries))<div class="listing-empty"><strong>No enquiries recorded</strong><span>New enquiries will appear here.</span></div>@endif
            </div>
        </article>
        <article class="module-card">
            <div class="module-card__heading"><div><h2>Next actions</h2><p>Open items from admissions records</p></div><span class="admission-action-count">{{ count($approvalRequests) }} due</span></div>
            <div class="admission-action-list">@if (filled($approvalRequests))<a href="{{ route('school-admin.admissions.screen', ['screen' => 'approvals']) }}"><span class="quick-action-icon orange">!</span><span><strong>{{ count($approvalRequests) }} applications ready for approval</strong><small>Review verification checklists</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a>@endif @if (filled($enquiries))<a href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}"><span class="quick-action-icon blue"><svg class="icon"><use href="#icon-bell"/></svg></span><span><strong>{{ count($enquiries) }} enquiries recorded</strong><small>Review the enquiry queue</small></span><svg class="icon icon-sm"><use href="#icon-chevron-right"/></svg></a>@endif @if (blank($approvalRequests) && blank($enquiries))<div class="listing-empty"><strong>No pending actions</strong><span>Admission actions will appear as records are added.</span></div>@endif</div>
        </article>
    </section>
</div>
@break
@case('details')
<div class="content school-admin-content admission-content figma-desktop-screen" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.admissions.index') }}">Admission</a><span>/</span><a href="{{ route('school-admin.admissions.screen', ['screen' => 'applications']) }}">Applications</a><span>/</span><strong>{{ $application['number'] }}</strong></div>
    @if (session('status'))
        <div class="vendor-success-notice" role="status">{{ session('status') }}</div>
    @endif
    <section class="page-heading admission-page-heading"><div><div class="eyebrow"><i></i> Application details</div><h1>{{ $application['name'] }}</h1><p>{{ $application['number'] }} Â· {{ $application['class'] }} Â· Submitted {{ $application['submitted_at'] }}</p></div><div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.admissions.screen', ['screen' => 'applications']) }}">Back to applications</a><a class="btn btn-primary" href="{{ route('school-admin.admissions.screen', ['screen' => 'approvals']) }}">Open approval</a></div></section>

    <section class="module-card admission-detail-card"><div class="detail-profile admission-detail-profile"><span class="school-avatar school-avatar--large">{{ $application['initials'] }}</span><div><h2>{{ $application['name'] }}</h2><p>{{ $application['number'] }} Â· {{ $application['class'] }} Section {{ $application['section'] }}</p><x-ui.badge :status="$application['tone']">{{ $application['status'] }}</x-ui.badge></div><div class="detail-profile__stats"><div><strong>{{ $application['payment'] }}</strong><span>Application fee</span></div><div><strong>{{ count($application['documents']) }}</strong><span>Documents</span></div><div><strong>{{ $application['submitted_at'] }}</strong><span>Submitted</span></div></div></div><div class="module-tabs" role="tablist"><button class="is-active" type="button" data-admission-tab="overview">Overview</button><button type="button" data-admission-tab="documents">Documents</button><button type="button" data-admission-tab="payment">Payment</button><button type="button" data-admission-tab="timeline">Approval timeline</button></div>
        <div class="detail-tab-panel is-active" data-admission-tab-panel="overview"><div class="detail-grid admission-detail-grid"><div class="info-block"><span>Date of birth</span><strong>{{ $application['date_of_birth'] }}</strong></div><div class="info-block"><span>Gender</span><strong>{{ $application['gender'] }}</strong></div><div class="info-block"><span>Admission date</span><strong>{{ $application['admission_date'] }}</strong></div><div class="info-block"><span>Preferred section</span><strong>Section {{ $application['section'] }}</strong></div><div class="info-block"><span>Guardian</span><strong>{{ $application['guardian'] }}</strong></div><div class="info-block"><span>Relationship</span><strong>{{ $application['relationship'] }}</strong></div><div class="info-block"><span>Phone</span><strong>{{ $application['phone'] }}</strong></div><div class="info-block"><span>Email</span><strong>{{ $application['email'] }}</strong></div></div></div>
        <div class="detail-tab-panel" data-admission-tab-panel="documents"><div class="document-list">@forelse ($application['documents'] as $document)<div><span class="document-list__icon {{ $document['tone'] }}"><svg class="icon"><use href="#icon-report"/></svg></span><span><strong>{{ $document['label'] }}</strong><small>Uploaded document</small></span><x-ui.badge :status="$document['tone']">{{ $document['status'] }}</x-ui.badge><button class="listing-action" type="button">Preview</button></div>@empty<div class="listing-empty"><strong>No documents uploaded</strong><span>Documents will appear after the applicant uploads them.</span></div>@endforelse</div></div>
        <div class="detail-tab-panel" data-admission-tab-panel="payment"><div class="payment-summary"><div><span>Payment status</span><strong>{{ $application['payment'] }}</strong><small>{{ $application['payment_method'] }} Â· {{ $application['payment_reference'] }}</small></div><a class="ui-button ui-button--outline" href="{{ route('school-admin.admissions.receipt', ['application' => $application['number']]) }}">View receipt</a></div></div>
        <div class="detail-tab-panel" data-admission-tab-panel="timeline"><div class="admission-timeline">@forelse ($application['timeline'] as $event)<div><span class="admission-timeline__marker"><svg class="icon"><use href="#icon-check"/></svg></span><span><strong>{{ $event['title'] }}</strong><small>{{ $event['date'] }}</small><p>{{ $event['copy'] }}</p></span></div>@empty<div class="listing-empty"><strong>No timeline events</strong><span>Application activity will appear here.</span></div>@endforelse</div></div>
    </section>
</div>
<section class="figma-mobile-screen" aria-label="Admission review">
    <header><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">EduNexa</a><button type="button" data-mobile-menu>Menu</button></header>
    <div class="figma-mobile-content"><p class="figma-mobile-crumb">{{ $school->name ?: 'School workspace' }} / Mobile</p><h1>Admission review</h1><p class="figma-mobile-subtitle">{{ $school->name ?: 'School workspace' }}</p><div class="figma-mobile-details"><strong>Student Â· {{ $application['number'] }}</strong><strong>Grade Â· {{ $application['class'] }}{{ $application['section'] }}</strong><strong>Guardian Â· {{ filled($application['guardian']) ? 'Verified' : 'Pending' }}</strong><strong>Documents Â· {{ count($application['documents']) ? 'Reviewed' : 'Pending' }}</strong></div><a class="figma-mobile-primary" href="{{ route('school-admin.admissions.screen', ['screen' => 'approvals']) }}">Confirm enrollment</a><a class="figma-mobile-reference" href="#main-content">Desktop reference</a></div>
    <nav><a class="is-active" href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Home</a><span>Tasks</span><span>Alerts</span><span>Profile</span></nav>
</section>
@break
@case('enquiries')
<div class="content school-admin-content admission-content" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.admissions.index') }}">Admission</a><span>/</span><strong>Enquiries</strong></div>
    <section class="page-heading admission-page-heading"><div><div class="eyebrow"><i></i> Admission management</div><h1>Enquiry list</h1><p>Capture every prospective family and keep follow-ups visible to the whole admissions team.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-export-admission>Export</button><a class="btn btn-primary" href="{{ route('school-admin.admissions.enquiries.create') }}"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Create enquiry</a></div></section>

    @if (session('status'))
        <div class="vendor-success-notice" role="status">{{ session('status') }}</div>
    @endif

    <section class="module-card admission-list-card">
        <div class="module-toolbar"><label class="listing-search" for="enquiry-search"><svg class="ui-icon" aria-hidden="true"><use href="#icon-search"/></svg><input id="enquiry-search" type="search" placeholder="Search name, phone or email" data-admission-search><kbd>/</kbd></label><div class="module-toolbar__actions"><select class="module-select" data-admission-filter="class"><option value="">All classes</option>@foreach ($classOptions as $class)<option>{{ $class }}</option>@endforeach</select><select class="module-select" data-admission-filter="status"><option value="">All follow-up statuses</option><option value="new">New</option><option value="contacted">Contacted</option><option value="qualified">Qualified</option><option value="follow-up-due">Follow-up due</option></select><button class="ui-button ui-button--outline" type="button" data-columns-toggle>Columns</button></div></div>
        <div class="module-meta"><strong><span data-visible-count>{{ count($enquiries) }}</span> enquiries</strong><span>Last updated a few seconds ago</span></div>
        <div class="module-table-wrap"><table class="data-table module-table admission-table" data-admission-table><thead><tr><th>Prospective student</th><th>Contact</th><th>Preferred class</th><th>Source</th><th>Follow-up</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            @foreach ($enquiries as $enquiry)
                <tr data-admission-row data-search="{{ strtolower($enquiry['name'].' '.$enquiry['contact'].' '.$enquiry['class'].' '.$enquiry['source']) }}" data-class="{{ strtolower($enquiry['class']) }}" data-status="{{ strtolower(str_replace(' ', '-', $enquiry['status'])) }}"><td><div class="listing-school-cell"><span class="school-avatar">{{ $enquiry['initials'] }}</span><span><strong>{{ $enquiry['name'] }}</strong><small>Enquiry received via {{ $enquiry['source'] }}</small></span></div></td><td>{{ $enquiry['contact'] }}</td><td>{{ $enquiry['class'] }}</td><td>{{ $enquiry['source'] }}</td><td><span class="muted-text">{{ $enquiry['follow_up'] }}</span></td><td><x-ui.badge :status="$enquiry['tone']">{{ $enquiry['status'] }}</x-ui.badge></td><td><div class="listing-row-actions"><button class="listing-action" type="button" data-view-enquiry>View</button><a class="listing-action" href="{{ route('school-admin.admissions.enquiries.create') }}">Edit</a></div></td></tr>
            @endforeach
        </tbody></table><div class="listing-empty" data-admission-empty hidden><strong>No enquiries found</strong><span>Try another search or filter.</span></div></div>
        <div class="admission-pagination"><span>Showing {{ count($enquiries) }} of {{ count($enquiries) }} enquiries</span><div><button class="ui-page-button" type="button" disabled>â€¹</button><button class="ui-page-button is-current" type="button">1</button><button class="ui-page-button" type="button" disabled>â€º</button></div></div>
    </section>
</div>
@break
@case('receipt')
<div class="content school-admin-content admission-content" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.admissions.index') }}">Admission</a><span>/</span><a href="{{ route('school-admin.admissions.screen', ['screen' => 'applications']) }}">Applications</a><span>/</span><strong>Receipt</strong></div>
    <section class="page-heading admission-page-heading"><div><div class="eyebrow"><i></i> Admission receipt</div><h1>Application receipt</h1><p>Printable payment confirmation for {{ $application['name'] }}.</p></div><div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.admissions.details', ['application' => $application['number']]) }}">Back to application</a><button class="btn btn-primary" type="button" data-print-receipt><svg class="icon icon-sm"><use href="#icon-download"/></svg> Print / download</button></div></section>
    <section class="admission-receipt-wrap"><article class="admission-receipt" id="admissionReceipt"><div class="admission-receipt__header"><div class="admission-receipt__brand"><span class="brand-mark"><svg class="icon"><use href="#icon-school"/></svg></span><span><strong>{{ $school->name }}</strong><small>Admissions office</small></span></div><div><span>Receipt number</span><strong>{{ $application['receipt_number'] }}</strong><small>{{ $application['submitted_at'] }}</small></div></div><div class="admission-receipt__status"><span>Payment status</span><x-ui.badge :status="$application['tone']">{{ $application['payment'] }}</x-ui.badge></div><div class="admission-receipt__grid"><div><span>Applicant</span><strong>{{ $application['name'] }}</strong><small>{{ $application['number'] }}</small></div><div><span>Guardian</span><strong>{{ $application['guardian'] }}</strong><small>{{ $application['phone'] }}</small></div><div><span>Class</span><strong>{{ $application['class'] }} Â· Section {{ $application['section'] }}</strong><small>Academic year configured for the school</small></div><div><span>Payment method</span><strong>{{ $application['payment_method'] }}</strong><small>Reference {{ $application['payment_reference'] }}</small></div></div><div class="admission-receipt__line-items"><div><span>Description</span><span>Amount</span></div><div><strong>Application fee</strong><strong>{{ $application['payment_amount'] }}</strong></div><div class="admission-receipt__total"><strong>Total recorded</strong><strong>{{ $application['payment_amount'] }}</strong></div></div><div class="admission-receipt__footer"><span>This receipt was generated by {{ config('app.name', 'EduNexa') }} for {{ $school->name }}.</span><span>{{ $school->email ?: 'School contact not configured' }} Â· {{ $school->phone ?: 'Phone not configured' }}</span></div></article></section>
</div>
@break
@case('waiting-list')
<div class="content school-admin-content admission-content" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.admissions.index') }}">Admission</a><span>/</span><strong>Waiting list</strong></div>
    <section class="page-heading admission-page-heading"><div><div class="eyebrow"><i></i> Admission management</div><h1>Waiting list</h1><p>Prioritise families when places become available for each class.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-export-admission>Export list</button><a class="btn btn-primary" href="{{ route('school-admin.admissions.enquiries.create') }}"><svg class="icon icon-sm"><use href="#icon-plus"/></svg> Add to waiting list</a></div></section>

    <section class="module-card admission-list-card"><div class="module-toolbar"><label class="listing-search" for="waiting-search"><svg class="ui-icon" aria-hidden="true"><use href="#icon-search"/></svg><input id="waiting-search" type="search" placeholder="Search student or class" data-admission-search><kbd>/</kbd></label><div class="module-toolbar__actions"><select class="module-select"><option>All classes</option>@foreach ($classOptions as $class)<option>{{ $class }}</option>@endforeach</select><select class="module-select"><option>Sort by priority</option><option>Newest first</option><option>Highest score</option></select></div></div><div class="module-meta"><strong><span data-visible-count>{{ count($waitingList) }}</span> families waiting</strong><span>Priority is reviewed by the admissions committee</span></div><div class="module-table-wrap"><table class="data-table module-table admission-table" data-admission-table><thead><tr><th>Priority</th><th>Student</th><th>Preferred class</th><th>Assessment score</th><th>Added</th><th>Availability</th><th>Action</th></tr></thead><tbody>
        @foreach ($waitingList as $item)
            <tr data-admission-row data-search="{{ strtolower($item['name'].' '.$item['class']) }}"><td><span class="priority-number">{{ $item['priority'] }}</span></td><td><div class="listing-school-cell"><span class="school-avatar">{{ $item['initials'] }}</span><strong>{{ $item['name'] }}</strong></div></td><td>{{ $item['class'] }}</td><td><strong>{{ $item['score'] }}</strong></td><td><span class="muted-text">{{ $item['added'] }}</span></td><td><x-ui.badge :status="$item['tone']">{{ $item['availability'] }}</x-ui.badge></td><td><button class="listing-action" type="button" data-view-waiting>View profile</button></td></tr>
        @endforeach
    </tbody></table><div class="listing-empty" data-admission-empty hidden><strong>No families found</strong><span>Try another search term.</span></div></div></section>
</div>
@break
@endswitch
<script>
    (() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        const filterCards = document.querySelectorAll('.admission-list-card');
        filterCards.forEach((card) => {
            const search = card.querySelector('[data-admission-search]');
            const filters = [...card.querySelectorAll('[data-admission-filter]')];
            const rows = [...card.querySelectorAll('[data-admission-row]')];
            const empty = card.querySelector('[data-admission-empty]');
            const count = card.querySelector('[data-visible-count]');
            const applyFilters = () => {
                const query = (search?.value || '').trim().toLowerCase();
                let visible = 0;
                rows.forEach((row) => {
                    const matchesSearch = !query || row.dataset.search.includes(query);
                    const matchesFilters = filters.every((filter) => !filter.value || row.dataset[filter.dataset.admissionFilter] === filter.value.toLowerCase());
                    const show = matchesSearch && matchesFilters;
                    row.hidden = !show;
                    if (show) visible += 1;
                });
                if (count) count.textContent = visible;
                if (empty) empty.hidden = visible !== 0;
            };
            search?.addEventListener('input', applyFilters);
            filters.forEach((filter) => filter.addEventListener('change', applyFilters));
            card.querySelector('[data-admission-apply]')?.addEventListener('click', applyFilters);
            card.querySelector('[data-admission-clear]')?.addEventListener('click', () => {
                if (search) search.value = '';
                filters.forEach((filter) => { filter.value = ''; });
                applyFilters();
            });
        });

        document.querySelectorAll('[data-export-admission]').forEach((button) => button.addEventListener('click', () => {
            const table = document.querySelector('[data-admission-table]');
            if (!table) return;
            const rows = [...table.querySelectorAll('tr:not([hidden])')].map((row) => [...row.querySelectorAll('th, td')].slice(0, -1).map((cell) => `"${cell.innerText.replaceAll('"', '""').replaceAll('\n', ' ')}"`).join(','));
            const blob = new Blob([rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'admission-export.csv';
            link.click();
            URL.revokeObjectURL(link.href);
            toast('Admission data exported', 'success');
        }));

        const wizard = document.querySelector('[data-admission-wizard]');
        if (wizard) {
            const steps = [...wizard.querySelectorAll('[data-admission-step]')];
            const panels = [...wizard.querySelectorAll('[data-admission-step-panel]')];
            const status = wizard.querySelector('[data-step-status]');
            const draftStatus = wizard.querySelector('[data-draft-status]');
            const back = wizard.querySelector('[data-step-back]');
            const next = wizard.querySelector('[data-step-next]');
            let current = 0;

            const refreshReview = () => wizard.querySelectorAll('[data-review-value]').forEach((node) => {
                const values = node.dataset.reviewValue.split(',').map((name) => wizard.querySelector(`[name="${name}"]`)?.value || '').filter(Boolean);
                node.textContent = values.length ? values.join(' ') : 'Not provided';
            });

            const update = () => {
                steps.forEach((step, index) => {
                    step.classList.toggle('is-current', index === current);
                    step.classList.toggle('is-complete', index < current);
                    step.setAttribute('aria-selected', index === current ? 'true' : 'false');
                });
                panels.forEach((panel, index) => {
                    panel.classList.toggle('is-active', index === current);
                    panel.setAttribute('aria-hidden', index === current ? 'false' : 'true');
                });
                const label = steps[current]?.querySelector('strong')?.textContent || '';
                if (status) status.textContent = `Step ${current + 1} of ${steps.length} Â· ${label} information`;
                if (back) back.disabled = current === 0;
                if (next) {
                    const isFinalStep = current === steps.length - 1;
                    next.textContent = isFinalStep ? 'Submit application' : 'Save & continue';
                    next.type = isFinalStep ? 'submit' : 'button';
                    if (isFinalStep) {
                        next.name = '_action';
                        next.value = 'submit';
                    } else {
                        next.removeAttribute('name');
                        next.removeAttribute('value');
                    }
                }
                refreshReview();
            };

            const isValid = () => {
                const required = [...panels[current].querySelectorAll('[required]')];
                const invalid = required.find((field) => !field.checkValidity());
                if (invalid) { invalid.reportValidity(); return false; }
                return true;
            };

            steps.forEach((step, index) => step.addEventListener('click', () => { if (index <= current) { current = index; update(); } }));
            wizard.querySelectorAll('[data-admission-value]').forEach((field) => field.addEventListener('input', refreshReview));
            wizard.querySelectorAll('[data-admission-file]').forEach((input) => input.addEventListener('change', () => {
                const drop = input.closest('[data-file-drop]');
                const label = drop?.querySelector('[data-file-name]');
                if (input.files[0]) { drop.classList.add('has-file'); label.textContent = input.files[0].name; }
                const files = wizard.querySelectorAll('[data-admission-file]').length - [...wizard.querySelectorAll('[data-admission-file]')].filter((item) => !item.files.length).length;
                const reviewFiles = wizard.querySelector('[data-review-files]');
                if (reviewFiles) reviewFiles.textContent = `${files} file${files === 1 ? '' : 's'} attached`;
            }));
            back?.addEventListener('click', () => { if (current > 0) { current -= 1; update(); } });
            next?.addEventListener('click', (event) => {
                if (!isValid()) {
                    event.preventDefault();
                    return;
                }
                if (current < panels.length - 1) { current += 1; update(); }
            });
            update();
        }

        document.querySelectorAll('[data-admission-tab]').forEach((button) => button.addEventListener('click', () => {
            const key = button.dataset.admissionTab;
            document.querySelectorAll('[data-admission-tab]').forEach((item) => item.classList.toggle('is-active', item === button));
            document.querySelectorAll('[data-admission-tab-panel]').forEach((panel) => panel.classList.toggle('is-active', panel.dataset.admissionTabPanel === key));
        }));

        document.querySelector('[data-print-receipt]')?.addEventListener('click', () => window.print());
    })();
</script>
@endsection

@extends('layouts.edunexa')

@section('title')
{{ $screenConfig['title'] }}
@endsection
@section('module-class')
erp-2026 school-admin-portal operations-module operations-module--{{ $module }}
@endsection
@section('content')
@switch($module)
@case('settings')
<div id="main-content" class="content operations-content operations-content--settings">
    <div class="operations-page operations-settings-center" data-settings-center data-settings-screen="{{ $screen }}">
        <div class="operations-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><strong>Settings</strong></div>
        @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="vendor-error-notice" role="alert">{{ $errors->first() }}</div>@endif
        <section class="operations-page-heading"><div><span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-settings"/></svg>School administration</span><h1>{{ $screen === 'profile' ? 'Settings' : $screenConfig['title'] }}</h1><p>Configure preferences, access controls, integrations and data policies for {{ $school->name }}.</p></div>@if($genericCrud)<a class="ui-button ui-button--primary" href="#create-workspace-record">Add record</a>@elseif($screen === 'users')<a class="ui-button ui-button--primary" href="#create-school-user">Add user</a>@else<button class="ui-button ui-button--primary" type="button" data-settings-save>Save changes</button>@endif</section>
        <section class="operations-stat-grid" aria-label="Settings summary">@foreach ($stats as $stat)<article class="operations-stat-card"><div class="operations-stat-card__top"><span class="operations-stat-icon operations-stat-icon--{{ $stat['tone'] }}"><svg class="icon"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span class="operations-stat-live">Live</span></div><strong>{{ $stat['value'] }}</strong><span>{{ $stat['label'] }}</span><small>{{ $stat['hint'] }}</small></article>@endforeach</section>
        @if ($genericCrud)
            <section class="module-card operations-form-card" id="create-workspace-record">
    <div class="module-card__heading">
        <div>
            <span class="operations-eyebrow">Live school data</span>
            <h2>Add {{ strtolower($screenConfig['title']) }}</h2>
            <p>Save a school-scoped record here. It will be available to permitted staff across this workspace.</p>
        </div>
    </div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.workspace.records.store', ['module' => $module, 'screen' => $screen]) }}" data-operations-form data-unsaved-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name or title</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Reference or detail</span><input name="detail" value="{{ old('detail') }}" maxlength="255"></label>
            <label class="operations-field"><span>Owner or audience</span><input name="owner" value="{{ old('owner') }}" maxlength="180"></label>
            <label class="operations-field"><span>Effective date</span><input name="effective_date" type="date" value="{{ old('effective_date') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status" required>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(old('status', 'draft') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><textarea name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Records are stored against {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Save record</button></div>
    </form>
</section>

<section class="module-card operations-list-card" data-operations-list data-operations-import-url="{{ route('school-admin.workspace.records.import', ['module' => $module, 'screen' => $screen]) }}">
    <div class="operations-toolbar">
        <label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label>
        <div class="operations-toolbar-actions">
            <select data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
            <button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button>
            <button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button>
            <label class="ui-button ui-button--outline operations-upload"><svg class="icon icon-sm"><use href="#icon-upload"/></svg>Import CSV<input type="file" accept=".csv,.txt" data-operations-import></label>
            <button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button>
        </div>
    </div>
    <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Search, filters, export and bulk actions use this schoolâ€™s saved data.</span><span data-operations-selection>0 selected</span><button class="operations-text-button" type="button" data-operations-bulk disabled>Bulk actions</button></div>
    <form class="operations-bulk-form" method="POST" action="{{ route('school-admin.workspace.records.bulk', ['module' => $module, 'screen' => $screen]) }}" data-operations-bulk-form hidden>
        @csrf
        <label>Status action<select name="action" data-operations-bulk-action><option value="status">Set status</option><option value="delete">Delete selected</option></select></label>
        <label data-operations-bulk-status>New status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected($value === 'active')>{{ $label }}</option>@endforeach</select></label>
        <div data-operations-bulk-ids></div>
        <button class="ui-button ui-button--primary" type="submit">Apply</button>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th><th data-operations-column="name">Record</th><th data-operations-column="detail">Details</th><th data-operations-column="owner">Owner</th><th data-operations-column="effective_date">Effective date</th><th data-operations-column="updated">Updated</th><th data-operations-column="status">Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ strtolower(implode(' ', array_map(fn ($value) => (string) $value, $row))) }}" data-status="{{ $row['raw_status'] ?? strtolower(str_replace(' ', '_', $row['status'] ?? '')) }}">
                <td><input type="checkbox" value="{{ $row['id'] }}" data-operations-select aria-label="Select {{ $row['name'] }}"></td>
                <td data-operations-column="name"><strong>{{ $row['name'] }}</strong>@if(!empty($row['notes']))<small>{{ $row['notes'] }}</small>@endif</td>
                <td data-operations-column="detail">{{ $row['detail'] ?? 'â€”' }}</td>
                <td data-operations-column="owner">{{ $row['owner'] ?? 'â€”' }}</td>
                <td data-operations-column="effective_date">{{ $row['effective_date'] ?: 'â€”' }}</td>
                <td data-operations-column="updated">{{ $row['updated'] }}</td>
                <td data-operations-column="status"><x-ui.badge :status="$row['raw_status'] ?? 'draft'">{{ $row['status'] }}</x-ui.badge></td>
                <td><button class="operations-row-button" type="button" data-operations-view>View</button> <details class="operations-record-menu"><summary class="operations-row-button">Manage</summary><form method="POST" action="{{ route('school-admin.workspace.records.update', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" class="operations-record-edit">@csrf @method('PATCH')<label>Name<input name="name" value="{{ $row['name'] }}" required maxlength="180"></label><label>Detail<input name="detail" value="{{ $row['detail'] === 'â€”' ? '' : $row['detail'] }}" maxlength="255"></label><label>Owner<input name="owner" value="{{ $row['owner'] === 'â€”' ? '' : $row['owner'] }}" maxlength="180"></label><label>Date<input name="effective_date" type="date" value="{{ $row['effective_date'] }}"></label><label>Status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(($row['raw_status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label><label>Notes<textarea name="notes" rows="3" maxlength="5000">{{ $row['notes'] }}</textarea></label><button class="ui-button ui-button--primary" type="submit">Save changes</button></form><form method="POST" action="{{ route('school-admin.workspace.records.destroy', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" data-confirm="Delete {{ $row['name'] }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete record</button></form></details></td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No {{ strtolower($screenConfig['title']) }} yet</strong><span>Create a record above or import a CSV to start using this workspace.</span></div></td></tr>
        @endforelse
    </tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records match these filters</strong><span>Try a different search or reset the filters.</span></div></div>
    <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ count($rows) }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">â€¹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">â€º</button></div></div>
</section>

        @elseif ($screen === 'users')
            <section class="module-card operations-form-card" id="create-school-user">
    <div class="module-card__heading"><div><h2>Create staff login</h2><p>Each staff member gets an individual login scoped to {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.users.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Full name</span><input name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Email address</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Role</span><select name="role" required><option value="">Select a role</option>@foreach($staffRoles as $role => $label)<option value="{{ $role }}" @selected(old('role') === $role)>{{ $label }}</option>@endforeach</select>@error('role')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Initial password</span><input type="password" name="password" required autocomplete="new-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Confirm password</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        </div>
        <div class="operations-form-footer"><span>Use at least 10 characters with letters and numbers. Share the password securely.</span><button class="ui-button ui-button--primary" type="submit">Create login</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>School accounts</h2><p>Only accounts belonging to {{ $school->name }} are shown here.</p></div><span class="operations-report-count">{{ $rowsTotal }} users</span></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last sign-in</th><th>Status</th><th>Access</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr><td>{{ $row['name'] }}</td><td>{{ $row['detail'] }}</td><td>{{ $row['owner'] }}</td><td>{{ $row['updated'] }}</td><td>{{ $row['status'] }}</td><td>
                @if($row['can_disable'])
                    <form method="POST" action="{{ route('school-admin.users.status', ['user' => $row['id']]) }}" class="operations-row-actions">
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $row['status'] === 'Disabled' ? 1 : 0 }}">
                        <button class="operations-row-button" type="submit">{{ $row['status'] === 'Disabled' ? 'Enable login' : 'Disable login' }}</button>
                    </form>
                @else
                    <span>Current account</span>
                @endif
                @if(($canAssignRoles ?? false) && isset($roles) && $roles->isNotEmpty())
                    <form method="POST" action="{{ route('school-admin.users.roles', ['user' => $row['id']]) }}" class="operations-row-actions">
                        @csrf @method('PUT')
                        <select name="roles[]" aria-label="Role for {{ $row['name'] }}">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected(in_array((int) $role->id, $row['role_ids'] ?? [], true) || $role->slug === ($row['role_slug'] ?? null))>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <button class="operations-row-button" type="submit">Save role</button>
                    </form>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No staff logins yet</strong><span>Create individual accounts above. They can sign in with their own email and password.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="operations-pagination">{{ $rows->links() }}</div>
    @endif
</section>

        @elseif ($screen === 'profile')
            <section class="module-card operations-settings-form-card"><div class="module-card__heading"><div><span class="operations-eyebrow">School profile</span><h2>{{ $school->name }}</h2><p>Keep the school identity, contact details and operating defaults ready for every portal.</p></div></div><form id="school-profile-form" class="operations-settings-form" method="POST" action="{{ route('school-admin.school-profile.update') }}">@csrf @method('PATCH')<div class="operations-settings-field-grid"><label class="operations-field"><span>School name</span><input name="name" required maxlength="180" value="{{ old('name', $school->name) }}"></label><label class="operations-field"><span>Contact email</span><input name="email" type="email" value="{{ old('email', $school->email) }}"></label><label class="operations-field"><span>Phone</span><input name="phone" value="{{ old('phone', $school->phone) }}"></label><label class="operations-field"><span>Timezone</span><input name="timezone" required value="{{ old('timezone', $school->timezone) }}"></label><label class="operations-field"><span>Currency</span><input name="currency" required maxlength="3" value="{{ old('currency', $school->currency) }}"></label><label class="operations-field operations-field--wide"><span>Address</span><textarea name="address" rows="3" maxlength="2000">{{ old('address', $school->address) }}</textarea></label></div><div class="operations-form-footer"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg>Profile changes are recorded in the school audit history.</span><button class="ui-button ui-button--primary" type="submit">Save school profile</button></div></form></section>
        @elseif ($screen === 'branding')
            <section class="module-card operations-settings-form-card"><div class="module-card__heading"><div><span class="operations-eyebrow">Branding</span><h2>School identity</h2><p>Use your school logo and colours consistently across the workspace.</p></div></div><form id="school-branding-form" class="operations-settings-form" method="POST" action="{{ route('school-admin.branding.update') }}" enctype="multipart/form-data">@csrf<div class="operations-settings-field-grid"><label class="operations-field"><span>Primary colour</span><input name="primary_color" type="color" value="{{ old('primary_color', $branding?->primary_color ?: '#1d4ed8') }}"></label><label class="operations-field"><span>Secondary colour</span><input name="secondary_color" type="color" value="{{ old('secondary_color', $branding?->secondary_color ?: '#0f172a') }}"></label><label class="operations-field operations-field--wide"><span>School logo</span><input name="logo" type="file" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WEBP up to 2 MB.</small></label></div><div class="operations-form-footer"><span>{{ $branding?->logo_path ? 'A logo is currently configured.' : 'No logo uploaded yet.' }}</span><button class="ui-button ui-button--primary" type="submit">Save branding</button></div></form></section>
            <section class="module-card operations-settings-form-card operations-homepage-content-card">
                <div class="module-card__heading"><div><span class="operations-eyebrow">Public website</span><h2>Homepage content</h2><p>Control the story families see on the public school website. Empty testimonial and FAQ rows stay hidden.</p></div><a class="operations-homepage-preview" href="{{ route('school.public', ['slug' => $school->slug]) }}" target="_blank" rel="noopener">Preview website <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></a></div>
                <form id="school-homepage-content-form" class="operations-settings-form" method="POST" action="{{ route('school-admin.branding.update') }}">
                    @csrf
                    <input type="hidden" name="primary_color" value="{{ old('primary_color', $branding?->primary_color ?: '#1d4ed8') }}">
                    <input type="hidden" name="secondary_color" value="{{ old('secondary_color', $branding?->secondary_color ?: '#0f172a') }}">
                    <div class="operations-settings-field-grid">
                        <label class="operations-field"><span>Homepage tagline</span><input name="tagline" maxlength="120" value="{{ old('tagline', data_get($homepageSettings, 'tagline')) }}" placeholder="Learning with purpose. Growing with confidence."></label>
                        <label class="operations-field"><span>Admissions note</span><input name="admissions_note" maxlength="300" value="{{ old('admissions_note', data_get($homepageSettings, 'admissions_note')) }}" placeholder="Enquiries are open for the current academic year."></label>
                        <label class="operations-field operations-field--wide"><span>Hero title</span><input name="hero_title" maxlength="180" value="{{ old('hero_title', data_get($homepageSettings, 'hero_title')) }}" placeholder="A school built for curious minds and confident futures."></label>
                        <label class="operations-field operations-field--wide"><span>Hero description</span><textarea name="hero_description" rows="3" maxlength="500" placeholder="Describe the school experience for prospective families.">{{ old('hero_description', data_get($homepageSettings, 'hero_description')) }}</textarea></label>
                        <label class="operations-field operations-field--wide"><span>Our story description</span><textarea name="about_description" rows="3" maxlength="1000" placeholder="Explain what makes your school community distinctive.">{{ old('about_description', data_get($homepageSettings, 'about_description')) }}</textarea></label>
                        <label class="operations-field"><span><input type="hidden" name="admissions_open" value="0"><input type="checkbox" name="admissions_open" value="1" @checked(old('admissions_open', data_get($homepageSettings, 'admissions_open', true)))> Show admissions announcement</span></label>
                    </div>
                    <div class="operations-homepage-content-group"><div class="module-card__heading"><div><span class="operations-eyebrow">Family voice</span><h3>Testimonials</h3><p>Add up to three short testimonials from families or learners.</p></div></div><div class="operations-settings-field-grid">@foreach ($homepageTestimonials as $index => $testimonial)<div class="operations-homepage-entry"><strong>Testimonial {{ $index + 1 }}</strong><label class="operations-field"><span>Quote</span><textarea name="testimonials[{{ $index }}][quote]" rows="3" maxlength="500" placeholder="What does this community make possible?">{{ old('testimonials.'.$index.'.quote', data_get($testimonial, 'quote')) }}</textarea></label><label class="operations-field"><span>Name</span><input name="testimonials[{{ $index }}][name]" maxlength="120" value="{{ old('testimonials.'.$index.'.name', data_get($testimonial, 'name')) }}" placeholder="Parent or learner name"></label><label class="operations-field"><span>Role or context</span><input name="testimonials[{{ $index }}][role]" maxlength="120" value="{{ old('testimonials.'.$index.'.role', data_get($testimonial, 'role')) }}" placeholder="Parent of Grade 5 learner"></label></div>@endforeach</div></div>
                    <div class="operations-homepage-content-group"><div class="module-card__heading"><div><span class="operations-eyebrow">Helpful answers</span><h3>Frequently asked questions</h3><p>Add up to four questions for prospective families.</p></div></div><div class="operations-settings-field-grid">@foreach ($homepageFaqs as $index => $faq)<div class="operations-homepage-entry"><strong>Question {{ $index + 1 }}</strong><label class="operations-field"><span>Question</span><input name="faqs[{{ $index }}][question]" maxlength="180" value="{{ old('faqs.'.$index.'.question', data_get($faq, 'question')) }}" placeholder="When does the academic year begin?"></label><label class="operations-field"><span>Answer</span><textarea name="faqs[{{ $index }}][answer]" rows="3" maxlength="500" placeholder="Share a clear answer for families.">{{ old('faqs.'.$index.'.answer', data_get($faq, 'answer')) }}</textarea></label></div>@endforeach</div></div>
                    <div class="operations-homepage-content-group"><div class="module-card__heading"><div><span class="operations-eyebrow">Admissions pathway</span><h3>Application timeline</h3><p>Show families the next four milestones from enquiry to joining day.</p></div></div><div class="operations-settings-field-grid">@foreach ($homepageTimeline as $index => $timelineStep)<div class="operations-homepage-entry"><strong>Timeline step {{ $index + 1 }}</strong><label class="operations-field"><span>Step title</span><input name="admissions_timeline[{{ $index }}][title]" maxlength="120" value="{{ old('admissions_timeline.'.$index.'.title', data_get($timelineStep, 'title')) }}" placeholder="Meet the admissions team"></label><label class="operations-field"><span>Date or status label</span><input name="admissions_timeline[{{ $index }}][date]" maxlength="80" value="{{ old('admissions_timeline.'.$index.'.date', data_get($timelineStep, 'date')) }}" placeholder="January 2027 or Now open"></label><label class="operations-field"><span>What families can expect</span><textarea name="admissions_timeline[{{ $index }}][description]" rows="3" maxlength="240" placeholder="A short, reassuring explanation.">{{ old('admissions_timeline.'.$index.'.description', data_get($timelineStep, 'description')) }}</textarea></label></div>@endforeach</div></div>
                    <div class="operations-homepage-content-group"><div class="module-card__heading"><div><span class="operations-eyebrow">Conversion moment</span><h3>Upcoming open day or event</h3><p>Add an optional event card. Leave the title empty to hide it from the public page.</p></div></div><div class="operations-settings-field-grid"><label class="operations-field"><span>Event title</span><input name="open_house_title" maxlength="120" value="{{ old('open_house_title', data_get($homepageOpenHouse, 'title')) }}" placeholder="Open morning at {{ $school->name }}"></label><label class="operations-field"><span>Event date</span><input name="open_house_date" type="date" value="{{ old('open_house_date', data_get($homepageOpenHouse, 'date')) }}"></label><label class="operations-field operations-field--wide"><span>Event note</span><textarea name="open_house_note" rows="3" maxlength="240" placeholder="Invite families to tour the campus and meet the team.">{{ old('open_house_note', data_get($homepageOpenHouse, 'note')) }}</textarea></label></div></div>
                    <div class="operations-form-footer"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg>Homepage content is saved with the school branding audit trail.</span><button class="ui-button ui-button--primary" type="submit">Save homepage content</button></div>
                </form>
            </section>
        @elseif ($screen === 'branches')
            <section class="module-card operations-settings-form-card"><div class="module-card__heading"><div><span class="operations-eyebrow">Branch management</span><h2>Add a school branch</h2><p>Create a branch before assigning students, staff or calendar events to it.</p></div></div><form class="operations-settings-form" method="POST" action="{{ route('school-admin.branches.store') }}">@csrf<div class="operations-settings-field-grid"><label class="operations-field"><span>Branch name</span><input name="name" required maxlength="150" value="{{ old('name') }}"></label><label class="operations-field"><span>Branch code</span><input name="code" required maxlength="30" pattern="[A-Za-z0-9_-]+" value="{{ old('code') }}"></label><label class="operations-field"><span>Phone</span><input name="phone" maxlength="40" value="{{ old('phone') }}"></label><label class="operations-field operations-field--wide"><span>Address</span><textarea name="address" rows="3" maxlength="2000">{{ old('address') }}</textarea></label></div><div class="operations-form-footer"><span>Codes are unique within {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Create branch</button></div></form></section>
            <section class="module-card operations-list-card"><div class="module-card__heading"><div><h2>Branches</h2><p>{{ count($rows) }} branches configured for this school.</p></div></div><div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Branch</th><th>Code</th><th>Address</th><th>Phone</th><th>Status</th><th>Update</th></tr></thead><tbody>@forelse($rows as $row)<tr><td><strong>{{ $row['name'] }}</strong></td><td>{{ $row['detail'] }}</td><td>{{ $row['owner'] }}</td><td>{{ $row['phone'] ?: 'â€”' }}</td><td>{{ $row['status'] }}</td><td><form method="POST" action="{{ route('school-admin.branches.update', ['branch' => $row['id']]) }}" class="operations-inline-form">@csrf @method('PATCH')<input name="name" value="{{ $row['name'] }}" aria-label="Branch name"><input name="code" value="{{ $row['detail'] }}" aria-label="Branch code"><input type="hidden" name="address" value="{{ $row['owner'] === 'No address recorded' ? '' : $row['owner'] }}"><input type="hidden" name="phone" value="{{ $row['phone'] }}"><input type="hidden" name="is_active" value="{{ $row['status'] === 'Active' ? 0 : 1 }}"><button class="operations-row-button" type="submit">{{ $row['status'] === 'Active' ? 'Disable' : 'Enable' }}</button></form><form method="POST" action="{{ route('school-admin.branches.destroy', ['branch' => $row['id']]) }}" data-confirm-title="Delete this branch?" data-confirm="Move its students first if needed. This action cannot be undone." data-confirm-action="Delete branch" data-confirm-danger="true">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form></td></tr>@empty<tr><td colspan="6"><div class="operations-empty"><strong>No branches configured</strong><span>Create the first branch to begin school setup.</span></div></td></tr>@endforelse</tbody></table></div></section>
        @elseif ($screen === 'academic')
            <section class="module-card operations-settings-form-card"><div class="module-card__heading"><div><span class="operations-eyebrow">Academic settings</span><h2>Institution academic configuration</h2><p>Configure defaults here, then manage the academic year, classes, subjects and calendar in Academics.</p></div><a class="ui-button ui-button--outline" href="{{ route('school-admin.academics.index') }}">Open academics</a></div><form class="operations-settings-form" method="POST" action="{{ route('school-admin.settings.update', ['screen' => 'academic']) }}">@csrf @method('PATCH')<div class="operations-settings-field-grid"><label class="operations-field"><span>Curriculum</span><select name="curriculum">@foreach($curriculumOptions as $curriculumOption)<option value="{{ $curriculumOption }}" @selected(($schoolSettings['academic.curriculum'] ?? '') === $curriculumOption)>{{ $curriculumOption }}</option>@endforeach</select></label><label class="operations-field"><span>Grading model</span><select name="grading">@foreach($gradingOptions as $value => $label)<option value="{{ $value }}" @selected($gradingModel === $value)>{{ $label }}</option>@endforeach</select></label><label class="operations-field"><span>Promotion workflow</span><select name="promotion">@foreach($promotionOptions as $value => $label)<option value="{{ $value }}" @selected($promotionWorkflow === $value)>{{ $label }}</option>@endforeach</select></label><label class="operations-field"><span>School starts</span><input name="school_start_time" type="time" required value="{{ $schoolStartTime }}"></label><label class="operations-field"><span>School ends</span><input name="school_end_time" type="time" required value="{{ $schoolEndTime }}"></label></div><fieldset class="operations-settings-fieldset"><legend>Working days</legend><div class="operations-settings-checkbox-grid">@foreach($workingDayOptions as $dayNumber => $dayLabel)<label class="operations-field"><span><input type="checkbox" name="working_days[]" value="{{ $dayNumber }}" @checked(in_array($dayNumber, $configuredWorkingDays, true))> {{ $dayLabel }}</span></label>@endforeach</div></fieldset><div class="operations-form-footer"><span>These defaults are used by attendance, timetable and examination setup.</span><button class="ui-button ui-button--primary" type="submit">Save academic configuration</button></div></form></section>
        @elseif ($screen === 'general')
            <section class="module-card operations-settings-form-card"><div class="module-card__heading"><div><span class="operations-eyebrow">General settings</span><h2>Workspace defaults</h2><p>These values are used by new records and school communications.</p></div></div><form class="operations-settings-form" method="POST" action="{{ route('school-admin.settings.update', ['screen' => 'general']) }}">@csrf @method('PATCH')<div class="operations-settings-field-grid"><label class="operations-field"><span>Timezone</span><input name="timezone" required value="{{ $generalTimezone }}"></label><label class="operations-field"><span>Language</span><select name="language">@foreach($languageOptions as $value => $label)<option value="{{ $value }}" @selected($generalLanguage === $value)>{{ $label }}</option>@endforeach</select></label><label class="operations-field"><span>Currency</span><input name="currency" required maxlength="3" value="{{ $generalCurrency }}"></label></div><div class="operations-form-footer"><span>Use an IANA timezone such as Asia/Colombo.</span><button class="ui-button ui-button--primary" type="submit">Save general settings</button></div></form></section>
        @elseif ($screen === 'notifications')
            <section class="module-card operations-settings-form-card"><div class="module-card__heading"><div><span class="operations-eyebrow">Notifications</span><h2>School communication channels</h2><p>Choose which channels are enabled for school notices and reminders.</p></div></div><form class="operations-settings-form" method="POST" action="{{ route('school-admin.settings.update', ['screen' => 'notifications']) }}">@csrf @method('PATCH')<div class="operations-settings-field-grid">@foreach($notificationChannels as $key => $label)<label class="operations-field"><span><input type="hidden" name="{{ $key }}" value="0"><input type="checkbox" name="{{ $key }}" value="1" @checked((bool) ($schoolSettings['notifications.'.$key] ?? false))> {{ $label }}</span></label>@endforeach</div><div class="operations-form-footer"><span>Disabled channels will not be selected for new notices.</span><button class="ui-button ui-button--primary" type="submit">Save notification settings</button></div></form></section>
        @elseif ($screen === 'security')
            <section class="module-card operations-settings-form-card"><div class="module-card__heading"><div><span class="operations-eyebrow">Security</span><h2>Workspace protection</h2><p>Set the baseline protections for privileged school accounts.</p></div></div><form class="operations-settings-form" method="POST" action="{{ route('school-admin.settings.update', ['screen' => 'security']) }}">@csrf @method('PATCH')<div class="operations-settings-field-grid"><label class="operations-field"><span><input type="hidden" name="mfa_required" value="0"><input type="checkbox" name="mfa_required" value="1" @checked($mfaRequired)> Require MFA for privileged accounts</span></label><label class="operations-field"><span>Session timeout (minutes)</span><input name="session_timeout" type="number" min="15" max="1440" required value="{{ $sessionTimeout }}"></label></div><div class="operations-form-footer"><span>Users will be prompted again after the configured timeout.</span><button class="ui-button ui-button--primary" type="submit">Save security settings</button></div></form></section>
        @elseif ($screen === 'roles')
            @if ($canManageRoles)<section class="module-card operations-settings-form-card"><div class="module-card__heading"><div><span class="operations-eyebrow">Role management</span><h2>Create a workspace role</h2><p>Assign only the modules and actions required for each school role.</p></div></div><form class="operations-settings-form" method="POST" action="{{ route('school-admin.roles.store') }}">@csrf<div class="operations-settings-field-grid"><label class="operations-field"><span>Role name</span><input name="name" required maxlength="100" placeholder="e.g. Grade coordinator"></label><label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="2" maxlength="1000" placeholder="What this role can do"></textarea></label></div><div class="operations-form-footer"><span>System roles are protected.</span><button class="ui-button ui-button--primary" type="submit">Create role</button></div></form></section>@endif
            <section class="module-card"><div class="module-card__heading"><div><span class="operations-eyebrow">Workspace roles</span><h2>Roles</h2><p>Roles group staff by responsibility. Grant module access to a role from the Permissions screen.</p></div></div><div class="operations-settings-grid">@forelse ($roles as $role)<div class="operations-settings-card"><span><strong>{{ $role->name }}</strong><small>{{ $role->is_system ? 'System role' : 'Custom workspace role' }} Â· {{ $role->permissions->count() }} permissions</small>@if($role->description)<small>{{ $role->description }}</small>@endif @foreach($role->permissions as $granted)<small>{{ $granted->name }}</small>@endforeach</span></div>@empty<div class="operations-empty"><strong>No roles configured</strong></div>@endforelse</div></section>
        @elseif ($screen === 'permissions')
            <section class="module-card"><div class="module-card__heading"><div><span class="operations-eyebrow">Permission matrix</span><h2>Role permissions</h2><p>Changes apply to users assigned to the selected role.</p></div></div><div class="operations-settings-grid">@forelse ($roles as $role)<form class="operations-settings-card" method="POST" action="{{ route('school-admin.roles.permissions', ['role' => $role->id]) }}">@csrf<input type="hidden" name="_method" value="PUT"><span><strong>{{ $role->name }}</strong><small>{{ $role->is_system ? 'System role' : 'Custom workspace role' }}</small></span><div class="operations-settings-field-grid">@foreach ($permissions as $permission)<label class="operations-field"><span><input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->permissions->contains('name', $permission->name)) @disabled(!$canManageRoles || $role->is_system)> {{ $permission->name }}</span></label>@endforeach</div><button class="ui-button ui-button--secondary" type="submit" @disabled(!$canManageRoles || $role->is_system)>Save permissions</button></form>@empty<div class="operations-empty"><strong>No roles configured</strong></div>@endforelse</div></section>
        @else
            <section class="module-card operations-settings-form-card"><div class="module-card__heading"><div><span class="operations-eyebrow">{{ $screenConfig['title'] }}</span><h2>School configuration</h2><p>Values are loaded from the school workspace and may be updated by authorized administrators.</p></div></div><form id="school-settings-fallback-form" class="operations-settings-form" method="POST" action="{{ route('school-admin.school-profile.update') }}">@csrf @method('PATCH')<div class="operations-settings-field-grid"><label class="operations-field"><span>School name</span><input name="name" required maxlength="180" value="{{ old('name', $school->name) }}"></label><label class="operations-field"><span>Contact email</span><input name="email" type="email" value="{{ old('email', $school->email) }}"></label><label class="operations-field"><span>Timezone</span><input name="timezone" required value="{{ old('timezone', $school->timezone) }}"></label><label class="operations-field"><span>Currency</span><input name="currency" required maxlength="3" value="{{ old('currency', $school->currency) }}"></label><label class="operations-field operations-field--wide"><span>Address</span><textarea name="address" rows="3" maxlength="2000">{{ old('address', $school->address) }}</textarea></label></div><div class="operations-form-footer"><span><svg class="icon icon-sm"><use href="#icon-check"/></svg>Changes are recorded in the audit history.</span><button class="ui-button ui-button--primary" type="submit">Save changes</button></div></form></section>
        @endif
        <section class="module-card"><div class="module-card__heading"><h2>Configuration sections</h2><span class="operations-report-count">{{ count($settingsSections) }} sections</span></div><div class="operations-settings-grid">@forelse($settingsSections as $section)<a class="operations-settings-card" href="{{ route('school-admin.operations.screen', ['module' => 'settings', 'screen' => $section['key']]) }}"><span class="operations-settings-card__icon"><svg class="icon"><use href="#icon-{{ $section['icon'] }}"/></svg></span><span><strong>{{ $section['title'] }}</strong><small>{{ $section['description'] }}</small><em>{{ $section['status'] }}</em></span></a>@empty<div class="operations-empty"><strong>No settings sections configured</strong></div>@endforelse</div></section>
    </div>
</div>
@break
@case('hr')
@if ($screen === 'employee-list')
    <div class="content school-admin-content operations-content figma-listing-page" id="main-content" tabindex="-1">
    <div class="student-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">HR</a><span>/</span><strong>Employees</strong></div>
    <section class="page-heading"><div><h1>Employees</h1><p>View and manage employees in your authorized workspace.</p></div><div class="heading-actions"><button class="btn btn-quiet" type="button" data-operations-export>Export</button><a class="btn btn-primary" href="{{ route('school-admin.operations.screen', ['module' => 'hr', 'screen' => 'create-employee']) }}">New record</a></div></section>
    <section class="module-card student-list-card" data-operations-list>
        <div class="student-filter-bar figma-filter-bar"><label class="listing-search"><span class="sr-only">Search staff</span><input type="search" placeholder="Search staff" data-operations-search></label><select class="student-filter-select" data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($rowStatusOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select><select class="student-filter-select" aria-label="Filter by period"><option>Current period</option></select><button class="btn btn-quiet" type="button" data-operations-reset>Clear filters</button><button class="btn btn-primary" type="button" data-operations-filter>Apply</button></div>
        <div class="student-list-meta"><strong>Employees overview</strong><span><span data-operations-count>{{ $rowsTotal }}</span> records shown</span></div>
        <div class="student-table-wrap"><table class="data-table student-table" data-operations-table><thead><tr><th data-operations-column="name">Name / reference</th><th data-operations-column="owner">Class / group</th><th data-operations-column="updated">Updated</th><th data-operations-column="status">Status</th><th>Action</th></tr></thead><tbody>@foreach($rows as $row)<tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ strtolower(implode(' ', array_map(fn ($value) => is_scalar($value) ? (string) $value : '', $row))) }}" data-status="{{ strtolower($row['status']) }}"><td data-operations-column="name"><span class="student-row-link"><span><strong>{{ $row['name'] }}</strong><small>{{ $row['detail'] }}</small></span></span></td><td data-operations-column="owner">{{ $row['owner'] }}</td><td data-operations-column="updated">{{ $row['updated'] }}</td><td data-operations-column="status"><x-ui.badge :status="$row['status'] === 'Active' ? 'success' : 'warning'">{{ $row['status'] }}</x-ui.badge></td><td><button class="student-view-link" type="button" data-operations-view>View</button></td></tr>@endforeach</tbody></table><div class="student-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No staff found</strong><span>Try another status or search term.</span></div></div>
        <div class="student-list-footer"><span>Showing 1&ndash;<strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ $rowsTotal }} records</span>@if($rows instanceof \Illuminate\Contracts\Pagination\Paginator)<div class="operations-pagination">{{ $rows->links() }}</div>@else<span><button class="btn btn-quiet" type="button" disabled>Previous</button><button class="btn btn-quiet" type="button" disabled>Next</button></span>@endif</div>
    </section>
    <aside class="figma-scope-notice">Access is scoped to your assigned school, campus and permissions.</aside>
</div>

@elseif ($screen === 'create-employee')
    <div id="main-content" class="content operations-content operations-content--hr">
    <div class="operations-page">
        <div class="operations-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.operations.index', ['module' => 'hr']) }}">HR</a><span>/</span><strong>Create employee</strong></div>
        <section class="operations-page-heading"><div><span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-users"/></svg>HR management</span><h1>Create employee</h1><p>Onboard a staff member with a school-scoped login and department assignment.</p></div><a class="ui-button ui-button--outline" href="{{ route('school-admin.operations.screen', ['module' => 'hr', 'screen' => 'employee-list']) }}">View employees</a></section>
        @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="vendor-error-notice" role="alert">{{ $errors->first() }}</div>@endif
        <section class="module-card operations-form-card">
            <div class="module-card__heading"><div><h2>Employee account</h2><p>The employee can sign in immediately using the credentials created here.</p></div></div>
            <form class="operations-form" method="POST" action="{{ route('school-admin.users.store') }}">
                @csrf
                <input type="hidden" name="return_to" value="hr">
                <div class="operations-field-grid">
                    <label class="operations-field"><span>Full name</span><input name="name" value="{{ old('name') }}" required autocomplete="name"></label>
                    <label class="operations-field"><span>Work email</span><input name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></label>
                    <label class="operations-field"><span>Role</span><select name="role" required><option value="">Select a role</option>@foreach(['teacher' => 'Teacher', 'principal' => 'Principal', 'accountant' => 'Accountant', 'hr' => 'HR'] as $role => $label)<option value="{{ $role }}" @selected(old('role') === $role)>{{ $label }}</option>@endforeach</select></label>
                    <label class="operations-field"><span>Department</span><select name="department_id"><option value="">No department</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
                    <label class="operations-field"><span>Initial password</span><input name="password" type="password" required autocomplete="new-password"></label>
                    <label class="operations-field"><span>Confirm password</span><input name="password_confirmation" type="password" required autocomplete="new-password"></label>
                </div>
                <div class="operations-form-footer"><span>Use at least 10 characters with letters and numbers.</span><button class="ui-button ui-button--primary" type="submit">Create employee</button></div>
            </form>
        </section>
    </div>
</div>

@elseif ($screen === 'departments')
    <div id="main-content" class="content operations-content operations-content--hr">
    <div class="operations-page">
        <div class="operations-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.operations.index', ['module' => 'hr']) }}">HR</a><span>/</span><strong>Departments</strong></div>
        <section class="operations-page-heading"><div><span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-users"/></svg>HR management</span><h1>Departments</h1><p>Organise employees into the teams used by onboarding, reporting and approvals.</p></div><a class="ui-button ui-button--primary" href="#create-department">Add department</a></section>
        @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="vendor-error-notice" role="alert">{{ $errors->first() }}</div>@endif
        <section class="module-card operations-form-card" id="create-department">
            <div class="module-card__heading"><div><h2>Create department</h2><p>Department codes must be unique within this school.</p></div></div>
            <form class="operations-form" method="POST" action="{{ route('school-admin.departments.store') }}">
                @csrf
                <div class="operations-field-grid"><label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" required maxlength="120"></label><label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" required maxlength="30" pattern="[A-Za-z0-9_-]+"></label><label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3" maxlength="2000">{{ old('description') }}</textarea></label></div>
                <div class="operations-form-footer"><span>Only active departments appear in employee onboarding.</span><button class="ui-button ui-button--primary" type="submit">Save department</button></div>
            </form>
        </section>
        <section class="module-card operations-list-card"><div class="module-card__heading"><div><h2>School departments</h2><p>{{ $school->name }} Â· {{ count($rows) }} departments</p></div></div><div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Code</th><th>Employees</th><th>Status</th><th>Update</th></tr></thead><tbody>@forelse($rows as $row)<tr><td><strong>{{ $row['name'] }}</strong><small>{{ $row['description'] ?: 'No description' }}</small></td><td>{{ $row['detail'] }}</td><td>{{ $row['owner'] }}</td><td>{{ $row['status'] }}</td><td><form method="POST" action="{{ route('school-admin.departments.update', ['department' => $row['id']]) }}" class="operations-inline-form">@csrf @method('PATCH')<input name="name" value="{{ $row['name'] }}" aria-label="Department name"><input name="code" value="{{ $row['detail'] }}" aria-label="Department code"><input type="hidden" name="description" value="{{ $row['description'] }}"><input type="hidden" name="is_active" value="{{ $row['status'] === 'Active' ? 0 : 1 }}"><button class="operations-row-button" type="submit">{{ $row['status'] === 'Active' ? 'Disable' : 'Enable' }}</button></form><form method="POST" action="{{ route('school-admin.departments.destroy', ['department' => $row['id']]) }}" data-confirm-title="Delete this department?" data-confirm="Move its employees first if needed. This action cannot be undone." data-confirm-action="Delete department" data-confirm-danger="true">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form></td></tr>@empty<tr><td colspan="5"><div class="operations-empty"><strong>No departments configured</strong><span>Create the first department to organise employee onboarding.</span></div></td></tr>@endforelse</tbody></table></div></section>
    </div>
</div>

@else
    <div class="content school-admin-content operations-content operations-content--{{ $module }}" id="main-content" tabindex="-1">
    <div class="operations-page" data-operations-kind="{{ $screenKind }}">
        <div class="operations-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.operations.index', ['module' => $module]) }}">{{ $moduleConfig['label'] }}</a><span>/</span><strong>{{ $screenConfig['title'] }}</strong></div>
        <section class="operations-page-heading"><div><span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-{{ $moduleConfig['icon'] }}"/></svg>{{ $moduleConfig['label'] }} management</span><h1>{{ $screenConfig['title'] }}</h1><p>{{ $screenConfig['description'] }}</p></div><div class="operations-heading-actions">@if($module === 'library')<a class="ui-button ui-button--primary" href="#library-{{ in_array($screen, ['book-copies', 'stock-verification'], true) ? 'copy' : ($screen === 'reservation' ? 'reservation' : ($screen === 'issue' ? 'issue' : 'book')) }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'transport')<a class="ui-button ui-button--primary" href="#transport-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'payroll')<a class="ui-button ui-button--primary" href="#payroll-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'inventory')<a class="ui-button ui-button--primary" href="#inventory-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'hostel')<a class="ui-button ui-button--primary" href="#hostel-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'hr')<a class="ui-button ui-button--primary" href="#hr-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'front-office')<a class="ui-button ui-button--primary" href="#front-office-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'communication')<a class="ui-button ui-button--primary" href="#communication-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'events')<a class="ui-button ui-button--primary" href="#events-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'health')<a class="ui-button ui-button--primary" href="#health-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'help-desk')<a class="ui-button ui-button--primary" href="#help-desk-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'certificates')<a class="ui-button ui-button--primary" href="#certificates-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'id-cards')<a class="ui-button ui-button--primary" href="#id-cards-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($genericCrud)<a class="ui-button ui-button--primary" href="#create-workspace-record">Add record</a>@elseif($module === 'settings' && $screen === 'users')<a class="ui-button ui-button--primary" href="#create-school-user">Add user</a>@elseif($screenKind === 'form')<button class="ui-button ui-button--primary" type="button" data-operations-scroll-form>{{ $screenConfig['action'] }}</button>@else<button class="ui-button ui-button--primary" type="button" data-operations-action="{{ $screenConfig['action'] }}">{{ $screenConfig['action'] }}</button>@endif</div></section>
        @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="vendor-error-notice" role="alert">{{ $errors->first() }}</div>@endif
        <section class="operations-stat-grid" aria-label="{{ $moduleConfig['label'] }} summary">@foreach ($stats as $stat)<article class="operations-stat-card"><div class="operations-stat-card__top"><span class="operations-stat-icon operations-stat-icon--{{ $stat['tone'] }}"><svg class="icon"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span class="operations-stat-live">Live</span></div><strong>{{ $stat['value'] }}</strong><span>{{ $stat['label'] }}</span><small>{{ $stat['hint'] }}</small></article>@endforeach</section>

        @if ($module === 'library')
            @php
    $libraryBooks = $libraryBooks ?? collect();
    $libraryCopies = $libraryCopies ?? collect();
    $libraryReservations = $libraryReservations ?? collect();
    $libraryActiveLoans = $libraryActiveLoans ?? collect();
    $libraryBorrowers = $libraryBorrowers ?? collect();
    $availableCopies = $libraryCopies->where('status', \App\Models\BookCopy::STATUS_AVAILABLE);
@endphp

@if (in_array($screen, ['catalogue', 'add-book'], true))
<section class="module-card operations-form-card" id="library-book-form">
    <div class="module-card__heading"><div><h2>Add book</h2><p>Add a title to the {{ $school->name }} catalogue. Register physical copies afterwards from Book copies.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.books.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Author</span><input name="author" value="{{ old('author') }}" maxlength="255"></label>
            <label class="operations-field"><span>ISBN</span><input name="isbn" value="{{ old('isbn') }}" maxlength="20"></label>
            <label class="operations-field"><span>Publisher</span><input name="publisher" value="{{ old('publisher') }}" maxlength="255"></label>
            <label class="operations-field"><span>Edition</span><input name="edition" value="{{ old('edition') }}" maxlength="60"></label>
            <label class="operations-field"><span>Published year</span><input name="published_year" type="number" min="1000" max="{{ now()->year }}" value="{{ old('published_year') }}"></label>
            <label class="operations-field"><span>Category</span><input name="category" value="{{ old('category') }}" maxlength="120"></label>
            <label class="operations-field"><span>Shelf location</span><input name="shelf_location" value="{{ old('shelf_location') }}" maxlength="120"></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3">{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Catalogue entries are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Add book</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Book catalogue</h2><p>{{ $libraryBooks instanceof \Illuminate\Contracts\Pagination\Paginator ? $libraryBooks->total() : $libraryBooks->count() }} titles Â· {{ $libraryCopies->count() }} copies Â· {{ $availableCopies->count() }} available</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Category</th><th>Copies</th><th>Available</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($libraryBooks as $book)
            <tr>
                <td><strong>{{ $book->title }}</strong>@if($book->shelf_location)<small>{{ $book->shelf_location }}</small>@endif</td>
                <td>{{ $book->author ?: 'â€”' }}</td><td>{{ $book->isbn ?: 'â€”' }}</td><td>{{ $book->category ?: 'â€”' }}</td>
                <td>{{ $book->copies_count }}</td><td>{{ $book->available_copies_count }}</td><td>{{ $book->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.library.books.update', ['book' => $book->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Title<input name="title" value="{{ $book->title }}" maxlength="255" required></label>
                            <label>Author<input name="author" value="{{ $book->author }}" maxlength="255"></label>
                            <label>ISBN<input name="isbn" value="{{ $book->isbn }}" maxlength="20"></label>
                            <label>Category<input name="category" value="{{ $book->category }}" maxlength="120"></label>
                            <label>Shelf location<input name="shelf_location" value="{{ $book->shelf_location }}" maxlength="120"></label>
                            <label>Status<select name="is_active"><option value="1" @selected($book->is_active)>Active</option><option value="0" @selected(! $book->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.library.books.destroy', ['book' => $book->id]) }}" data-confirm="Delete {{ $book->title }}? Copies with active loans cannot be deleted." class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No books yet</strong><span>Add the first title using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @if ($libraryBooks instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="operations-pagination">{{ $libraryBooks->links() }}</div>
    @endif
</section>
@endif

@if (in_array($screen, ['book-copies', 'stock-verification'], true))
<section class="module-card operations-form-card" id="library-copy-form">
    <div class="module-card__heading"><div><h2>Register copy</h2><p>Each physical copy needs a unique accession number within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.copies.store', ['book' => '__BOOK__']) }}" data-library-copy-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Book</span><select name="book_id" required data-library-book-select><option value="">Select a book</option>@foreach($libraryBooks as $book)<option value="{{ $book->id }}" @selected((string) old('book_id') === (string) $book->id)>{{ $book->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Accession number</span><input name="accession_number" value="{{ old('accession_number') }}" maxlength="60" required></label>
            <label class="operations-field"><span>Barcode</span><input name="barcode" value="{{ old('barcode') }}" maxlength="60"></label>
            <label class="operations-field"><span>Condition</span><select name="condition"><option value="good">Good</option><option value="fair">Fair</option><option value="poor">Poor</option></select></label>
            <label class="operations-field"><span>Purchased on</span><input name="purchased_on" type="date" value="{{ old('purchased_on') }}"></label>
            <label class="operations-field"><span>Price</span><input name="price" type="number" min="0" step="0.01" value="{{ old('price') }}"></label>
        </div>
        <div class="operations-form-footer"><span>New copies start as available.</span><button class="ui-button ui-button--primary" type="submit">Register copy</button></div>
    </form>
</section>
<script>document.querySelectorAll('[data-library-copy-form]').forEach(function (f) { var s = f.querySelector('[data-library-book-select]'); var template = f.action; var sync = function () { f.action = template.replace('__BOOK__', s.value || '__BOOK__'); }; s.addEventListener('change', sync); sync(); });</script>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>{{ $screen === 'stock-verification' ? 'Stock verification' : 'Book copies' }}</h2><p>{{ $libraryCopies->count() }} copies on record for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Accession</th><th>Book</th><th>Barcode</th><th>Condition</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($libraryCopies as $copy)
            <tr>
                <td><strong>{{ $copy->accession_number }}</strong></td><td>{{ $copy->book?->title ?: 'â€”' }}</td><td>{{ $copy->barcode ?: 'â€”' }}</td><td>{{ $copy->condition ?: 'â€”' }}</td><td>{{ ucfirst($copy->status) }}</td>
                <td>
                    @if($screen === 'stock-verification')
                        <form method="POST" action="{{ route('school-admin.library.copies.verify', ['copy' => $copy->id]) }}" class="operations-row-actions">@csrf<input type="hidden" name="present" value="1"><button class="operations-row-button" type="submit">Verify present</button></form>
                        <form method="POST" action="{{ route('school-admin.library.copies.verify', ['copy' => $copy->id]) }}" class="operations-row-actions">@csrf<input type="hidden" name="present" value="0"><button class="operations-row-button" type="submit">Mark missing</button></form>
                    @else
                        <form method="POST" action="{{ route('school-admin.library.copies.update', ['copy' => $copy->id]) }}" class="operations-row-actions">@csrf @method('PATCH')
                            <select name="status" aria-label="Status for {{ $copy->accession_number }}">@foreach(\App\Models\BookCopy::STATUSES as $status)<option value="{{ $status }}" @selected($copy->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Save</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No copies yet</strong><span>Register a copy using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'issue')
<section class="module-card operations-form-card" id="library-issue-form">
    <div class="module-card__heading"><div><h2>Issue book</h2><p>Select an available copy and a student or staff borrower.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.loans.issue') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Copy</span><select name="book_copy_id" required><option value="">Select an available copy</option>@foreach($availableCopies as $copy)<option value="{{ $copy->id }}" @selected((string) old('book_copy_id') === (string) $copy->id)>{{ $copy->accession_number }} â€” {{ $copy->book?->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Borrower</span><select name="borrower" required><option value="">Select borrower</option>@foreach($libraryBorrowers as $borrower)<option value="{{ $borrower['value'] }}" @selected(old('borrower') === $borrower['value'])>{{ $borrower['label'] }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Due date</span><input name="due_at" type="date" value="{{ old('due_at') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Default loan period is 14 days.</span><button class="ui-button ui-button--primary" type="submit">Issue book</button></div>
    </form>
</section>
@endif

@if (in_array($screen, ['issue', 'return', 'overdue'], true))
<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>{{ $screen === 'overdue' ? 'Overdue loans' : 'Active loans' }}</h2><p>{{ $libraryActiveLoans->count() }} books currently out.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Borrower</th><th>Book</th><th>Accession</th><th>Issued</th><th>Due</th><th>Status</th><th>Fine</th><th>Actions</th></tr></thead><tbody>
        @forelse($libraryActiveLoans->when($screen === 'overdue', fn ($loans) => $loans->filter(fn ($loan) => $loan->isOverdue())) as $loan)
            <tr>
                <td><strong>{{ $loan->borrower_name }}</strong><small>{{ ucfirst($loan->borrower_type) }}</small></td>
                <td>{{ $loan->copy?->book?->title ?: 'â€”' }}</td><td>{{ $loan->copy?->accession_number ?: 'â€”' }}</td>
                <td>{{ $loan->issued_at?->format('d M Y') }}</td><td>{{ $loan->due_at?->format('d M Y') }}</td>
                <td>{{ $loan->isOverdue() ? 'Overdue' : ucfirst($loan->status) }}</td>
                <td>{{ number_format(app(\App\Services\LibraryService::class)->calculateFine($loan->school, $loan), 2) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.library.loans.return', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf
                        <select name="copy_status" aria-label="Return condition"><option value="available">Available</option><option value="damaged">Damaged</option><option value="lost">Lost</option></select>
                        <button class="operations-row-button" type="submit">Return</button>
                    </form>
                    <form method="POST" action="{{ route('school-admin.library.loans.renew', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Renew 14 days</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No active loans</strong><span>Issued books will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

@if ($screen === 'return')
<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Closed loans &amp; fines</h2><p>Record fine payments or waive fines for returned books.</p></div></div>
    @php
        $closedLoans = \App\Models\BookLoan::query()->where('school_id', $school->getKey())->whereNotIn('status', \App\Models\BookLoan::ACTIVE_STATUSES)->with('copy.book')->latest('returned_at')->limit(50)->get();
    @endphp
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Borrower</th><th>Book</th><th>Returned</th><th>Status</th><th>Fine</th><th>Paid</th><th>Outstanding</th><th>Actions</th></tr></thead><tbody>
        @forelse($closedLoans as $loan)
            <tr>
                <td>{{ $loan->borrower_name }}</td><td>{{ $loan->copy?->book?->title ?: 'â€”' }}</td><td>{{ $loan->returned_at?->format('d M Y') ?: 'â€”' }}</td><td>{{ ucfirst($loan->status) }}{{ $loan->fine_waived ? ' (waived)' : '' }}</td>
                <td>{{ number_format((float) $loan->fine_amount, 2) }}</td><td>{{ number_format((float) $loan->fine_paid_amount, 2) }}</td><td>{{ number_format((float) $loan->fine_outstanding, 2) }}</td>
                <td>
                    @if((float) $loan->fine_outstanding > 0)
                        <form method="POST" action="{{ route('school-admin.library.loans.fine-payment', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf<input name="amount" type="number" min="0.01" step="0.01" max="{{ $loan->fine_outstanding }}" required aria-label="Payment amount"><button class="operations-row-button" type="submit">Record payment</button></form>
                        <form method="POST" action="{{ route('school-admin.library.loans.waive-fine', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Waive fine</button></form>
                    @else
                        <span>Settled</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No closed loans yet</strong><span>Returned books and their fines will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif
@endif

@if ($screen === 'reservation')
<section class="module-card operations-form-card" id="library-reservation-form">
    <div class="module-card__heading"><div><h2>New reservation</h2><p>Reserve a title for a student or staff borrower.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.reservations.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Book</span><select name="book_id" required><option value="">Select a book</option>@foreach($libraryBooks->where('is_active', true) as $book)<option value="{{ $book->id }}" @selected((string) old('book_id') === (string) $book->id)>{{ $book->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Borrower</span><select name="borrower" required><option value="">Select borrower</option>@foreach($libraryBorrowers as $borrower)<option value="{{ $borrower['value'] }}" @selected(old('borrower') === $borrower['value'])>{{ $borrower['label'] }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Expires</span><input name="expires_at" type="date" value="{{ old('expires_at') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Reservations expire after 7 days by default.</span><button class="ui-button ui-button--primary" type="submit">Create reservation</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Reservations</h2><p>Fulfil a waiting reservation by issuing an available copy of the book.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Borrower</th><th>Book</th><th>Reserved</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($libraryReservations as $reservation)
            <tr>
                <td><strong>{{ $reservation->borrower_name }}</strong><small>{{ ucfirst($reservation->borrower_type) }}</small></td>
                <td>{{ $reservation->book?->title ?: 'â€”' }}</td><td>{{ $reservation->reserved_at?->format('d M Y') }}</td><td>{{ $reservation->expires_at?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ ucfirst($reservation->status) }}</td>
                <td>
                    @if($reservation->status === \App\Models\BookReservation::STATUS_WAITING)
                        <form method="POST" action="{{ route('school-admin.library.reservations.fulfil', ['reservation' => $reservation->id]) }}" class="operations-row-actions">@csrf
                            <select name="book_copy_id" required aria-label="Copy to issue"><option value="">Select copy</option>@foreach($availableCopies->where('book_id', $reservation->book_id) as $copy)<option value="{{ $copy->id }}">{{ $copy->accession_number }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Fulfil &amp; issue</button>
                        </form>
                        <form method="POST" action="{{ route('school-admin.library.reservations.cancel', ['reservation' => $reservation->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @else
                        <span>â€”</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No reservations yet</strong><span>Create a reservation using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'transport')
            @php
    $transportVehicles = $transportVehicles ?? collect();
    $transportDrivers = $transportDrivers ?? collect();
    $transportRoutes = $transportRoutes ?? collect();
    $transportStops = $transportStops ?? collect();
    $transportAllocations = $transportAllocations ?? collect();
    $transportMaintenance = $transportMaintenance ?? collect();
    $transportStudents = $transportStudents ?? collect();
    $selectedRouteId = $transportSelectedRouteId ?? null;
@endphp

@if ($screen === 'vehicles')
<section class="module-card operations-form-card" id="transport-vehicles-form">
    <div class="module-card__heading"><div><h2>Add vehicle</h2><p>Register a bus or van for {{ $school->name }}. Registration numbers must be unique in this school.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.vehicles.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Registration number</span><input name="registration_number" value="{{ old('registration_number') }}" maxlength="30" required></label>
            <label class="operations-field"><span>Type</span><select name="type"><option value="bus">Bus</option><option value="minibus">Minibus</option><option value="van">Van</option></select></label>
            <label class="operations-field"><span>Make</span><input name="make" value="{{ old('make') }}" maxlength="255"></label>
            <label class="operations-field"><span>Model</span><input name="model" value="{{ old('model') }}" maxlength="255"></label>
            <label class="operations-field"><span>Capacity</span><input name="capacity" type="number" min="1" max="200" value="{{ old('capacity') }}"></label>
            <label class="operations-field"><span>Fuel type</span><input name="fuel_type" value="{{ old('fuel_type') }}" maxlength="20"></label>
            <label class="operations-field"><span>Insurance expiry</span><input name="insurance_expiry" type="date" value="{{ old('insurance_expiry') }}"></label>
            <label class="operations-field"><span>Fitness expiry</span><input name="fitness_expiry" type="date" value="{{ old('fitness_expiry') }}"></label>
            <label class="operations-field"><span>Odometer (km)</span><input name="odometer_km" type="number" min="0" value="{{ old('odometer_km') }}"></label>
            <label class="operations-field"><span>GPS device ID</span><input name="gps_device_id" value="{{ old('gps_device_id') }}" maxlength="80"></label>
        </div>
        <div class="operations-form-footer"><span>Vehicles are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Add vehicle</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Vehicles</h2><p>{{ $transportVehicles->count() }} vehicles on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Registration</th><th>Type</th><th>Capacity</th><th>Insurance</th><th>Fitness</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportVehicles as $vehicle)
            <tr>
                <td><strong>{{ $vehicle->registration_number }}</strong>@if($vehicle->make)<small>{{ $vehicle->make }} {{ $vehicle->model }}</small>@endif</td>
                <td>{{ ucfirst($vehicle->type) }}</td><td>{{ $vehicle->capacity ?: 'â€”' }}</td>
                <td>{{ $vehicle->insurance_expiry?->format('d M Y') ?: 'â€”' }}{{ $vehicle->insuranceExpiringSoon() ? ' (expiring)' : '' }}</td>
                <td>{{ $vehicle->fitness_expiry?->format('d M Y') ?: 'â€”' }}{{ $vehicle->fitnessExpiringSoon() ? ' (expiring)' : '' }}</td>
                <td>{{ $vehicle->is_active ? ucfirst($vehicle->status) : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.transport.vehicles.update', ['vehicle' => $vehicle->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Registration<input name="registration_number" value="{{ $vehicle->registration_number }}" maxlength="30" required></label>
                            <label>Type<select name="type"><option value="bus" @selected($vehicle->type === 'bus')>Bus</option><option value="minibus" @selected($vehicle->type === 'minibus')>Minibus</option><option value="van" @selected($vehicle->type === 'van')>Van</option></select></label>
                            <label>Capacity<input name="capacity" type="number" min="1" max="200" value="{{ $vehicle->capacity }}"></label>
                            <label>Insurance expiry<input name="insurance_expiry" type="date" value="{{ $vehicle->insurance_expiry?->format('Y-m-d') }}"></label>
                            <label>Fitness expiry<input name="fitness_expiry" type="date" value="{{ $vehicle->fitness_expiry?->format('Y-m-d') }}"></label>
                            <label>Status<select name="status">@foreach(\App\Models\Vehicle::STATUSES as $status)<option value="{{ $status }}" @selected($vehicle->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                            <label>GPS device ID<input name="gps_device_id" value="{{ $vehicle->gps_device_id }}" maxlength="80"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.transport.vehicles.destroy', ['vehicle' => $vehicle->id]) }}" data-confirm="Delete {{ $vehicle->registration_number }}?" class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No vehicles yet</strong><span>Add the first vehicle using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'drivers')
<section class="module-card operations-form-card" id="transport-drivers-form">
    <div class="module-card__heading"><div><h2>Add driver</h2><p>Drivers are scoped to {{ $school->name }}. Optionally link a staff login.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.drivers.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Full name</span><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Phone</span><input name="phone" value="{{ old('phone') }}" maxlength="30"></label>
            <label class="operations-field"><span>Licence number</span><input name="license_number" value="{{ old('license_number') }}" maxlength="60"></label>
            <label class="operations-field"><span>Licence expiry</span><input name="license_expiry" type="date" value="{{ old('license_expiry') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status">@foreach(\App\Models\TransportDriver::STATUSES as $status)<option value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}"></label>
        </div>
        <div class="operations-form-footer"><span>Expired licences block route assignment.</span><button class="ui-button ui-button--primary" type="submit">Add driver</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Drivers</h2><p>{{ $transportDrivers->count() }} drivers on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Phone</th><th>Licence</th><th>Expiry</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportDrivers as $driver)
            <tr>
                <td><strong>{{ $driver->name }}</strong></td><td>{{ $driver->phone ?: 'â€”' }}</td><td>{{ $driver->license_number ?: 'â€”' }}</td>
                <td>{{ $driver->license_expiry?->format('d M Y') ?: 'â€”' }}{{ $driver->licenseExpired() ? ' (expired)' : ($driver->licenseExpiringSoon() ? ' (expiring)' : '') }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $driver->status)) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.transport.drivers.update', ['driver' => $driver->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $driver->name }}" maxlength="255" required></label>
                            <label>Phone<input name="phone" value="{{ $driver->phone }}" maxlength="30"></label>
                            <label>Licence number<input name="license_number" value="{{ $driver->license_number }}" maxlength="60"></label>
                            <label>Licence expiry<input name="license_expiry" type="date" value="{{ $driver->license_expiry?->format('Y-m-d') }}"></label>
                            <label>Status<select name="status">@foreach(\App\Models\TransportDriver::STATUSES as $status)<option value="{{ $status }}" @selected($driver->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.transport.drivers.destroy', ['driver' => $driver->id]) }}" data-confirm="Delete driver {{ $driver->name }}?" class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No drivers yet</strong><span>Add the first driver using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'route-builder')
<section class="module-card operations-form-card" id="transport-route-builder-form">
    <div class="module-card__heading"><div><h2>Create route</h2><p>Assign a vehicle and driver now, or assign them afterwards from the route list.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.routes.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Route name</span><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="30" required></label>
            <label class="operations-field"><span>Start point</span><input name="start_point" value="{{ old('start_point') }}" maxlength="255"></label>
            <label class="operations-field"><span>End point</span><input name="end_point" value="{{ old('end_point') }}" maxlength="255"></label>
            <label class="operations-field"><span>Vehicle</span><select name="vehicle_id"><option value="">Unassigned</option>@foreach($transportVehicles->where('is_active', true) as $vehicle)<option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id') === (string) $vehicle->id)>{{ $vehicle->registration_number }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Driver</span><select name="driver_id"><option value="">Unassigned</option>@foreach($transportDrivers->where('status', \App\Models\TransportDriver::STATUS_ACTIVE) as $driver)<option value="{{ $driver->id }}" @selected((string) old('driver_id') === (string) $driver->id)>{{ $driver->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Distance (km)</span><input name="distance_km" type="number" min="0" step="0.01" value="{{ old('distance_km') }}"></label>
            <label class="operations-field"><span>Estimated minutes</span><input name="estimated_minutes" type="number" min="0" value="{{ old('estimated_minutes') }}"></label>
        </div>
        <div class="operations-form-footer"><span>A vehicle/driver can belong to only one active route.</span><button class="ui-button ui-button--primary" type="submit">Create route</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Routes</h2><p>Build stops for a route from the Stops screen.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Route</th><th>Vehicle</th><th>Driver</th><th>Stops</th><th>Students</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportRoutes as $route)
            <tr>
                <td><strong>{{ $route->name }}</strong><small>{{ $route->code }} Â· {{ $route->start_point }} â†’ {{ $route->end_point }}</small></td>
                <td>{{ $route->vehicle?->registration_number ?: 'Unassigned' }}</td><td>{{ $route->driver?->name ?: 'Unassigned' }}</td>
                <td>{{ $route->stops_count }}</td><td>{{ $route->active_allocations_count }}</td><td>{{ ucfirst($route->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.transport.routes.assign', ['route' => $route->id]) }}" class="operations-row-actions">@csrf
                        <select name="vehicle_id" aria-label="Vehicle"><option value="">No vehicle</option>@foreach($transportVehicles->where('is_active', true) as $vehicle)<option value="{{ $vehicle->id }}" @selected((int) $route->vehicle_id === (int) $vehicle->id)>{{ $vehicle->registration_number }}</option>@endforeach</select>
                        <select name="driver_id" aria-label="Driver"><option value="">No driver</option>@foreach($transportDrivers->where('status', \App\Models\TransportDriver::STATUS_ACTIVE) as $driver)<option value="{{ $driver->id }}" @selected((int) $route->driver_id === (int) $driver->id)>{{ $driver->name }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Assign</button>
                    </form>
                    <form method="POST" action="{{ route('school-admin.transport.routes.destroy', ['route' => $route->id]) }}" data-confirm="Delete route {{ $route->name }}?" class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No routes yet</strong><span>Create the first route using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'stops')
<section class="module-card operations-form-card" id="transport-stops-form">
    <div class="module-card__heading"><div><h2>Add stop</h2><p>Stops are sequenced per route. Filter by route to manage one route at a time.</p></div></div>
    <form class="operations-form" method="GET" action="{{ route('school-admin.operations.screen', ['module' => 'transport', 'screen' => 'stops']) }}">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Filter route</span><select name="route_id" onchange="this.form.submit()"><option value="">All routes</option>@foreach($transportRoutes as $route)<option value="{{ $route->id }}" @selected((int) $selectedRouteId === (int) $route->id)>{{ $route->name }} ({{ $route->code }})</option>@endforeach</select></label>
        </div>
    </form>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.stops.store', ['route' => '__ROUTE__']) }}" data-transport-stop-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Route</span><select name="route_id" required data-transport-route-select><option value="">Select a route</option>@foreach($transportRoutes as $route)<option value="{{ $route->id }}" @selected((int) $selectedRouteId === (int) $route->id)>{{ $route->name }} ({{ $route->code }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Stop name</span><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Sequence</span><input name="sequence" type="number" min="1" value="{{ old('sequence') }}" placeholder="Auto"></label>
            <label class="operations-field"><span>Pickup time</span><input name="pickup_time" type="time" value="{{ old('pickup_time') }}"></label>
            <label class="operations-field"><span>Drop time</span><input name="drop_time" type="time" value="{{ old('drop_time') }}"></label>
            <label class="operations-field"><span>Distance (km)</span><input name="distance_km" type="number" min="0" step="0.01" value="{{ old('distance_km') }}"></label>
        </div>
        <div class="operations-form-footer"><span>Sequence defaults to the next stop on the route.</span><button class="ui-button ui-button--primary" type="submit">Add stop</button></div>
    </form>
</section>
<script>document.querySelectorAll('[data-transport-stop-form]').forEach(function (f) { var s = f.querySelector('[data-transport-route-select]'); var template = f.action; var sync = function () { f.action = template.replace('__ROUTE__', s.value || '__ROUTE__'); }; s.addEventListener('change', sync); sync(); });</script>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Stops</h2><p>{{ $transportStops->count() }} stops shown.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>#</th><th>Stop</th><th>Route</th><th>Pickup</th><th>Drop</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportStops as $stop)
            <tr>
                <td>{{ $stop->sequence }}</td><td><strong>{{ $stop->name }}</strong></td><td>{{ $stop->transportRoute?->name ?: 'â€”' }}</td>
                <td>{{ $stop->pickup_time ?: 'â€”' }}</td><td>{{ $stop->drop_time ?: 'â€”' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.transport.stops.update', ['stop' => $stop->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $stop->name }}" maxlength="255" required></label>
                            <label>Sequence<input name="sequence" type="number" min="1" value="{{ $stop->sequence }}"></label>
                            <label>Pickup time<input name="pickup_time" type="time" value="{{ $stop->pickup_time }}"></label>
                            <label>Drop time<input name="drop_time" type="time" value="{{ $stop->drop_time }}"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.transport.stops.destroy', ['stop' => $stop->id]) }}" data-confirm="Delete stop {{ $stop->name }}?" class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No stops yet</strong><span>Add a stop using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'allocation')
<section class="module-card operations-form-card" id="transport-allocation-form">
    <div class="module-card__heading"><div><h2>Allocate student</h2><p>A student can have only one active transport allocation. Vehicle capacity is enforced.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.allocations.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($transportStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Route</span><select name="transport_route_id" required><option value="">Select route</option>@foreach($transportRoutes->where('status', \App\Models\TransportRoute::STATUS_ACTIVE) as $route)<option value="{{ $route->id }}" @selected((string) old('transport_route_id') === (string) $route->id)>{{ $route->name }} ({{ $route->code }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Stop (optional)</span><select name="route_stop_id"><option value="">No specific stop</option>@foreach($transportStops as $stop)<option value="{{ $stop->id }}" @selected((string) old('route_stop_id') === (string) $stop->id)>{{ $stop->transportRoute?->name }} â€” {{ $stop->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Starts on</span><input name="starts_on" type="date" value="{{ old('starts_on') }}"></label>
            <label class="operations-field"><span>Pickup address</span><input name="pickup_address" value="{{ old('pickup_address') }}" maxlength="255"></label>
            <label class="operations-field"><span>Drop address</span><input name="drop_address" value="{{ old('drop_address') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Allocations are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Allocate student</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Allocations</h2><p>{{ $transportAllocations->count() }} allocations on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Route</th><th>Stop</th><th>Status</th><th>From</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportAllocations as $allocation)
            <tr>
                <td><strong>{{ $allocation->student?->full_name ?: 'â€”' }}</strong><small>{{ $allocation->student?->class_name }}</small></td>
                <td>{{ $allocation->transportRoute?->name ?: 'â€”' }}</td><td>{{ $allocation->routeStop?->name ?: 'â€”' }}</td>
                <td>{{ ucfirst($allocation->status) }}</td><td>{{ $allocation->starts_on?->format('d M Y') ?: 'â€”' }}</td>
                <td>
                    @if($allocation->status === \App\Models\StudentTransportAllocation::STATUS_ACTIVE)
                        <form method="POST" action="{{ route('school-admin.transport.allocations.cancel', ['allocation' => $allocation->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @else
                        <span>â€”</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No allocations yet</strong><span>Allocate a student using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'authorized-tracking')
<section class="module-card operations-list-card" id="transport-authorized-tracking-form">
    <div class="module-card__heading"><div><h2>Authorized tracking</h2><p>Live GPS positions require a configured GPS provider feed; assignments and device IDs are shown for authorized staff.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Route</th><th>Vehicle</th><th>Driver</th><th>GPS device</th><th>Students</th><th>Tracking</th></tr></thead><tbody>
        @forelse($transportRoutes->where('status', \App\Models\TransportRoute::STATUS_ACTIVE) as $route)
            <tr>
                <td><strong>{{ $route->name }}</strong><small>{{ $route->code }}</small></td>
                <td>{{ $route->vehicle?->registration_number ?: 'Unassigned' }}</td><td>{{ $route->driver?->name ?: 'Unassigned' }}</td>
                <td>{{ $route->vehicle?->gps_device_id ?: 'Not configured' }}</td><td>{{ $route->active_allocations_count }}</td>
                <td>{{ filled($route->vehicle?->gps_device_id) ? 'Device configured' : 'No GPS device' }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No active routes</strong><span>Create and assign a route in the Route builder screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'maintenance')
<section class="module-card operations-form-card" id="transport-maintenance-form">
    <div class="module-card__heading"><div><h2>Add maintenance record</h2><p>Completing a record returns its vehicle to active service when it was in maintenance.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.maintenance.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Vehicle</span><select name="vehicle_id" required><option value="">Select vehicle</option>@foreach($transportVehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id') === (string) $vehicle->id)>{{ $vehicle->registration_number }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Type</span><select name="type">@foreach(\App\Models\VehicleMaintenance::TYPES as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Vendor</span><input name="vendor" value="{{ old('vendor') }}" maxlength="255"></label>
            <label class="operations-field"><span>Cost</span><input name="cost" type="number" min="0" step="0.01" value="{{ old('cost') }}"></label>
            <label class="operations-field"><span>Odometer (km)</span><input name="odometer_km" type="number" min="0" value="{{ old('odometer_km') }}"></label>
            <label class="operations-field"><span>Serviced on</span><input name="serviced_on" type="date" value="{{ old('serviced_on') }}"></label>
            <label class="operations-field"><span>Next due on</span><input name="next_due_on" type="date" value="{{ old('next_due_on') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status">@foreach(\App\Models\VehicleMaintenance::STATUSES as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3">{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Records are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Add record</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Maintenance</h2><p>{{ $transportMaintenance->count() }} records on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Title</th><th>Vehicle</th><th>Type</th><th>Serviced</th><th>Next due</th><th>Cost</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportMaintenance as $record)
            <tr>
                <td><strong>{{ $record->title }}</strong>@if($record->vendor)<small>{{ $record->vendor }}</small>@endif</td>
                <td>{{ $record->vehicle?->registration_number ?: 'â€”' }}</td><td>{{ ucfirst($record->type) }}</td>
                <td>{{ $record->serviced_on?->format('d M Y') ?: 'â€”' }}</td><td>{{ $record->next_due_on?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ number_format((float) $record->cost, 2) }}</td><td>{{ ucfirst($record->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.transport.maintenance.update', ['maintenance' => $record->id]) }}" class="operations-row-actions">@csrf @method('PATCH')
                        <select name="status" aria-label="Status for {{ $record->title }}">@foreach(\App\Models\VehicleMaintenance::STATUSES as $status)<option value="{{ $status }}" @selected($record->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Save</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No maintenance records yet</strong><span>Add a record using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'payroll')
            @php
    $payrollEmployees = $payrollEmployees ?? collect();
    $payrollStructures = $payrollStructures ?? collect();
    $payrollRuns = $payrollRuns ?? collect();
    $payrollPayslips = $payrollPayslips ?? collect();
    $payrollSelectedPayslip = $payrollSelectedPayslip ?? null;
    $activeStructureByUser = $payrollStructures->where('status', \App\Models\SalaryStructure::STATUS_ACTIVE)->keyBy('user_id');
@endphp

@if ($screen === 'salary-structure')
<section class="module-card operations-form-card" id="payroll-salary-structure-form">
    <div class="module-card__heading"><div><h2>Assign salary structure</h2><p>Assigning a new structure supersedes the employee's previous active structure for {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.payroll.structures.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="user_id" required><option value="">Select employee</option>@foreach($payrollEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('user_id') === (string) $employee->id)>{{ $employee->name }} ({{ ucfirst(str_replace('_', ' ', $employee->role)) }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Basic salary</span><input name="basic_salary" type="number" min="0" step="0.01" value="{{ old('basic_salary') }}" required></label>
            <label class="operations-field"><span>Effective from</span><input name="effective_from" type="date" value="{{ old('effective_from', now()->toDateString()) }}" required></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
            @for($i = 0; $i < 3; $i++)
                <label class="operations-field"><span>Allowance {{ $i + 1 }} name</span><input name="allowance_name[]" value="{{ old('allowance_name.'.$i) }}" maxlength="120"></label>
                <label class="operations-field"><span>Allowance {{ $i + 1 }} amount</span><input name="allowance_amount[]" type="number" min="0" step="0.01" value="{{ old('allowance_amount.'.$i) }}"></label>
                <label class="operations-field"><span>Deduction {{ $i + 1 }} name</span><input name="deduction_name[]" value="{{ old('deduction_name.'.$i) }}" maxlength="120"></label>
                <label class="operations-field"><span>Deduction {{ $i + 1 }} amount</span><input name="deduction_amount[]" type="number" min="0" step="0.01" value="{{ old('deduction_amount.'.$i) }}"></label>
            @endfor
        </div>
        <div class="operations-form-footer"><span>Gross = basic + allowances. Net = gross âˆ’ deductions.</span><button class="ui-button ui-button--primary" type="submit">Assign structure</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Salary structures</h2><p>{{ $payrollStructures->count() }} structures on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Basic</th><th>Allowances</th><th>Deductions</th><th>Effective</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($payrollStructures as $structure)
            <tr>
                <td><strong>{{ $structure->user?->name ?: 'â€”' }}</strong><small>{{ ucfirst(str_replace('_', ' ', (string) $structure->user?->role)) }}</small></td>
                <td>{{ number_format((float) $structure->basic_salary, 2) }}</td>
                <td>{{ number_format($structure->allowancesTotal(), 2) }}<small>{{ collect($structure->allowanceLines())->pluck('name')->implode(', ') }}</small></td>
                <td>{{ number_format($structure->deductionsTotal(), 2) }}<small>{{ collect($structure->deductionLines())->pluck('name')->implode(', ') }}</small></td>
                <td>{{ $structure->effective_from?->format('d M Y') }}{{ $structure->effective_to ? ' â†’ '.$structure->effective_to->format('d M Y') : '' }}</td>
                <td>{{ ucfirst($structure->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.payroll.structures.update', ['structure' => $structure->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Basic salary<input name="basic_salary" type="number" min="0" step="0.01" value="{{ $structure->basic_salary }}" required></label>
                            <label>Effective from<input name="effective_from" type="date" value="{{ $structure->effective_from?->format('Y-m-d') }}"></label>
                            @for($i = 0; $i < 3; $i++)
                                <label>Allowance {{ $i + 1 }} name<input name="allowance_name[]" value="{{ $structure->allowanceLines()[$i]['name'] ?? '' }}" maxlength="120"></label>
                                <label>Allowance {{ $i + 1 }} amount<input name="allowance_amount[]" type="number" min="0" step="0.01" value="{{ $structure->allowanceLines()[$i]['amount'] ?? '' }}"></label>
                                <label>Deduction {{ $i + 1 }} name<input name="deduction_name[]" value="{{ $structure->deductionLines()[$i]['name'] ?? '' }}" maxlength="120"></label>
                                <label>Deduction {{ $i + 1 }} amount<input name="deduction_amount[]" type="number" min="0" step="0.01" value="{{ $structure->deductionLines()[$i]['amount'] ?? '' }}"></label>
                            @endfor
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No salary structures yet</strong><span>Assign the first structure using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'payroll-run')
<section class="module-card operations-form-card" id="payroll-payroll-run-form">
    <div class="module-card__heading"><div><h2>Create payroll run</h2><p>One run per month. Generate payslips from active salary structures, then approve and mark paid.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.payroll.runs.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Year</span><input name="period_year" type="number" min="2000" max="2100" value="{{ old('period_year', now()->year) }}" required></label>
            <label class="operations-field"><span>Month</span><select name="period_month" required>@for($m = 1; $m <= 12; $m++)<option value="{{ $m }}" @selected((int) old('period_month', now()->month) === $m)>{{ now()->setMonth($m)->format('F') }}</option>@endfor</select></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Only employees with an active structure effective in the period are paid.</span><button class="ui-button ui-button--primary" type="submit">Create run</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Payroll runs</h2><p>{{ $payrollRuns->count() }} runs on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Period</th><th>Employees</th><th>Gross</th><th>Deductions</th><th>Net</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($payrollRuns as $run)
            <tr>
                <td><strong>{{ $run->period_label }}</strong></td><td>{{ $run->employee_count }}</td>
                <td>{{ number_format((float) $run->gross_total, 2) }}</td><td>{{ number_format((float) $run->deductions_total, 2) }}</td><td>{{ number_format((float) $run->net_total, 2) }}</td>
                <td>{{ ucfirst($run->status) }}</td>
                <td>
                    @if($run->status === \App\Models\PayrollRun::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.payroll.runs.generate', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Generate payslips</button></form>
                        <form method="POST" action="{{ route('school-admin.payroll.runs.cancel', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @elseif($run->status === \App\Models\PayrollRun::STATUS_GENERATED)
                        <form method="POST" action="{{ route('school-admin.payroll.runs.approve', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve</button></form>
                        <form method="POST" action="{{ route('school-admin.payroll.runs.cancel', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @elseif($run->status === \App\Models\PayrollRun::STATUS_APPROVED)
                        <form method="POST" action="{{ route('school-admin.payroll.runs.pay', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<input name="payment_reference" placeholder="Payment reference" maxlength="120"><button class="operations-row-button" type="submit">Mark paid</button></form>
                    @else
                        <span>{{ ucfirst($run->status) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No payroll runs yet</strong><span>Create the first run using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'deductions')
<section class="module-card operations-list-card" id="payroll-deductions-form">
    <div class="module-card__heading"><div><h2>Deductions</h2><p>Deduction lines recorded on generated payslips.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Period</th><th>Component</th><th>Amount</th><th>Payslip status</th></tr></thead><tbody>
        @php $deductionRows = $payrollPayslips->flatMap(fn ($payslip) => collect($payslip->lines ?? [])->where('type', 'deduction')->map(fn ($line) => ['employee' => $payslip->employee_name, 'period' => $payslip->payrollRun?->period_label, 'name' => $line['name'], 'amount' => $line['amount'], 'status' => $payslip->status])); @endphp
        @forelse($deductionRows as $row)
            <tr><td>{{ $row['employee'] }}</td><td>{{ $row['period'] ?: 'â€”' }}</td><td>{{ $row['name'] }}</td><td>{{ number_format((float) $row['amount'], 2) }}</td><td>{{ ucfirst($row['status']) }}</td></tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No deductions yet</strong><span>Generate a payroll run to see deduction lines.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'approvals')
<section class="module-card operations-list-card" id="payroll-approvals-form">
    <div class="module-card__heading"><div><h2>Awaiting approval</h2><p>Generated runs waiting for approval before payment.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Period</th><th>Employees</th><th>Net total</th><th>Generated</th><th>Actions</th></tr></thead><tbody>
        @forelse($payrollRuns->where('status', \App\Models\PayrollRun::STATUS_GENERATED) as $run)
            <tr>
                <td><strong>{{ $run->period_label }}</strong></td><td>{{ $run->employee_count }}</td><td>{{ number_format((float) $run->net_total, 2) }}</td>
                <td>{{ $run->generated_at?->format('d M Y') ?: 'â€”' }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.payroll.runs.approve', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve run</button></form>
                    <a class="operations-row-button" href="{{ route('school-admin.operations.screen', ['module' => 'payroll', 'screen' => 'payroll-run']) }}">Open run</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>Nothing awaiting approval</strong><span>Generated payroll runs will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'payslip')
<section class="module-card operations-form-card" id="payroll-payslip-form">
    <div class="module-card__heading"><div><h2>View payslip</h2><p>Select a payslip to see its itemised lines.</p></div></div>
    <form class="operations-form" method="GET" action="{{ route('school-admin.operations.screen', ['module' => 'payroll', 'screen' => 'payslip']) }}">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Payslip</span><select name="payslip_id" onchange="this.form.submit()"><option value="">Select payslip</option>@foreach($payrollPayslips as $payslip)<option value="{{ $payslip->id }}" @selected($payrollSelectedPayslip && (int) $payrollSelectedPayslip->id === (int) $payslip->id)>{{ $payslip->employee_name }} â€” {{ $payslip->payrollRun?->period_label }} ({{ number_format((float) $payslip->net_salary, 2) }})</option>@endforeach</select></label>
        </div>
    </form>
    @if($payrollSelectedPayslip)
        <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Component</th><th>Type</th><th>Amount</th></tr></thead><tbody>
            @foreach($payrollSelectedPayslip->lines ?? [] as $line)
                <tr><td>{{ $line['name'] }}</td><td>{{ ucfirst($line['type']) }}</td><td>{{ number_format((float) $line['amount'], 2) }}</td></tr>
            @endforeach
            <tr><td><strong>Gross salary</strong></td><td></td><td><strong>{{ number_format((float) $payrollSelectedPayslip->gross_salary, 2) }}</strong></td></tr>
            <tr><td><strong>Net salary</strong></td><td></td><td><strong>{{ number_format((float) $payrollSelectedPayslip->net_salary, 2) }}</strong></td></tr>
        </tbody></table></div>
        <p>Employee: {{ $payrollSelectedPayslip->employee_name }} Â· Period: {{ $payrollSelectedPayslip->payrollRun?->period_label }} Â· Status: {{ ucfirst($payrollSelectedPayslip->status) }}{{ $payrollSelectedPayslip->payment_reference ? ' Â· Ref '.$payrollSelectedPayslip->payment_reference : '' }}</p>
    @else
        <div class="operations-empty"><strong>No payslip selected</strong><span>Choose a payslip above. Generate a payroll run first if none are listed.</span></div>
    @endif
</section>
@endif

@if ($screen === 'payment-history')
<section class="module-card operations-list-card" id="payroll-payment-history-form">
    <div class="module-card__heading"><div><h2>Payment history</h2><p>Paid payslips for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Period</th><th>Payment date</th><th>Reference</th><th>Net paid</th></tr></thead><tbody>
        @forelse($payrollPayslips->where('status', \App\Models\Payslip::STATUS_PAID) as $payslip)
            <tr>
                <td><strong>{{ $payslip->employee_name }}</strong></td><td>{{ $payslip->payrollRun?->period_label ?: 'â€”' }}</td>
                <td>{{ $payslip->payment_date?->format('d M Y') ?: 'â€”' }}</td><td>{{ $payslip->payment_reference ?: 'â€”' }}</td>
                <td>{{ number_format((float) $payslip->net_salary, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No payments yet</strong><span>Mark an approved run as paid to record payment history.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'inventory')
            @php
    $inventoryCategories = $inventoryCategories ?? collect();
    $inventoryWarehouses = $inventoryWarehouses ?? collect();
    $inventorySuppliers = $inventorySuppliers ?? collect();
    $inventoryItems = $inventoryItems ?? collect();
    $inventoryMovements = $inventoryMovements ?? collect();
    $inventoryPurchaseOrders = $inventoryPurchaseOrders ?? collect();
    $inventoryReceipts = $inventoryReceipts ?? collect();
    $inventoryAssets = $inventoryAssets ?? collect();
    $inventoryUsers = $inventoryUsers ?? collect();
@endphp

@if ($screen === 'items')
<section class="module-card operations-form-card" id="inventory-items-form">
    <div class="module-card__heading"><div><h2>Add inventory item</h2><p>SKU must be unique within {{ $school->name }}. Stock on hand is calculated from stock movements.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.items.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>SKU</span><input name="sku" value="{{ old('sku') }}" maxlength="80" required></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Category</span><select name="category_id"><option value="">No category</option>@foreach($inventoryCategories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Warehouse</span><select name="warehouse_id"><option value="">No warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id') === (string) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Preferred supplier</span><select name="supplier_id"><option value="">No supplier</option>@foreach($inventorySuppliers as $supplier)<option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Unit</span><input name="unit" value="{{ old('unit', 'pcs') }}" maxlength="40"></label>
            <label class="operations-field"><span>Unit cost</span><input name="unit_cost" type="number" min="0" step="0.01" value="{{ old('unit_cost') }}"></label>
            <label class="operations-field"><span>Reorder level</span><input name="reorder_level" type="number" min="0" step="1" value="{{ old('reorder_level', 0) }}"></label>
            <label class="operations-field"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Record an opening balance with a stock-in movement below.</span><button class="ui-button ui-button--primary" type="submit">Add item</button></div>
    </form>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Record stock movement</h2><p>Stock out cannot exceed the item's on-hand quantity. Adjustments use a signed quantity.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}" id="inventory-movement-form" data-action-template="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Item</span><select name="item_id" required onchange="this.form.action = this.form.dataset.actionTemplate.replace('__ITEM__', this.value)"><option value="">Select item</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }}) â€” {{ $item->on_hand ?? 0 }} on hand</option>@endforeach</select></label>
            <label class="operations-field"><span>Type</span><select name="type" required><option value="in">Stock in</option><option value="out">Stock out</option><option value="adjustment">Adjustment</option></select></label>
            <label class="operations-field"><span>Quantity</span><input name="quantity" type="number" step="1" required></label>
            <label class="operations-field"><span>Warehouse</span><select name="warehouse_id"><option value="">Item's warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Date</span><input name="moved_at" type="date" value="{{ now()->toDateString() }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Select an item first so the movement is posted against it.</span><button class="ui-button ui-button--primary" type="submit">Record movement</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Items</h2><p>{{ $inventoryItems->count() }} items on record for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Item</th><th>Category / Warehouse</th><th>On hand</th><th>Unit cost</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($inventoryItems as $item)
            <tr>
                <td><strong>{{ $item->name }}</strong><small>{{ $item->sku }}{{ $item->supplier?->name ? ' Â· '.$item->supplier->name : '' }}</small></td>
                <td>{{ $item->category?->name ?: 'â€”' }}<small>{{ $item->warehouse?->name ?: 'No warehouse' }}</small></td>
                <td>{{ $item->on_hand ?? $item->onHand() }} {{ $item->unit }}<small>Reorder at {{ $item->reorder_level }}</small></td>
                <td>{{ number_format((float) $item->unit_cost, 2) }}</td>
                <td>{{ ! $item->is_active ? 'Inactive' : ($item->isLowStock() ? 'Low stock' : 'Active') }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.items.update', ['item' => $item->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $item->name }}" maxlength="180" required></label>
                            <label>Unit<input name="unit" value="{{ $item->unit }}" maxlength="40"></label>
                            <label>Unit cost<input name="unit_cost" type="number" min="0" step="0.01" value="{{ $item->unit_cost }}"></label>
                            <label>Reorder level<input name="reorder_level" type="number" min="0" step="1" value="{{ $item->reorder_level }}"></label>
                            <label>Category<select name="category_id"><option value="">No category</option>@foreach($inventoryCategories as $category)<option value="{{ $category->id }}" @selected((int) $item->category_id === (int) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                            <label>Warehouse<select name="warehouse_id"><option value="">No warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((int) $item->warehouse_id === (int) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
                            <label>Supplier<select name="supplier_id"><option value="">No supplier</option>@foreach($inventorySuppliers as $supplier)<option value="{{ $supplier->id }}" @selected((int) $item->supplier_id === (int) $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
                            <label>Status<select name="is_active"><option value="1" @selected($item->is_active)>Active</option><option value="0" @selected(! $item->is_active)>Inactive</option></select></label>
                            <label>Description<input name="description" value="{{ $item->description }}" maxlength="255"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No inventory items yet</strong><span>Add the first item using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'categories')
<section class="module-card operations-form-card" id="inventory-categories-form">
    <div class="module-card__heading"><div><h2>Add category</h2><p>Categories group items for reporting within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.categories.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Category names must be unique within the school.</span><button class="ui-button ui-button--primary" type="submit">Add category</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Categories</h2><p>{{ $inventoryCategories->count() }} categories on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Description</th><th>Items</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($inventoryCategories as $category)
            <tr>
                <td><strong>{{ $category->name }}</strong></td><td>{{ $category->description ?: 'â€”' }}</td><td>{{ $category->items_count ?? $category->items->count() }}</td>
                <td>{{ $category->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.categories.update', ['category' => $category->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $category->name }}" maxlength="120" required></label>
                            <label>Description<input name="description" value="{{ $category->description }}" maxlength="255"></label>
                            <label>Status<select name="is_active"><option value="1" @selected($category->is_active)>Active</option><option value="0" @selected(! $category->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No categories yet</strong><span>Add the first category using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'warehouses')
<section class="module-card operations-form-card" id="inventory-warehouses-form">
    <div class="module-card__heading"><div><h2>Add warehouse</h2><p>Stock locations within {{ $school->name }}. Movements can be scoped per warehouse.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.warehouses.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Warehouse names must be unique within the school.</span><button class="ui-button ui-button--primary" type="submit">Add warehouse</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Warehouses</h2><p>{{ $inventoryWarehouses->count() }} warehouses on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Location</th><th>Items</th><th>Movements</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($inventoryWarehouses as $warehouse)
            <tr>
                <td><strong>{{ $warehouse->name }}</strong></td><td>{{ $warehouse->location ?: 'â€”' }}</td>
                <td>{{ $warehouse->items_count ?? $warehouse->items->count() }}</td><td>{{ $warehouse->movements_count ?? $warehouse->movements->count() }}</td>
                <td>{{ $warehouse->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.warehouses.update', ['warehouse' => $warehouse->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $warehouse->name }}" maxlength="120" required></label>
                            <label>Location<input name="location" value="{{ $warehouse->location }}" maxlength="255"></label>
                            <label>Status<select name="is_active"><option value="1" @selected($warehouse->is_active)>Active</option><option value="0" @selected(! $warehouse->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No warehouses yet</strong><span>Add the first warehouse using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'stock-movements')
<section class="module-card operations-form-card" id="inventory-stock-movements-form">
    <div class="module-card__heading"><div><h2>Record stock movement</h2><p>Stock out cannot exceed on-hand quantity. Adjustment quantities are signed (negative reduces stock).</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}" id="inventory-movement-form" data-action-template="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Item</span><select name="item_id" required onchange="this.form.action = this.form.dataset.actionTemplate.replace('__ITEM__', this.value)"><option value="">Select item</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }}) â€” {{ $item->on_hand ?? 0 }} on hand</option>@endforeach</select></label>
            <label class="operations-field"><span>Type</span><select name="type" required><option value="in">Stock in</option><option value="out">Stock out</option><option value="adjustment">Adjustment</option></select></label>
            <label class="operations-field"><span>Quantity</span><input name="quantity" type="number" step="1" required></label>
            <label class="operations-field"><span>Warehouse</span><select name="warehouse_id"><option value="">Item's warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Date</span><input name="moved_at" type="date" value="{{ now()->toDateString() }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Select an item first so the movement is posted against it.</span><button class="ui-button ui-button--primary" type="submit">Record movement</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Stock movements</h2><p>Most recent {{ $inventoryMovements->count() }} movements for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Item</th><th>Type</th><th>Quantity</th><th>Warehouse</th><th>Date</th><th>Recorded by</th><th>Notes</th></tr></thead><tbody>
        @forelse($inventoryMovements as $movement)
            <tr>
                <td><strong>{{ $movement->item?->name ?: 'â€”' }}</strong><small>{{ $movement->item?->sku }}</small></td>
                <td>{{ ucfirst($movement->type) }}</td>
                <td>{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }} {{ $movement->item?->unit }}</td>
                <td>{{ $movement->warehouse?->name ?: 'Main stock' }}</td>
                <td>{{ $movement->moved_at?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ $movement->performer?->name ?: 'â€”' }}</td>
                <td>{{ $movement->notes ?: 'â€”' }}</td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No stock movements yet</strong><span>Record a movement using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'purchase-orders')
<section class="module-card operations-form-card" id="inventory-purchase-orders-form">
    <div class="module-card__heading"><div><h2>Create purchase order</h2><p>Draft orders must be approved before goods can be received against them.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.purchase-orders.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Supplier</span><select name="supplier_id" required><option value="">Select supplier</option>@foreach($inventorySuppliers->where('status', 'active') as $supplier)<option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Order date</span><input name="order_date" type="date" value="{{ old('order_date', now()->toDateString()) }}"></label>
            <label class="operations-field"><span>Expected date</span><input name="expected_date" type="date" value="{{ old('expected_date') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
            @for($i = 0; $i < 3; $i++)
                <label class="operations-field"><span>Line {{ $i + 1 }} item</span><select name="line_item_id[]"><option value="">Select item</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }})</option>@endforeach</select></label>
                <label class="operations-field"><span>Line {{ $i + 1 }} quantity</span><input name="line_quantity[]" type="number" min="1" step="1"></label>
                <label class="operations-field"><span>Line {{ $i + 1 }} unit cost</span><input name="line_unit_cost[]" type="number" min="0" step="0.01" placeholder="Item cost"></label>
            @endfor
        </div>
        <div class="operations-form-footer"><span>Add at least one line. Leave unit cost blank to use the item's cost.</span><button class="ui-button ui-button--primary" type="submit">Create purchase order</button></div>
    </form>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Suppliers</h2><p>Active suppliers available for purchase orders.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.suppliers.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Supplier name</span><input name="name" maxlength="180" required></label>
            <label class="operations-field"><span>Contact person</span><input name="contact_person" maxlength="120"></label>
            <label class="operations-field"><span>Email</span><input name="email" type="email" maxlength="180"></label>
            <label class="operations-field"><span>Phone</span><input name="phone" maxlength="60"></label>
            <label class="operations-field"><span>Address</span><input name="address" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Supplier names must be unique within the school.</span><button class="ui-button ui-button--primary" type="submit">Add supplier</button></div>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Supplier</th><th>Contact</th><th>Status</th></tr></thead><tbody>
        @forelse($inventorySuppliers as $supplier)
            <tr><td><strong>{{ $supplier->name }}</strong></td><td>{{ trim(($supplier->contact_person ?: '').($supplier->phone ? ' Â· '.$supplier->phone : '')) ?: 'â€”' }}</td><td>{{ ucfirst($supplier->status) }}</td></tr>
        @empty
            <tr><td colspan="3"><div class="operations-empty"><strong>No suppliers yet</strong><span>Add the first supplier using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Purchase orders</h2><p>{{ $inventoryPurchaseOrders->count() }} orders on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Order</th><th>Supplier</th><th>Lines</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($inventoryPurchaseOrders as $order)
            <tr>
                <td><strong>{{ $order->po_number }}</strong><small>{{ $order->order_date?->format('d M Y') }}</small></td>
                <td>{{ $order->supplier?->name ?: 'â€”' }}</td>
                <td>{{ $order->items->count() }} lines<small>{{ $order->items->map(fn ($line) => ($line->item?->name ?: 'Item').' Ã— '.$line->quantity.' ('.$line->quantity_received.' received)')->implode(', ') }}</small></td>
                <td>{{ number_format((float) $order->total_amount, 2) }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</td>
                <td>
                    @if($order->status === \App\Models\PurchaseOrder::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.approve', ['order' => $order->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve</button></form>
                        <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.cancel', ['order' => $order->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @elseif(in_array($order->status, [\App\Models\PurchaseOrder::STATUS_APPROVED, \App\Models\PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true))
                        <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.cancel', ['order' => $order->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                        <details class="operations-record-menu"><summary class="operations-row-button">Receive goods</summary>
                            <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.receive', ['order' => $order->id]) }}" class="operations-record-edit">@csrf
                                <label>Received date<input name="received_at" type="date" value="{{ now()->toDateString() }}"></label>
                                <label>Invoice reference<input name="invoice_reference" maxlength="120"></label>
                                <label>Invoice amount<input name="invoice_amount" type="number" min="0" step="0.01"></label>
                                @foreach($order->items as $line)
                                    @if($line->pendingQuantity() > 0)
                                        <input type="hidden" name="received_order_item_id[]" value="{{ $line->id }}">
                                        <label>Receive {{ $line->item?->name }} (pending {{ $line->pendingQuantity() }})<input name="received_quantity[]" type="number" min="0" max="{{ $line->pendingQuantity() }}" step="1" value="{{ $line->pendingQuantity() }}"></label>
                                        <label>Warehouse<select name="received_warehouse_id[]"><option value="">Item's warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((int) ($line->item?->warehouse_id) === (int) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
                                    @endif
                                @endforeach
                                <button class="ui-button ui-button--primary" type="submit">Record receipt</button>
                            </form>
                        </details>
                    @else
                        <span>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No purchase orders yet</strong><span>Create the first order using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'goods-receipts')
<section class="module-card operations-list-card" id="inventory-goods-receipts-form">
    <div class="module-card__heading"><div><h2>Goods receipts</h2><p>Receipts post stock-in movements and advance purchase order status.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Receipt</th><th>Purchase order</th><th>Received</th><th>Invoice</th><th>Lines</th><th>Received by</th></tr></thead><tbody>
        @forelse($inventoryReceipts as $receipt)
            <tr>
                <td><strong>#{{ $receipt->id }}</strong></td>
                <td>{{ $receipt->purchaseOrder?->po_number ?: 'â€”' }}<small>{{ ucfirst(str_replace('_', ' ', (string) $receipt->purchaseOrder?->status)) }}</small></td>
                <td>{{ $receipt->received_at?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ $receipt->invoice_reference ?: 'â€”' }}<small>{{ $receipt->invoice_amount !== null ? number_format((float) $receipt->invoice_amount, 2) : '' }}</small></td>
                <td>@foreach($receipt->lines ?? [] as $line)<small>{{ $inventoryItems->firstWhere('id', $line['inventory_item_id'])?->name ?: 'Item #'.$line['inventory_item_id'] }} Ã— {{ $line['quantity'] }}</small>@endforeach</td>
                <td>{{ $receipt->receiver?->name ?: 'â€”' }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No goods receipts yet</strong><span>Receive goods against an approved purchase order to create a receipt.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    <div class="operations-form-footer"><a class="operations-row-button" href="{{ route('school-admin.operations.screen', ['module' => 'inventory', 'screen' => 'purchase-orders']) }}">Open purchase orders</a></div>
</section>
@endif

@if ($screen === 'assets')
<section class="module-card operations-form-card" id="inventory-assets-form">
    <div class="module-card__heading"><div><h2>Add asset</h2><p>Asset tags must be unique within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.assets.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Asset tag</span><input name="asset_tag" value="{{ old('asset_tag') }}" maxlength="80" required></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Linked item</span><select name="inventory_item_id"><option value="">None</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}" @selected((string) old('inventory_item_id') === (string) $item->id)>{{ $item->name }} ({{ $item->sku }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Serial number</span><input name="serial_number" value="{{ old('serial_number') }}" maxlength="120"></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="255"></label>
            <label class="operations-field"><span>Purchase date</span><input name="purchase_date" type="date" value="{{ old('purchase_date') }}"></label>
            <label class="operations-field"><span>Purchase cost</span><input name="purchase_cost" type="number" min="0" step="0.01" value="{{ old('purchase_cost') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>New assets start as available.</span><button class="ui-button ui-button--primary" type="submit">Add asset</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Assets</h2><p>{{ $inventoryAssets->count() }} assets on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Asset</th><th>Tag / Serial</th><th>Status</th><th>Assigned to</th><th>Location</th><th>Actions</th></tr></thead><tbody>
        @forelse($inventoryAssets as $asset)
            <tr>
                <td><strong>{{ $asset->name }}</strong><small>{{ $asset->item?->name }}</small></td>
                <td>{{ $asset->asset_tag }}<small>{{ $asset->serial_number ?: 'â€”' }}</small></td>
                <td>{{ ucfirst($asset->status) }}</td>
                <td>{{ $asset->assignedTo?->name ?: 'â€”' }}<small>{{ $asset->assigned_at?->format('d M Y') }}</small></td>
                <td>{{ $asset->location ?: 'â€”' }}</td>
                <td>
                    @if($asset->status === \App\Models\SchoolAsset::STATUS_AVAILABLE)
                        <form method="POST" action="{{ route('school-admin.inventory.assets.assign', ['asset' => $asset->id]) }}" class="operations-row-actions">@csrf
                            <select name="user_id" required><option value="">Assign toâ€¦</option>@foreach($inventoryUsers as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Assign</button>
                        </form>
                    @elseif($asset->status === \App\Models\SchoolAsset::STATUS_ASSIGNED)
                        <form method="POST" action="{{ route('school-admin.inventory.assets.release', ['asset' => $asset->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Release</button></form>
                    @endif
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.assets.update', ['asset' => $asset->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $asset->name }}" maxlength="180" required></label>
                            <label>Serial number<input name="serial_number" value="{{ $asset->serial_number }}" maxlength="120"></label>
                            <label>Location<input name="location" value="{{ $asset->location }}" maxlength="255"></label>
                            <label>Purchase cost<input name="purchase_cost" type="number" min="0" step="0.01" value="{{ $asset->purchase_cost }}"></label>
                            @if($asset->status !== \App\Models\SchoolAsset::STATUS_ASSIGNED)
                                <label>Status<select name="status">
                                    @foreach([\App\Models\SchoolAsset::STATUS_AVAILABLE, \App\Models\SchoolAsset::STATUS_MAINTENANCE, \App\Models\SchoolAsset::STATUS_RETIRED] as $status)
                                        <option value="{{ $status }}" @selected($asset->status === $status)>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select></label>
                            @endif
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No assets yet</strong><span>Add the first asset using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'hostel')
            @php
    $hostelHostels = $hostelHostels ?? collect();
    $hostelRooms = $hostelRooms ?? collect();
    $hostelAllocations = $hostelAllocations ?? collect();
    $hostelAttendance = $hostelAttendance ?? collect();
    $hostelMessMenus = $hostelMessMenus ?? collect();
    $hostelComplaints = $hostelComplaints ?? collect();
    $hostelLeaveRequests = $hostelLeaveRequests ?? collect();
    $hostelStudents = $hostelStudents ?? collect();
    $hostelUsers = $hostelUsers ?? collect();
    $activeAllocations = $hostelAllocations->where('status', \App\Models\HostelAllocation::STATUS_ACTIVE);
@endphp

@if ($screen === 'hostels')
<section class="module-card operations-form-card" id="hostel-hostels-form">
    <div class="module-card__heading"><div><h2>Add hostel</h2><p>Hostel names must be unique within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.hostels.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Type</span><select name="type"><option value="boys">Boys</option><option value="girls">Girls</option><option value="mixed" selected>Mixed</option></select></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="255"></label>
            <label class="operations-field"><span>Warden</span><select name="warden_user_id"><option value="">No warden</option>@foreach($hostelUsers as $user)<option value="{{ $user->id }}" @selected((string) old('warden_user_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Create rooms for this hostel from the Room layout screen.</span><button class="ui-button ui-button--primary" type="submit">Add hostel</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Hostels</h2><p>{{ $hostelHostels->count() }} hostels on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Hostel</th><th>Warden</th><th>Rooms</th><th>Residents</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hostelHostels as $hostel)
            <tr>
                <td><strong>{{ $hostel->name }}</strong><small>{{ ucfirst($hostel->type) }}{{ $hostel->location ? ' Â· '.$hostel->location : '' }}</small></td>
                <td>{{ $hostel->warden?->name ?: 'â€”' }}</td>
                <td>{{ $hostel->rooms_count ?? $hostel->rooms->count() }}</td>
                <td>{{ $hostel->active_allocations_count ?? $hostel->activeAllocations->count() }}</td>
                <td>{{ ucfirst($hostel->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hostel.hostels.update', ['hostel' => $hostel->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $hostel->name }}" maxlength="120" required></label>
                            <label>Type<select name="type">@foreach(['boys', 'girls', 'mixed'] as $type)<option value="{{ $type }}" @selected($hostel->type === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
                            <label>Location<input name="location" value="{{ $hostel->location }}" maxlength="255"></label>
                            <label>Warden<select name="warden_user_id"><option value="">No warden</option>@foreach($hostelUsers as $user)<option value="{{ $user->id }}" @selected((int) $hostel->warden_user_id === (int) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
                            <label>Status<select name="status"><option value="active" @selected($hostel->status === 'active')>Active</option><option value="inactive" @selected($hostel->status === 'inactive')>Inactive</option></select></label>
                            <label>Description<input name="description" value="{{ $hostel->description }}" maxlength="255"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No hostels yet</strong><span>Add the first hostel using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'room-layout')
<section class="module-card operations-form-card" id="hostel-room-layout-form">
    <div class="module-card__heading"><div><h2>Add room</h2><p>Room capacity defines the beds available for allocation in {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.rooms.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Hostel</span><select name="hostel_id" required><option value="">Select hostel</option>@foreach($hostelHostels as $hostel)<option value="{{ $hostel->id }}" @selected((string) old('hostel_id') === (string) $hostel->id)>{{ $hostel->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Room number</span><input name="room_number" value="{{ old('room_number') }}" maxlength="40" required></label>
            <label class="operations-field"><span>Capacity (beds)</span><input name="capacity" type="number" min="1" step="1" value="{{ old('capacity', 1) }}" required></label>
            <label class="operations-field"><span>Floor</span><input name="floor" value="{{ old('floor') }}" maxlength="40"></label>
            <label class="operations-field"><span>Room type</span><input name="room_type" value="{{ old('room_type') }}" maxlength="40" placeholder="Single, double, dormitoryâ€¦"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Room numbers must be unique within a hostel.</span><button class="ui-button ui-button--primary" type="submit">Add room</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Rooms</h2><p>{{ $hostelRooms->count() }} rooms on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Room</th><th>Capacity</th><th>Occupants</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hostelRooms as $room)
            <tr>
                <td><strong>{{ $room->hostel?->name }} Â· {{ $room->room_number }}</strong><small>{{ trim(($room->floor ? 'Floor '.$room->floor : '').($room->room_type ? ' Â· '.ucfirst($room->room_type) : '')) }}</small></td>
                <td>{{ $room->capacity }} beds<small>{{ $room->active_allocations_count ?? 0 }} occupied Â· {{ max(0, $room->capacity - ($room->active_allocations_count ?? 0)) }} available</small></td>
                <td>{{ $activeAllocations->where('hostel_room_id', $room->id)->map(fn ($a) => trim(($a->student?->full_name ?: 'Student').($a->bed_label ? ' (Bed '.$a->bed_label.')' : '')))->implode(', ') ?: 'â€”' }}</td>
                <td>{{ ucfirst($room->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hostel.rooms.update', ['room' => $room->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <input type="hidden" name="hostel_id" value="{{ $room->hostel_id }}">
                            <label>Room number<input name="room_number" value="{{ $room->room_number }}" maxlength="40" required></label>
                            <label>Capacity<input name="capacity" type="number" min="1" step="1" value="{{ $room->capacity }}" required></label>
                            <label>Floor<input name="floor" value="{{ $room->floor }}" maxlength="40"></label>
                            <label>Room type<input name="room_type" value="{{ $room->room_type }}" maxlength="40"></label>
                            <label>Status<select name="status">@foreach(['active', 'maintenance', 'inactive'] as $status)<option value="{{ $status }}" @selected($room->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                            <label>Notes<input name="notes" value="{{ $room->notes }}" maxlength="255"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No rooms yet</strong><span>Add a room using the form above. Create a hostel first if none are listed.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'bed-availability')
<section class="module-card operations-list-card" id="hostel-bed-availability-form">
    <div class="module-card__heading"><div><h2>Bed availability</h2><p>Live occupancy per room for {{ $school->name }}. Capacity {{ $hostelRooms->sum('capacity') }} beds Â· {{ $activeAllocations->count() }} occupied Â· {{ max(0, $hostelRooms->sum('capacity') - $activeAllocations->count()) }} available.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Room</th><th>Capacity</th><th>Occupied</th><th>Available</th><th>Occupancy</th><th>Status</th></tr></thead><tbody>
        @forelse($hostelRooms as $room)
            @php $occupied = $room->active_allocations_count ?? $activeAllocations->where('hostel_room_id', $room->id)->count(); @endphp
            <tr>
                <td><strong>{{ $room->hostel?->name }} Â· {{ $room->room_number }}</strong></td>
                <td>{{ $room->capacity }}</td><td>{{ $occupied }}</td><td>{{ max(0, $room->capacity - $occupied) }}</td>
                <td>{{ $room->capacity > 0 ? round($occupied / $room->capacity * 100) : 0 }}%</td>
                <td>{{ ucfirst($room->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No rooms yet</strong><span>Set up hostels and rooms to see bed availability.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    <div class="operations-form-footer"><a class="operations-row-button" href="{{ route('school-admin.operations.screen', ['module' => 'hostel', 'screen' => 'allocation']) }}">Allocate a student</a></div>
</section>
@endif

@if ($screen === 'allocation')
<section class="module-card operations-form-card" id="hostel-allocation-form">
    <div class="module-card__heading"><div><h2>Allocate student (check-in)</h2><p>A student can hold one active hostel allocation at a time, subject to room capacity.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.allocations.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($hostelStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->admission_number }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Room</span><select name="hostel_room_id" required><option value="">Select room</option>@foreach($hostelRooms->where('status', 'active') as $room)<option value="{{ $room->id }}" @selected((string) old('hostel_room_id') === (string) $room->id)>{{ $room->hostel?->name }} Â· Room {{ $room->room_number }} ({{ max(0, $room->capacity - ($room->active_allocations_count ?? 0)) }} beds free)</option>@endforeach</select></label>
            <label class="operations-field"><span>Bed label</span><input name="bed_label" value="{{ old('bed_label') }}" maxlength="40" placeholder="e.g. B2"></label>
            <label class="operations-field"><span>Allocated on</span><input name="allocated_on" type="date" value="{{ old('allocated_on', now()->toDateString()) }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Transfer or check out a resident from the table below.</span><button class="ui-button ui-button--primary" type="submit">Allocate student</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Allocations</h2><p>{{ $hostelAllocations->count() }} allocations on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Hostel / Room</th><th>Since</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($hostelAllocations as $allocation)
            <tr>
                <td><strong>{{ $allocation->student?->full_name ?: 'â€”' }}</strong><small>{{ $allocation->student?->admission_number }}</small></td>
                <td>{{ $allocation->hostel?->name }} Â· Room {{ $allocation->room?->room_number }}{{ $allocation->bed_label ? ' Â· Bed '.$allocation->bed_label : '' }}</td>
                <td>{{ $allocation->allocated_on?->format('d M Y') }}{{ $allocation->checked_out_on ? ' â†’ '.$allocation->checked_out_on->format('d M Y') : '' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $allocation->status)) }}</td>
                <td>
                    @if($allocation->status === \App\Models\HostelAllocation::STATUS_ACTIVE)
                        <form method="POST" action="{{ route('school-admin.hostel.allocations.transfer', ['allocation' => $allocation->id]) }}" class="operations-row-actions">@csrf
                            <select name="hostel_room_id" required><option value="">Transfer toâ€¦</option>@foreach($hostelRooms->where('status', 'active') as $room)<option value="{{ $room->id }}">{{ $room->hostel?->name }} Â· Room {{ $room->room_number }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Transfer</button>
                        </form>
                        <form method="POST" action="{{ route('school-admin.hostel.allocations.checkout', ['allocation' => $allocation->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Check out</button></form>
                    @else
                        <span>Checked out</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No allocations yet</strong><span>Allocate the first student using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Leave &amp; visit requests</h2><p>Record a student's leave or visit request, then approve or reject it below.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.leave-requests.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($hostelStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->admission_number }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Type</span><select name="request_type"><option value="leave">Leave</option><option value="visit">Visit</option></select></label>
            <label class="operations-field"><span>Starts on</span><input name="starts_on" type="date" value="{{ now()->toDateString() }}" required></label>
            <label class="operations-field"><span>Ends on</span><input name="ends_on" type="date" value="{{ now()->addDays(2)->toDateString() }}" required></label>
            <label class="operations-field"><span>Reason</span><input name="reason" maxlength="255" required></label>
            <label class="operations-field"><span>Guardian name</span><input name="guardian_name" maxlength="120"></label>
            <label class="operations-field"><span>Guardian contact</span><input name="guardian_contact" maxlength="120"></label>
        </div>
        <div class="operations-form-footer"><span>Requests start as pending.</span><button class="ui-button ui-button--primary" type="submit">Record request</button></div>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Type / Dates</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($hostelLeaveRequests as $leaveRequest)
            <tr>
                <td><strong>{{ $leaveRequest->student?->full_name ?: 'â€”' }}</strong></td>
                <td>{{ ucfirst($leaveRequest->request_type) }}<small>{{ $leaveRequest->starts_on?->format('d M Y') }} â†’ {{ $leaveRequest->ends_on?->format('d M Y') }}</small></td>
                <td>{{ $leaveRequest->reason }}<small>{{ trim(($leaveRequest->guardian_name ?: '').($leaveRequest->guardian_contact ? ' Â· '.$leaveRequest->guardian_contact : '')) }}</small></td>
                <td>{{ ucfirst($leaveRequest->status) }}{{ $leaveRequest->review_notes ? ' Â· '.$leaveRequest->review_notes : '' }}</td>
                <td>
                    @if($leaveRequest->status === \App\Models\HostelLeaveRequest::STATUS_PENDING)
                        <form method="POST" action="{{ route('school-admin.hostel.leave-requests.approve', ['leaveRequest' => $leaveRequest->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve</button></form>
                        <form method="POST" action="{{ route('school-admin.hostel.leave-requests.reject', ['leaveRequest' => $leaveRequest->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Reject</button></form>
                    @else
                        <span>{{ ucfirst($leaveRequest->status) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No leave requests yet</strong><span>Record a request using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'attendance')
<section class="module-card operations-form-card" id="hostel-attendance-form">
    <div class="module-card__heading"><div><h2>Mark attendance</h2><p>Marking the same student twice on one date updates the earlier record.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.attendance.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Resident</span><select name="hostel_allocation_id" required><option value="">Select resident</option>@foreach($activeAllocations as $allocation)<option value="{{ $allocation->id }}">{{ $allocation->student?->full_name }} â€” {{ $allocation->hostel?->name }} Room {{ $allocation->room?->room_number }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Date</span><input name="attendance_date" type="date" value="{{ now()->toDateString() }}" required></label>
            <label class="operations-field"><span>Status</span><select name="status"><option value="present">Present</option><option value="absent">Absent</option><option value="on_leave">On leave</option></select></label>
            <label class="operations-field"><span>In time</span><input name="in_time" type="time"></label>
            <label class="operations-field"><span>Out time</span><input name="out_time" type="time"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Only currently allocated residents can be marked.</span><button class="ui-button ui-button--primary" type="submit">Record attendance</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Attendance records</h2><p>Most recent {{ $hostelAttendance->count() }} records.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Hostel</th><th>Date</th><th>Status</th><th>In / Out</th><th>Marked by</th></tr></thead><tbody>
        @forelse($hostelAttendance as $record)
            <tr>
                <td><strong>{{ $record->student?->full_name ?: 'â€”' }}</strong></td>
                <td>{{ $record->hostel?->name ?: 'â€”' }}</td>
                <td>{{ $record->attendance_date?->format('d M Y') }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $record->status)) }}</td>
                <td>{{ trim(($record->in_time ?: 'â€”').' / '.($record->out_time ?: 'â€”')) }}</td>
                <td>{{ $record->marker?->name ?: 'â€”' }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No attendance yet</strong><span>Mark attendance using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'mess')
<section class="module-card operations-form-card" id="hostel-mess-form">
    <div class="module-card__heading"><div><h2>Publish mess menu</h2><p>Menus apply to one hostel, or to all hostels when none is selected.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.mess-menus.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Hostel</span><select name="hostel_id"><option value="">All hostels</option>@foreach($hostelHostels as $hostel)<option value="{{ $hostel->id }}">{{ $hostel->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Date</span><input name="menu_date" type="date" value="{{ now()->toDateString() }}" required></label>
            <label class="operations-field"><span>Meal</span><select name="meal_type"><option value="breakfast">Breakfast</option><option value="lunch">Lunch</option><option value="snacks">Snacks</option><option value="dinner">Dinner</option></select></label>
            <label class="operations-field"><span>Title</span><input name="title" maxlength="120" placeholder="e.g. South Indian"></label>
            <label class="operations-field"><span>Menu items</span><textarea name="items" rows="2" maxlength="5000" required></textarea></label>
            <label class="operations-field"><span>Notes</span><input name="notes" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>List dishes per item or line.</span><button class="ui-button ui-button--primary" type="submit">Publish menu</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Mess menus</h2><p>{{ $hostelMessMenus->count() }} menus on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Date / Meal</th><th>Hostel</th><th>Menu</th><th>Manage</th></tr></thead><tbody>
        @forelse($hostelMessMenus as $menu)
            <tr>
                <td><strong>{{ $menu->menu_date?->format('d M Y') }}</strong><small>{{ ucfirst($menu->meal_type) }}{{ $menu->title ? ' Â· '.$menu->title : '' }}</small></td>
                <td>{{ $menu->hostel?->name ?: 'All hostels' }}</td>
                <td>{{ \Illuminate\Support\Str::limit($menu->items, 120) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hostel.mess-menus.update', ['menu' => $menu->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Hostel<select name="hostel_id"><option value="">All hostels</option>@foreach($hostelHostels as $hostel)<option value="{{ $hostel->id }}" @selected((int) $menu->hostel_id === (int) $hostel->id)>{{ $hostel->name }}</option>@endforeach</select></label>
                            <label>Title<input name="title" value="{{ $menu->title }}" maxlength="120"></label>
                            <label>Menu items<textarea name="items" rows="2" maxlength="5000" required>{{ $menu->items }}</textarea></label>
                            <label>Notes<input name="notes" value="{{ $menu->notes }}" maxlength="255"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No menus yet</strong><span>Publish the first menu using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'complaints')
<section class="module-card operations-form-card" id="hostel-complaints-form">
    <div class="module-card__heading"><div><h2>Record complaint</h2><p>Complaints start as open and can be resolved from the table below.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.complaints.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Hostel</span><select name="hostel_id"><option value="">Any hostel</option>@foreach($hostelHostels as $hostel)<option value="{{ $hostel->id }}">{{ $hostel->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">Not student-specific</option>@foreach($hostelStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->admission_number }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Category</span><input name="category" value="general" maxlength="60"></label>
            <label class="operations-field"><span>Title</span><input name="title" maxlength="180" required></label>
            <label class="operations-field"><span>Description</span><textarea name="description" rows="2" maxlength="5000" required></textarea></label>
        </div>
        <div class="operations-form-footer"><span>Recorded by the signed-in user.</span><button class="ui-button ui-button--primary" type="submit">Record complaint</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Complaints</h2><p>{{ $hostelComplaints->count() }} complaints on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Complaint</th><th>Status</th><th>Resolution</th><th>Actions</th></tr></thead><tbody>
        @forelse($hostelComplaints as $complaint)
            <tr>
                <td><strong>{{ $complaint->title }}</strong><small>{{ ucfirst($complaint->category) }} Â· {{ $complaint->hostel?->name ?: 'Hostel' }}{{ $complaint->student?->full_name ? ' Â· '.$complaint->student->full_name : '' }} Â· {{ \Illuminate\Support\Str::limit($complaint->description, 80) }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $complaint->status)) }}</td>
                <td>{{ $complaint->resolution ?: 'â€”' }}<small>{{ $complaint->resolved_at?->format('d M Y') }} {{ $complaint->resolver?->name }}</small></td>
                <td>
                    @if(in_array($complaint->status, ['open', 'in_progress'], true))
                        <form method="POST" action="{{ route('school-admin.hostel.complaints.resolve', ['complaint' => $complaint->id]) }}" class="operations-row-actions">@csrf<textarea name="resolution" rows="1" maxlength="5000" placeholder="Resolutionâ€¦" required></textarea><button class="operations-row-button" type="submit">Resolve</button></form>
                        <form method="POST" action="{{ route('school-admin.hostel.complaints.update', ['complaint' => $complaint->id]) }}" class="operations-row-actions">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $complaint->status === 'open' ? 'in_progress' : 'closed' }}"><button class="operations-row-button" type="submit">{{ $complaint->status === 'open' ? 'Start work' : 'Close' }}</button></form>
                    @else
                        <span>{{ ucfirst($complaint->status) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No complaints yet</strong><span>Record a complaint using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'hr')
            @php
    $hrEmployees = $hrEmployees ?? collect();
    $hrDesignations = $hrDesignations ?? collect();
    $hrOnboardings = $hrOnboardings ?? collect();
    $hrOffboardings = $hrOffboardings ?? collect();
    $hrCertifications = $hrCertifications ?? collect();
    $hrLeaves = $hrLeaves ?? collect();
    $hrJobOpenings = $hrJobOpenings ?? collect();
    $hrJobApplications = $hrJobApplications ?? collect();
    $hrSelectedEmployee = $hrSelectedEmployee ?? null;
    $hrDepartments = $departments ?? collect();
@endphp

@if ($screen === 'employee-profile')
<section class="module-card operations-form-card" id="hr-employee-profile-form">
    <div class="module-card__heading"><div><h2>Employee profile</h2><p>Select an employee to view department, designation, certifications and HR cases.</p></div></div>
    <form class="operations-form" method="GET" action="{{ route('school-admin.operations.screen', ['module' => 'hr', 'screen' => 'employee-profile']) }}">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="employee_id">@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected($hrSelectedEmployee && (int) $hrSelectedEmployee->id === (int) $employee->id)>{{ $employee->name }} ({{ ucfirst(str_replace('_', ' ', $employee->role)) }})</option>@endforeach</select></label>
        </div>
        <div class="operations-form-footer"><span>Profiles are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">View profile</button></div>
    </form>
</section>

@if ($hrSelectedEmployee)
<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>{{ $hrSelectedEmployee->name }}</h2><p>{{ $hrSelectedEmployee->email }}</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Role</th><th>Department</th><th>Designation</th><th>Status</th><th>Certifications</th><th>Leave requests</th></tr></thead><tbody>
        <tr><td>{{ ucfirst(str_replace('_', ' ', $hrSelectedEmployee->role)) }}</td><td>{{ $hrSelectedEmployee->department?->name ?: 'â€”' }}</td><td>{{ $hrSelectedEmployee->designation?->name ?: $hrSelectedEmployee->teacherProfile?->designation ?: 'â€”' }}</td><td>{{ $hrSelectedEmployee->is_active ? 'Active' : 'Disabled' }}</td><td>{{ $hrSelectedEmployee->certifications->count() }}</td><td>{{ $hrSelectedEmployee->leaveApplications->count() }}</td></tr>
    </tbody></table></div>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Update employee</h2><p>Assignment changes sync the teacher designation where a teacher profile exists.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.employees.update', ['user' => $hrSelectedEmployee->id]) }}">
        @csrf @method('PATCH')
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name', $hrSelectedEmployee->name) }}" maxlength="255" required></label>
            <label class="operations-field"><span>Email</span><input type="email" name="email" value="{{ old('email', $hrSelectedEmployee->email) }}" maxlength="255" required></label>
            <label class="operations-field"><span>Department</span><select name="department_id"><option value="">No department</option>@foreach($hrDepartments as $department)<option value="{{ $department->id }}" @selected((int) old('department_id', $hrSelectedEmployee->department_id) === (int) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Designation</span><select name="designation_id"><option value="">No designation</option>@foreach($hrDesignations as $designation)<option value="{{ $designation->id }}" @selected((int) old('designation_id', $hrSelectedEmployee->designation_id) === (int) $designation->id)>{{ $designation->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Account</span><select name="is_active"><option value="1" @selected($hrSelectedEmployee->is_active)>Active</option><option value="0" @selected(! $hrSelectedEmployee->is_active)>Disabled</option></select></label>
        </div>
        <div class="operations-form-footer"><span>Disabling blocks login without deleting records.</span><button class="ui-button ui-button--primary" type="submit">Save employee</button></div>
    </form>
</section>

<section class="module-card operations-form-card" id="hr-certifications-form">
    <div class="module-card__heading"><div><h2>Add certification</h2><p>Record professional certifications held by {{ $hrSelectedEmployee->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.certifications.store') }}">
        @csrf
        <input type="hidden" name="user_id" value="{{ $hrSelectedEmployee->id }}">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Issuer</span><input name="issuer" value="{{ old('issuer') }}" maxlength="180"></label>
            <label class="operations-field"><span>Issued on</span><input type="date" name="issued_on" value="{{ old('issued_on') }}"></label>
            <label class="operations-field"><span>Expires on</span><input type="date" name="expires_on" value="{{ old('expires_on') }}"></label>
            <label class="operations-field"><span>Credential ID</span><input name="credential_id" value="{{ old('credential_id') }}" maxlength="120"></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Expiry cannot precede the issue date.</span><button class="ui-button ui-button--primary" type="submit">Add certification</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Certifications</h2><p>{{ $hrCertifications->where('user_id', $hrSelectedEmployee->id)->count() }} certifications on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Title</th><th>Issuer</th><th>Issued</th><th>Expires</th><th>Credential</th><th>Manage</th></tr></thead><tbody>
        @forelse($hrSelectedEmployee->certifications as $certification)
            <tr>
                <td><strong>{{ $certification->title }}</strong><small>{{ $certification->isExpired() ? 'Expired' : 'Current' }}</small></td>
                <td>{{ $certification->issuer ?: 'â€”' }}</td>
                <td>{{ $certification->issued_on?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ $certification->expires_on?->format('d M Y') ?: 'No expiry' }}</td>
                <td>{{ $certification->credential_id ?: 'â€”' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hr.certifications.update', ['certification' => $certification->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Title<input name="title" value="{{ $certification->title }}" maxlength="180" required></label>
                            <label>Issuer<input name="issuer" value="{{ $certification->issuer }}" maxlength="180"></label>
                            <label>Issued on<input type="date" name="issued_on" value="{{ $certification->issued_on?->format('Y-m-d') }}"></label>
                            <label>Expires on<input type="date" name="expires_on" value="{{ $certification->expires_on?->format('Y-m-d') }}"></label>
                            <label>Credential ID<input name="credential_id" value="{{ $certification->credential_id }}" maxlength="120"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No certifications yet</strong><span>Add the first certification using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@else
<section class="module-card operations-list-card"><div class="operations-empty"><strong>No employees yet</strong><span>Create an employee to populate HR profiles.</span></div></section>
@endif
@endif

@if ($screen === 'designations')
<section class="module-card operations-form-card" id="hr-designations-form">
    <div class="module-card__heading"><div><h2>Add designation</h2><p>Designation names must be unique within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.designations.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="40"></label>
            <label class="operations-field"><span>Department</span><select name="department_id"><option value="">School-wide</option>@foreach($hrDepartments as $department)<option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Assign designations to employees from the row actions below.</span><button class="ui-button ui-button--primary" type="submit">Add designation</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Designations</h2><p>{{ $hrDesignations->count() }} designations on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Designation</th><th>Department</th><th>Employees</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hrDesignations as $designation)
            <tr>
                <td><strong>{{ $designation->name }}</strong><small>{{ $designation->code ?: $designation->description ?: 'No code recorded' }}</small></td>
                <td>{{ $designation->department?->name ?: 'School-wide' }}</td>
                <td>{{ $designation->users_count }}</td>
                <td>{{ $designation->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hr.designations.update', ['designation' => $designation->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $designation->name }}" maxlength="120" required></label>
                            <label>Code<input name="code" value="{{ $designation->code }}" maxlength="40"></label>
                            <label>Department<select name="department_id"><option value="">School-wide</option>@foreach($hrDepartments as $department)<option value="{{ $department->id }}" @selected((int) $designation->department_id === (int) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
                            <label>Active<select name="is_active"><option value="1" @selected($designation->is_active)>Active</option><option value="0" @selected(! $designation->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <details class="operations-record-menu"><summary class="operations-row-button">Assign</summary>
                        <form method="POST" action="{{ route('school-admin.hr.designations.assign', ['designation' => $designation->id]) }}" class="operations-record-edit">@csrf
                            <label>Employee<select name="user_id" required>@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected((int) $designation->users->first()?->id === (int) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
                            <button class="ui-button ui-button--primary" type="submit">Assign designation</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No designations yet</strong><span>Add the first designation using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'onboarding')
<section class="module-card operations-form-card" id="hr-onboarding-form">
    <div class="module-card__heading"><div><h2>Start onboarding</h2><p>Each employee can have one open onboarding case at a time.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.onboardings.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="user_id" required><option value="">Select employee</option>@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('user_id') === (string) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Mentor</span><select name="mentor_user_id"><option value="">No mentor</option>@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('mentor_user_id') === (string) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Job application</span><select name="job_application_id"><option value="">None</option>@foreach($hrJobApplications as $application)<option value="{{ $application->id }}" @selected((string) old('job_application_id') === (string) $application->id)>{{ $application->candidate_name }} â€” {{ $application->jobOpening?->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Start date</span><input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}"></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Completing every required task closes the case automatically.</span><button class="ui-button ui-button--primary" type="submit">Start onboarding</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Onboarding cases</h2><p>{{ $hrOnboardings->count() }} cases on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Mentor</th><th>Progress</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hrOnboardings as $onboarding)
            <tr>
                <td><strong>{{ $onboarding->user?->name ?: 'Employee' }}</strong><small>Starts {{ $onboarding->start_date?->format('d M Y') ?: 'â€”' }}</small></td>
                <td>{{ $onboarding->mentor?->name ?: 'â€”' }}</td>
                <td>{{ $onboarding->completedRequiredTasks() }}/{{ $onboarding->requiredTasksTotal() }} required done Â· {{ $onboarding->tasks->count() }} tasks</td>
                <td>{{ ucfirst(str_replace('_', ' ', $onboarding->status)) }}</td>
                <td>
                    @foreach($onboarding->tasks as $task)
                        <span>{{ $task->title }} ({{ ucfirst($task->status) }})</span>
                        @if ($task->status === \App\Models\OnboardingTask::STATUS_PENDING)
                            <form method="POST" action="{{ route('school-admin.hr.onboarding-tasks.complete', ['task' => $task->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Complete</button></form>
                        @endif
                    @endforeach
                    <details class="operations-record-menu"><summary class="operations-row-button">Add task</summary>
                        <form method="POST" action="{{ route('school-admin.hr.onboardings.tasks.store', ['onboarding' => $onboarding->id]) }}" class="operations-record-edit">@csrf
                            <label>Title<input name="title" maxlength="180" required></label>
                            <label>Category<input name="category" maxlength="60"></label>
                            <label>Required<select name="is_required"><option value="1">Required</option><option value="0">Optional</option></select></label>
                            <label>Due date<input type="date" name="due_date"></label>
                            <button class="ui-button ui-button--primary" type="submit">Add task</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No onboarding cases yet</strong><span>Start the first case using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'recruitment')
<section class="module-card operations-form-card" id="hr-recruitment-form">
    <div class="module-card__heading"><div><h2>Create job opening</h2><p>Open vacancies accept applications until their deadline.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.job-openings.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Department</span><select name="department_id"><option value="">School-wide</option>@foreach($hrDepartments as $department)<option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Employment type</span><select name="employment_type">@foreach(\App\Models\JobOpening::EMPLOYMENT_TYPES as $type)<option value="{{ $type }}" @selected(old('employment_type', 'full_time') === $type)>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Status</span><select name="status">@foreach(\App\Models\JobOpening::STATUSES as $status)<option value="{{ $status }}" @selected(old('status', 'draft') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Application deadline</span><input type="date" name="application_deadline" value="{{ old('application_deadline') }}"></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3" maxlength="5000">{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Applications can only be recorded against open vacancies.</span><button class="ui-button ui-button--primary" type="submit">Create opening</button></div>
    </form>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Record application</h2><p>Capture a candidate application against an open vacancy.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.job-applications.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Vacancy</span><select name="job_opening_id" required><option value="">Select vacancy</option>@foreach($hrJobOpenings as $opening)<option value="{{ $opening->id }}" @selected((string) old('job_opening_id') === (string) $opening->id)>{{ $opening->title }} ({{ ucfirst($opening->status) }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Candidate name</span><input name="candidate_name" value="{{ old('candidate_name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" maxlength="180"></label>
            <label class="operations-field"><span>Phone</span><input name="phone" value="{{ old('phone') }}" maxlength="60"></label>
            <label class="operations-field"><span>Applied on</span><input type="date" name="applied_at" value="{{ old('applied_at', now()->toDateString()) }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Applications move forward through screening, interview, offer and hire.</span><button class="ui-button ui-button--primary" type="submit">Record application</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Vacancies &amp; applications</h2><p>{{ $hrJobApplications->count() }} applications on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Vacancy</th><th>Applications</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hrJobOpenings as $opening)
            <tr>
                <td><strong>{{ $opening->title }}</strong><small>{{ ucfirst(str_replace('_', ' ', $opening->employment_type)) }}{{ $opening->department ? ' Â· '.$opening->department->name : '' }}</small></td>
                <td>{{ $opening->applications_count }}</td>
                <td>{{ ucfirst($opening->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hr.job-openings.update', ['opening' => $opening->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Title<input name="title" value="{{ $opening->title }}" maxlength="180" required></label>
                            <label>Status<select name="status">@foreach(\App\Models\JobOpening::STATUSES as $status)<option value="{{ $status }}" @selected($opening->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                            <label>Deadline<input type="date" name="application_deadline" value="{{ $opening->application_deadline?->format('Y-m-d') }}"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No vacancies yet</strong><span>Create the first opening using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Candidate</th><th>Vacancy</th><th>Status</th><th>Advance</th></tr></thead><tbody>
        @forelse($hrJobApplications as $application)
            <tr>
                <td><strong>{{ $application->candidate_name }}</strong><small>{{ $application->email ?: $application->phone ?: 'No contact' }}</small></td>
                <td>{{ $application->jobOpening?->title ?: 'â€”' }}</td>
                <td>{{ ucfirst($application->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.hr.job-applications.advance', ['application' => $application->id]) }}" class="operations-inline-form">@csrf
                        <select name="status" aria-label="New status">@foreach(\App\Models\JobApplication::STATUSES as $status)<option value="{{ $status }}" @selected($application->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Move</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No applications yet</strong><span>Record the first application using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'leave')
<section class="module-card operations-form-card" id="hr-leave-form">
    <div class="module-card__heading"><div><h2>Record leave request</h2><p>Leave requests start as pending and await HR review.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.leaves.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="employee_id" required><option value="">Select employee</option>@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('employee_id') === (string) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Leave type</span><input name="leave_type" value="{{ old('leave_type') }}" maxlength="50" required></label>
            <label class="operations-field"><span>Starts on</span><input type="date" name="starts_on" value="{{ old('starts_on') }}" required></label>
            <label class="operations-field"><span>Ends on</span><input type="date" name="ends_on" value="{{ old('ends_on') }}" required></label>
            <label class="operations-field operations-field--wide"><span>Reason</span><textarea name="reason" rows="3" maxlength="2000" required>{{ old('reason') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Review decisions are recorded against each request below.</span><button class="ui-button ui-button--primary" type="submit">Record leave</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Leave requests</h2><p>{{ $hrLeaves->count() }} requests on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Type</th><th>Period</th><th>Status</th><th>Review</th></tr></thead><tbody>
        @forelse($hrLeaves as $leave)
            <tr>
                <td><strong>{{ $leave->employee?->name ?: 'Employee' }}</strong><small>{{ $leave->employee?->department?->name ?: 'â€”' }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $leave->leave_type)) }}<small>{{ $leave->reason }}</small></td>
                <td>{{ $leave->starts_on?->format('d M Y') }} â€“ {{ $leave->ends_on?->format('d M Y') }}</td>
                <td>{{ ucfirst($leave->status) }}</td>
                <td>
                    @if ($leave->status === 'pending')
                        <form method="POST" action="{{ route('school-admin.hr.leaves.review', ['leave' => $leave->id]) }}" class="operations-inline-form">@csrf
                            <input name="review_note" maxlength="2000" placeholder="Review note" aria-label="Review note">
                            <button class="operations-row-button" type="submit" name="decision" value="approved">Approve</button>
                            <button class="operations-row-button" type="submit" name="decision" value="rejected">Reject</button>
                        </form>
                    @else
                        <span>{{ $leave->review_note ?: 'Reviewed' }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No leave requests yet</strong><span>Record the first request using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'offboarding')
<section class="module-card operations-form-card" id="hr-offboarding-form">
    <div class="module-card__heading"><div><h2>Initiate offboarding</h2><p>Completing an approved case disables the employee login.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.offboardings.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="user_id" required><option value="">Select employee</option>@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('user_id') === (string) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Reason</span><input name="reason" value="{{ old('reason') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Last working day</span><input type="date" name="last_working_day" value="{{ old('last_working_day') }}" required></label>
            <label class="operations-field operations-field--wide"><span>Exit interview notes</span><textarea name="exit_interview_notes" rows="2" maxlength="5000">{{ old('exit_interview_notes') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Handover notes</span><textarea name="handover_notes" rows="2" maxlength="5000">{{ old('handover_notes') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Clearance notes</span><textarea name="clearance_notes" rows="2" maxlength="5000">{{ old('clearance_notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Only one open case per employee.</span><button class="ui-button ui-button--primary" type="submit">Initiate offboarding</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Offboarding cases</h2><p>{{ $hrOffboardings->count() }} cases on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Reason</th><th>Last day</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hrOffboardings as $offboarding)
            <tr>
                <td><strong>{{ $offboarding->user?->name ?: 'Employee' }}</strong><small>{{ $offboarding->user?->email ?: '' }}</small></td>
                <td>{{ $offboarding->reason }}</td>
                <td>{{ $offboarding->last_working_day?->format('d M Y') }}</td>
                <td>{{ ucfirst($offboarding->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Notes</summary>
                        <form method="POST" action="{{ route('school-admin.hr.offboardings.update', ['offboarding' => $offboarding->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Exit interview<textarea name="exit_interview_notes" rows="2" maxlength="5000">{{ $offboarding->exit_interview_notes }}</textarea></label>
                            <label>Handover<textarea name="handover_notes" rows="2" maxlength="5000">{{ $offboarding->handover_notes }}</textarea></label>
                            <label>Clearance<textarea name="clearance_notes" rows="2" maxlength="5000">{{ $offboarding->clearance_notes }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save notes</button>
                        </form>
                    </details>
                    @if ($offboarding->status === \App\Models\EmployeeOffboarding::STATUS_PENDING)
                        <form method="POST" action="{{ route('school-admin.hr.offboardings.approve', ['offboarding' => $offboarding->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Approve</button></form>
                    @endif
                    @if ($offboarding->status === \App\Models\EmployeeOffboarding::STATUS_APPROVED)
                        <form method="POST" action="{{ route('school-admin.hr.offboardings.complete', ['offboarding' => $offboarding->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Complete</button></form>
                    @endif
                    @if (in_array($offboarding->status, \App\Models\EmployeeOffboarding::OPEN_STATUSES, true))
                        <form method="POST" action="{{ route('school-admin.hr.offboardings.cancel', ['offboarding' => $offboarding->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No offboarding cases yet</strong><span>Initiate the first case using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'front-office')
            @php
    $foEnquiries = $foEnquiries ?? collect();
    $foVisitorPasses = $foVisitorPasses ?? collect();
    $foAppointments = $foAppointments ?? collect();
    $foComplaints = $foComplaints ?? collect();
    $foCorrespondence = $foCorrespondence ?? collect();
    $foPickupRequests = $foPickupRequests ?? collect();
    $foStudents = $foStudents ?? collect();
    $foUsers = $foUsers ?? collect();
    $foBranches = $school->branches ?? collect();
@endphp

@if ($screen === 'enquiries')
<section class="module-card operations-form-card" id="front-office-enquiries-form">
    <div class="module-card__heading"><div><h2>Record enquiry</h2><p>New enquiries start in the New status for follow-up.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.enquiries.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student / child name</span><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Guardian name</span><input name="guardian_name" value="{{ old('guardian_name') }}" maxlength="255"></label>
            <label class="operations-field"><span>Contact</span><input name="contact" value="{{ old('contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Class sought</span><input name="class_name" value="{{ old('class_name') }}" maxlength="50"></label>
            <label class="operations-field"><span>Source</span><input name="source" value="{{ old('source') }}" maxlength="50"></label>
            <label class="operations-field"><span>Branch</span><select name="branch_id"><option value="">No branch</option>@foreach($foBranches as $branch)<option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Follow up at</span><input type="datetime-local" name="follow_up_at" value="{{ old('follow_up_at') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="5000"></label>
        </div>
        <div class="operations-form-footer"><span>Move enquiries through contacted, visited, applied and converted.</span><button class="ui-button ui-button--primary" type="submit">Record enquiry</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Admission enquiries</h2><p>{{ $foEnquiries->count() }} enquiries on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Enquiry</th><th>Guardian</th><th>Class</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foEnquiries as $enquiry)
            <tr>
                <td><strong>{{ $enquiry->name }}</strong><small>{{ $enquiry->contact ?: 'No contact recorded' }}</small></td>
                <td>{{ $enquiry->guardian_name ?: 'â€”' }}</td>
                <td>{{ $enquiry->class_name ?: 'â€”' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $enquiry->status)) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.front-office.enquiries.update', ['enquiry' => $enquiry->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $enquiry->name }}" maxlength="255" required></label>
                            <label>Guardian<input name="guardian_name" value="{{ $enquiry->guardian_name }}" maxlength="255"></label>
                            <label>Contact<input name="contact" value="{{ $enquiry->contact }}" maxlength="80"></label>
                            <label>Class<input name="class_name" value="{{ $enquiry->class_name }}" maxlength="50"></label>
                            <label>Follow up<input type="datetime-local" name="follow_up_at" value="{{ $enquiry->follow_up_at?->format('Y-m-d\TH:i') }}"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.front-office.enquiries.status', ['enquiry' => $enquiry->id]) }}" class="operations-inline-form">@csrf
                        <select name="status" aria-label="New status">@foreach(\App\Models\AdmissionEnquiry::STATUSES as $status)<option value="{{ $status }}" @selected($enquiry->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Move</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No enquiries yet</strong><span>Record the first enquiry using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'visitors')
<section class="module-card operations-form-card" id="front-office-visitors-form">
    <div class="module-card__heading"><div><h2>Issue visitor pass</h2><p>Pass numbers are generated automatically when left blank.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.visitor-passes.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Visitor name</span><input name="visitor_name" value="{{ old('visitor_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Contact</span><input name="contact" value="{{ old('contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Purpose</span><input name="purpose" value="{{ old('purpose') }}" maxlength="255"></label>
            <label class="operations-field"><span>Host</span><select name="host_user_id"><option value="">No host</option>@foreach($foUsers as $user)<option value="{{ $user->id }}" @selected((string) old('host_user_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">No student</option>@foreach($foStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Expected at</span><input type="datetime-local" name="expected_at" value="{{ old('expected_at') }}"></label>
            <label class="operations-field"><span>Pass number</span><input name="pass_number" value="{{ old('pass_number') }}" maxlength="40"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Check visitors in at the gate and out on departure.</span><button class="ui-button ui-button--primary" type="submit">Issue pass</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Visitor passes</h2><p>{{ $foVisitorPasses->count() }} passes on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Visitor</th><th>Host / student</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foVisitorPasses as $pass)
            <tr>
                <td><strong>{{ $pass->visitor_name }}</strong><small>{{ $pass->pass_number }}{{ $pass->purpose ? ' Â· '.$pass->purpose : '' }}</small></td>
                <td>{{ $pass->host?->name ?: ($pass->student?->full_name ?? 'â€”') }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $pass->status)) }}</td>
                <td>
                    @if ($pass->status === \App\Models\VisitorPass::STATUS_EXPECTED)
                        <form method="POST" action="{{ route('school-admin.front-office.visitor-passes.check-in', ['pass' => $pass->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Check in</button></form>
                        <form method="POST" action="{{ route('school-admin.front-office.visitor-passes.cancel', ['pass' => $pass->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                    @endif
                    @if ($pass->status === \App\Models\VisitorPass::STATUS_CHECKED_IN)
                        <form method="POST" action="{{ route('school-admin.front-office.visitor-passes.check-out', ['pass' => $pass->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Check out</button></form>
                    @endif
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.front-office.visitor-passes.update', ['pass' => $pass->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Visitor<input name="visitor_name" value="{{ $pass->visitor_name }}" maxlength="120" required></label>
                            <label>Purpose<input name="purpose" value="{{ $pass->purpose }}" maxlength="255"></label>
                            <label>Contact<input name="contact" value="{{ $pass->contact }}" maxlength="80"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No visitor passes yet</strong><span>Issue the first pass using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'appointments')
<section class="module-card operations-form-card" id="front-office-appointments-form">
    <div class="module-card__heading"><div><h2>Request appointment</h2><p>Appointments start as requested and can be confirmed by staff.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.appointments.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Requester name</span><input name="requester_name" value="{{ old('requester_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Requester contact</span><input name="requester_contact" value="{{ old('requester_contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Requester type</span><select name="requester_type">@foreach(\App\Models\FrontOfficeAppointment::REQUESTER_TYPES as $type)<option value="{{ $type }}" @selected(old('requester_type', 'parent') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">No student</option>@foreach($foStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Host</span><select name="host_user_id"><option value="">No host</option>@foreach($foUsers as $user)<option value="{{ $user->id }}" @selected((string) old('host_user_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Scheduled at</span><input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" required></label>
            <label class="operations-field"><span>Ends at</span><input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}"></label>
            <label class="operations-field operations-field--wide"><span>Purpose</span><input name="purpose" value="{{ old('purpose') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>End time cannot precede the start time.</span><button class="ui-button ui-button--primary" type="submit">Request appointment</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Appointments</h2><p>{{ $foAppointments->count() }} appointments on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Appointment</th><th>Host</th><th>Scheduled</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foAppointments as $appointment)
            <tr>
                <td><strong>{{ $appointment->title }}</strong><small>{{ $appointment->requester_name }}{{ $appointment->student ? ' Â· '.$appointment->student->full_name : '' }}</small></td>
                <td>{{ $appointment->host?->name ?: 'â€”' }}</td>
                <td>{{ $appointment->scheduled_at?->format('d M Y H:i') }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $appointment->status)) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.front-office.appointments.status', ['appointment' => $appointment->id]) }}" class="operations-inline-form">@csrf
                        <select name="status" aria-label="New status">@foreach(\App\Models\FrontOfficeAppointment::STATUSES as $status)<option value="{{ $status }}" @selected($appointment->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Move</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No appointments yet</strong><span>Request the first appointment using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'complaints')
<section class="module-card operations-form-card" id="front-office-complaints-form">
    <div class="module-card__heading"><div><h2>Record complaint</h2><p>Complaint numbers are generated automatically when left blank.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.complaints.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Complainant name</span><input name="complainant_name" value="{{ old('complainant_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Contact</span><input name="contact" value="{{ old('contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Category</span><input name="category" value="{{ old('category', 'general') }}" maxlength="60"></label>
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">No student</option>@foreach($foStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Assign to</span><select name="assigned_to"><option value="">Unassigned</option>@foreach($foUsers as $user)<option value="{{ $user->id }}" @selected((string) old('assigned_to') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3" maxlength="5000" required>{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Assigning a complaint moves it to In progress.</span><button class="ui-button ui-button--primary" type="submit">Record complaint</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Complaints</h2><p>{{ $foComplaints->count() }} complaints on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Complaint</th><th>Assignee</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foComplaints as $complaint)
            <tr>
                <td><strong>{{ $complaint->subject }}</strong><small>{{ $complaint->complaint_number }} Â· {{ $complaint->complainant_name }}</small></td>
                <td>{{ $complaint->assignee?->name ?: 'Unassigned' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $complaint->status)) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.front-office.complaints.assign', ['complaint' => $complaint->id]) }}" class="operations-inline-form">@csrf
                        <select name="assigned_to" aria-label="Assign to">@foreach($foUsers as $user)<option value="{{ $user->id }}" @selected((int) $complaint->assigned_to === (int) $user->id)>{{ $user->name }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Assign</button>
                    </form>
                    @if ($complaint->status === \App\Models\FrontOfficeComplaint::STATUS_IN_PROGRESS)
                        <details class="operations-record-menu"><summary class="operations-row-button">Resolve</summary>
                            <form method="POST" action="{{ route('school-admin.front-office.complaints.resolve', ['complaint' => $complaint->id]) }}" class="operations-record-edit">@csrf
                                <label>Resolution<textarea name="resolution" rows="3" maxlength="5000" required></textarea></label>
                                <button class="ui-button ui-button--primary" type="submit">Resolve complaint</button>
                            </form>
                        </details>
                    @endif
                    @if (! in_array($complaint->status, [\App\Models\FrontOfficeComplaint::STATUS_CLOSED, \App\Models\FrontOfficeComplaint::STATUS_REJECTED], true))
                        <form method="POST" action="{{ route('school-admin.front-office.complaints.status', ['complaint' => $complaint->id]) }}" class="operations-inline-form">@csrf
                            <select name="status" aria-label="New status">@foreach(\App\Models\FrontOfficeComplaint::STATUSES as $status)<option value="{{ $status }}" @selected($complaint->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Move</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No complaints yet</strong><span>Record the first complaint using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'correspondence')
<section class="module-card operations-form-card" id="front-office-correspondence-form">
    <div class="module-card__heading"><div><h2>File correspondence</h2><p>Reference numbers are generated automatically when left blank.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.correspondence.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Correspondent</span><input name="correspondent_name" value="{{ old('correspondent_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Contact</span><input name="contact" value="{{ old('contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Direction</span><select name="direction">@foreach(\App\Models\CorrespondenceRecord::DIRECTIONS as $direction)<option value="{{ $direction }}" @selected(old('direction', 'inbound') === $direction)>{{ ucfirst($direction) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Channel</span><select name="channel">@foreach(\App\Models\CorrespondenceRecord::CHANNELS as $channel)<option value="{{ $channel }}" @selected(old('channel', 'letter') === $channel)>{{ ucfirst($channel) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Reference number</span><input name="reference_number" value="{{ old('reference_number') }}" maxlength="60"></label>
            <label class="operations-field"><span>Date</span><input type="date" name="correspondent_date" value="{{ old('correspondent_date', now()->toDateString()) }}"></label>
            <label class="operations-field"><span>Status</span><select name="status">@foreach(\App\Models\CorrespondenceRecord::STATUSES as $status)<option value="{{ $status }}" @selected(old('status', 'filed') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Summary</span><textarea name="summary" rows="3" maxlength="5000">{{ old('summary') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Mark items Action required when a reply is owed.</span><button class="ui-button ui-button--primary" type="submit">File correspondence</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Correspondence register</h2><p>{{ $foCorrespondence->count() }} records on file.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Reference</th><th>Correspondent</th><th>Date</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foCorrespondence as $record)
            <tr>
                <td><strong>{{ $record->subject }}</strong><small>{{ $record->reference_number }} Â· {{ ucfirst($record->direction) }} Â· {{ ucfirst($record->channel) }}</small></td>
                <td>{{ $record->correspondent_name }}</td>
                <td>{{ $record->correspondent_date?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $record->status)) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.front-office.correspondence.update', ['record' => $record->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Subject<input name="subject" value="{{ $record->subject }}" maxlength="180" required></label>
                            <label>Status<select name="status">@foreach(\App\Models\CorrespondenceRecord::STATUSES as $status)<option value="{{ $status }}" @selected($record->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <label>Summary<textarea name="summary" rows="3" maxlength="5000">{{ $record->summary }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No correspondence filed yet</strong><span>File the first record using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'pickup-authorization')
<section class="module-card operations-form-card" id="front-office-pickup-authorization-form">
    <div class="module-card__heading"><div><h2>Request pickup authorization</h2><p>Requests start as pending and await staff review.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.pickup-requests.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($foStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Requested by</span><input name="requested_by_name" value="{{ old('requested_by_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Contact</span><input name="contact" value="{{ old('contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Authorized person</span><input name="authorized_person_name" value="{{ old('authorized_person_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Relationship</span><input name="relationship" value="{{ old('relationship') }}" maxlength="80"></label>
            <label class="operations-field"><span>Requested date</span><input type="date" name="requested_date" value="{{ old('requested_date', now()->toDateString()) }}"></label>
            <label class="operations-field operations-field--wide"><span>Reason</span><input name="reason" value="{{ old('reason') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Approved requests can be marked completed after pickup.</span><button class="ui-button ui-button--primary" type="submit">Record request</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Pickup authorization requests</h2><p>{{ $foPickupRequests->count() }} requests on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Authorized person</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foPickupRequests as $request)
            <tr>
                <td><strong>{{ $request->student?->full_name ?: 'Student' }}</strong><small>Requested by {{ $request->requested_by_name }}</small></td>
                <td>{{ $request->authorized_person_name }}{{ $request->relationship ? ' Â· '.$request->relationship : '' }}</td>
                <td>{{ ucfirst($request->status) }}</td>
                <td>
                    @if ($request->status === \App\Models\PickupChangeRequest::STATUS_PENDING)
                        <form method="POST" action="{{ route('school-admin.front-office.pickup-requests.review', ['pickup' => $request->id]) }}" class="operations-inline-form">@csrf
                            <input name="review_notes" maxlength="255" placeholder="Review note" aria-label="Review note">
                            <button class="operations-row-button" type="submit" name="decision" value="approved">Approve</button>
                            <button class="operations-row-button" type="submit" name="decision" value="rejected">Reject</button>
                        </form>
                    @endif
                    @if ($request->status === \App\Models\PickupChangeRequest::STATUS_APPROVED)
                        <form method="POST" action="{{ route('school-admin.front-office.pickup-requests.complete', ['pickup' => $request->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Mark completed</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No pickup requests yet</strong><span>Record the first request using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'communication')
            @php
    $commAnnouncements = $commAnnouncements ?? collect();
    $commTemplates = $commTemplates ?? collect();
    $commMessages = $commMessages ?? collect();
    $commDeliveries = $commDeliveries ?? collect();
    $commInbox = $commInbox ?? collect();
    $commPreviews = $commPreviews ?? [];
@endphp

@if ($screen === 'announcements')
<section class="module-card operations-form-card" id="communication-announcements-form">
    <div class="module-card__heading"><div><h2>Compose announcement</h2><p>Drafts can be published when ready; publishing stamps the publish time.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.communication.announcements.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Audience</span><select name="audience">@foreach(\App\Models\Announcement::AUDIENCES as $audience)<option value="{{ $audience }}" @selected(old('audience', 'all') === $audience)>{{ ucfirst($audience) }} ({{ $commPreviews[$audience]['total'] ?? 0 }} recipients)</option>@endforeach</select></label>
            <label class="operations-field"><span>Status</span><select name="status"><option value="draft">Draft</option><option value="published" @selected(old('status') === 'published')>Publish now</option></select></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="body" rows="4" maxlength="10000" required>{{ old('body') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Audience counts reflect active students, parents and staff.</span><button class="ui-button ui-button--primary" type="submit">Save announcement</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Announcements</h2><p>{{ $commAnnouncements->count() }} announcements on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Announcement</th><th>Audience</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commAnnouncements as $announcement)
            <tr>
                <td><strong>{{ $announcement->title }}</strong><small>{{ $announcement->published_at ? 'Published '.$announcement->published_at->format('d M Y') : 'Not published' }}</small></td>
                <td>{{ ucfirst($announcement->audience) }} ({{ $commPreviews[$announcement->audience]['total'] ?? 0 }})</td>
                <td>{{ ucfirst($announcement->status) }}</td>
                <td>
                    @if ($announcement->status === \App\Models\Announcement::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.communication.announcements.publish', ['announcement' => $announcement->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Publish</button></form>
                    @endif
                    @if ($announcement->status === \App\Models\Announcement::STATUS_PUBLISHED)
                        <form method="POST" action="{{ route('school-admin.communication.announcements.archive', ['announcement' => $announcement->id]) }}" class="operations-inline-form" data-confirm="Archive this announcement? It will no longer be shown to recipients." data-confirm-action="Archive">@csrf<button class="operations-row-button" type="submit">Archive</button></form>
                    @endif
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.communication.announcements.update', ['announcement' => $announcement->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Title<input name="title" value="{{ $announcement->title }}" maxlength="180" required></label>
                            <label>Audience<select name="audience">@foreach(\App\Models\Announcement::AUDIENCES as $audience)<option value="{{ $audience }}" @selected($announcement->audience === $audience)>{{ ucfirst($audience) }}</option>@endforeach</select></label>
                            <label>Body<textarea name="body" rows="4" maxlength="10000" required>{{ $announcement->body }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No announcements yet</strong><span>Compose the first announcement using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'inbox')
<section class="module-card operations-form-card" id="communication-inbox-form">
    <div class="module-card__heading"><div><h2>Inbox</h2><p>Messages delivered to your account.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Message</th><th>Channel</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commInbox as $delivery)
            <tr>
                <td><strong>{{ $delivery->message?->subject ?? 'Message' }}</strong><small>{{ $delivery->sent_at?->format('d M Y H:i') ?: 'â€”' }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $delivery->channel)) }}</td>
                <td>{{ ucfirst($delivery->status) }}</td>
                <td>
                    @if ($delivery->status === \App\Models\MessageDelivery::STATUS_SENT)
                        <form method="POST" action="{{ route('school-admin.communication.deliveries.read', ['delivery' => $delivery->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Mark read</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>Your inbox is empty</strong><span>Messages sent to you will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'compose')
<section class="module-card operations-form-card" id="communication-compose-form">
    <div class="module-card__heading"><div><h2>Compose message</h2><p>Save as draft, send now, or schedule for a future time.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.communication.messages.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Template</span><select name="message_template_id"><option value="">No template</option>@foreach($commTemplates->where('is_active', true) as $template)<option value="{{ $template->id }}" @selected((string) old('message_template_id') === (string) $template->id)>{{ $template->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Channel</span><select name="channel">@foreach(\App\Models\CommunicationMessage::CHANNELS as $channel)<option value="{{ $channel }}" @selected(old('channel', 'in_app') === $channel)>{{ ucfirst(str_replace('_', ' ', $channel)) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Audience</span><select name="audience">@foreach(\App\Models\CommunicationMessage::AUDIENCES as $audience)<option value="{{ $audience }}" @selected(old('audience', 'all') === $audience)>{{ ucfirst($audience) }} ({{ $commPreviews[$audience]['total'] ?? 0 }} recipients)</option>@endforeach</select></label>
            <label class="operations-field"><span>Schedule at (if scheduling)</span><input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}"></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="body" rows="4" maxlength="10000" required>{{ old('body') }}</textarea></label>
        </div>
        <div class="operations-form-footer">
            <span>Email deliveries without an address are recorded as failed.</span>
            <span>
                <button class="ui-button ui-button--quiet" type="submit" name="intent" value="draft">Save draft</button>
                <button class="ui-button ui-button--outline" type="submit" name="intent" value="schedule">Schedule</button>
                <button class="ui-button ui-button--primary" type="submit" name="intent" value="send">Send now</button>
            </span>
        </div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Messages</h2><p>{{ $commMessages->count() }} messages on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Message</th><th>Recipients</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commMessages as $message)
            <tr>
                <td><strong>{{ $message->subject }}</strong><small>{{ ucfirst(str_replace('_', ' ', $message->channel)) }} Â· {{ ucfirst($message->audience) }}{{ $message->template ? ' Â· '.$message->template->name : '' }}</small></td>
                <td>{{ $message->recipient_count }}</td>
                <td>{{ ucfirst($message->status) }}</td>
                <td>
                    @if (in_array($message->status, [\App\Models\CommunicationMessage::STATUS_DRAFT, \App\Models\CommunicationMessage::STATUS_SCHEDULED], true))
                        <form method="POST" action="{{ route('school-admin.communication.messages.send', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Send now</button></form>
                        <form method="POST" action="{{ route('school-admin.communication.messages.cancel', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No messages yet</strong><span>Compose the first message using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'templates')
<section class="module-card operations-form-card" id="communication-templates-form">
    <div class="module-card__heading"><div><h2>Create template</h2><p>Template names must be unique within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.communication.templates.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Channel</span><select name="channel">@foreach(\App\Models\MessageTemplate::CHANNELS as $channel)<option value="{{ $channel }}" @selected(old('channel', 'in_app') === $channel)>{{ ucfirst(str_replace('_', ' ', $channel)) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180"></label>
            <label class="operations-field"><span>Active</span><select name="is_active"><option value="1">Active</option><option value="0">Inactive</option></select></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="body" rows="4" maxlength="10000" required>{{ old('body') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Only active templates can be used when composing.</span><button class="ui-button ui-button--primary" type="submit">Create template</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Templates</h2><p>{{ $commTemplates->count() }} templates on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Template</th><th>Channel</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commTemplates as $template)
            <tr>
                <td><strong>{{ $template->name }}</strong><small>{{ $template->subject ?: 'No subject' }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $template->channel)) }}</td>
                <td>{{ $template->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.communication.templates.update', ['template' => $template->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $template->name }}" maxlength="120" required></label>
                            <label>Active<select name="is_active"><option value="1" @selected($template->is_active)>Active</option><option value="0" @selected(! $template->is_active)>Inactive</option></select></label>
                            <label>Body<textarea name="body" rows="4" maxlength="10000" required>{{ $template->body }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No templates yet</strong><span>Create the first template using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'scheduled-messages')
<section class="module-card operations-form-card" id="communication-scheduled-messages-form">
    <div class="module-card__heading"><div><h2>Scheduled messages</h2><p>Dispatch sends every due scheduled message immediately.</p></div></div>
    <form method="POST" action="{{ route('school-admin.communication.messages.dispatch-due') }}" class="operations-inline-form">@csrf<button class="ui-button ui-button--primary" type="submit">Dispatch due messages</button></form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Queue</h2><p>{{ $commMessages->where('status', \App\Models\CommunicationMessage::STATUS_SCHEDULED)->count() }} scheduled messages.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Message</th><th>Scheduled</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commMessages->where('status', \App\Models\CommunicationMessage::STATUS_SCHEDULED) as $message)
            <tr>
                <td><strong>{{ $message->subject }}</strong><small>{{ ucfirst(str_replace('_', ' ', $message->channel)) }} Â· {{ ucfirst($message->audience) }}</small></td>
                <td>{{ $message->scheduled_at?->format('d M Y H:i') }}</td>
                <td>{{ ucfirst($message->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.communication.messages.send', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Send now</button></form>
                    <form method="POST" action="{{ route('school-admin.communication.messages.cancel', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>Nothing scheduled</strong><span>Schedule a message from the Compose screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'delivery-history')
<section class="module-card operations-form-card" id="communication-delivery-history-form">
    <div class="module-card__heading"><div><h2>Delivery history</h2><p>Every delivery attempt recorded for sent messages.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Recipient</th><th>Message</th><th>Channel</th><th>Status</th></tr></thead><tbody>
        @forelse($commDeliveries as $delivery)
            <tr>
                <td><strong>{{ $delivery->recipient_label }}</strong><small>{{ ucfirst($delivery->recipient_type) }}</small></td>
                <td>{{ $delivery->message?->subject ?? 'Message' }}{{ $delivery->failure_reason ? ' Â· '.$delivery->failure_reason : '' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $delivery->channel)) }}</td>
                <td>{{ ucfirst($delivery->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No deliveries yet</strong><span>Sent messages will appear here with per-recipient status.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'events')
            @php
    $evEvents = $evEvents ?? collect();
    $evParticipants = $evParticipants ?? collect();
    $evHolidays = $evHolidays ?? collect();
    $evStudents = $evStudents ?? collect();
    $evUsers = $evUsers ?? collect();
    $evBranches = $school->branches ?? collect();
    $evAcademicYears = $school->academicYears ?? collect();
    $upcomingHolidays = $evHolidays->filter(fn ($holiday) => $holiday->ends_on && $holiday->ends_on->gte(now()->startOfDay()));
    $upcomingEvents = $evEvents->where('status', \App\Models\SchoolEvent::STATUS_PUBLISHED)->filter(fn ($event) => $event->event_date && $event->event_date->gte(now()->startOfDay()));
@endphp

@if ($screen === 'calendar')
<section class="module-card operations-form-card" id="events-calendar-form">
    <div class="module-card__heading"><div><h2>Add holiday</h2><p>Holidays appear on the school calendar for students, parents and staff.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.events.holidays.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="150" required></label>
            <label class="operations-field"><span>Type</span><select name="type">@foreach(\App\Models\AcademicHoliday::TYPES as $type)<option value="{{ $type }}" @selected(old('type', 'holiday') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Starts on</span><input type="date" name="starts_on" value="{{ old('starts_on') }}" required></label>
            <label class="operations-field"><span>Ends on</span><input type="date" name="ends_on" value="{{ old('ends_on') }}" required></label>
            <label class="operations-field"><span>Branch</span><select name="branch_id"><option value="">Whole school</option>@foreach($evBranches as $branch)<option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Academic year</span><select name="academic_year_id"><option value="">No year</option>@foreach($evAcademicYears as $year)<option value="{{ $year->id }}" @selected((string) old('academic_year_id') === (string) $year->id)>{{ $year->name ?? ('Year '.$year->id) }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="5000"></label>
        </div>
        <div class="operations-form-footer"><span>End date cannot precede the start date.</span><button class="ui-button ui-button--primary" type="submit">Add holiday</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Upcoming holidays</h2><p>{{ $upcomingHolidays->count() }} holidays ahead.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Holiday</th><th>Period</th><th>Type</th><th>Manage</th></tr></thead><tbody>
        @forelse($upcomingHolidays as $holiday)
            <tr>
                <td><strong>{{ $holiday->name }}</strong><small>{{ $holiday->branch?->name ?: 'Whole school' }}</small></td>
                <td>{{ $holiday->starts_on?->format('d M Y') }} â€“ {{ $holiday->ends_on?->format('d M Y') }}</td>
                <td>{{ ucfirst($holiday->type) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.events.holidays.update', ['holiday' => $holiday->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $holiday->name }}" maxlength="150" required></label>
                            <label>Starts on<input type="date" name="starts_on" value="{{ $holiday->starts_on?->format('Y-m-d') }}" required></label>
                            <label>Ends on<input type="date" name="ends_on" value="{{ $holiday->ends_on?->format('Y-m-d') }}" required></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.events.holidays.destroy', ['holiday' => $holiday->id]) }}" data-confirm-title="Delete this holiday?" data-confirm="This removes it from the school calendar." data-confirm-action="Delete holiday" data-confirm-danger="true" class="operations-inline-form">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No upcoming holidays</strong><span>Add the first holiday using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Upcoming events</h2><p>{{ $upcomingEvents->count() }} published events ahead.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Event</th><th>Date</th><th>Location</th><th>Participants</th></tr></thead><tbody>
        @forelse($upcomingEvents as $event)
            <tr>
                <td><strong>{{ $event->title }}</strong><small>{{ ucfirst($event->category) }}</small></td>
                <td>{{ $event->event_date?->format('d M Y') }}</td>
                <td>{{ $event->location ?: 'â€”' }}</td>
                <td>{{ $event->participants_count }}</td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No upcoming events</strong><span>Publish an event from the Create event screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'create-event')
<section class="module-card operations-form-card" id="events-create-event-form">
    <div class="module-card__heading"><div><h2>Create event</h2><p>Events start as drafts and can be published when ready.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.events.events.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Category</span><select name="category">@foreach(\App\Models\SchoolEvent::CATEGORIES as $category)<option value="{{ $category }}" @selected(old('category', 'academic') === $category)>{{ ucfirst($category) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Event date</span><input type="date" name="event_date" value="{{ old('event_date') }}" required></label>
            <label class="operations-field"><span>Starts at</span><input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}"></label>
            <label class="operations-field"><span>Ends at</span><input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}"></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="180"></label>
            <label class="operations-field"><span>Audience</span><select name="audience">@foreach(\App\Models\SchoolEvent::AUDIENCES as $audience)<option value="{{ $audience }}" @selected(old('audience', 'all') === $audience)>{{ ucfirst($audience) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Organizer</span><select name="organizer_user_id"><option value="">No organizer</option>@foreach($evUsers as $user)<option value="{{ $user->id }}" @selected((string) old('organizer_user_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3" maxlength="10000">{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Add participants from the Participants screen after creating the event.</span><button class="ui-button ui-button--primary" type="submit">Create event</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Events</h2><p>{{ $evEvents->count() }} events on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Event</th><th>Date</th><th>Participants</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($evEvents as $event)
            <tr>
                <td><strong>{{ $event->title }}</strong><small>{{ ucfirst($event->category) }}{{ $event->location ? ' Â· '.$event->location : '' }}</small></td>
                <td>{{ $event->event_date?->format('d M Y') }}</td>
                <td>{{ $event->participants_count }}</td>
                <td>{{ ucfirst($event->status) }}</td>
                <td>
                    @if ($event->status === \App\Models\SchoolEvent::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.events.events.publish', ['event' => $event->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Publish</button></form>
                    @endif
                    @if ($event->status === \App\Models\SchoolEvent::STATUS_PUBLISHED)
                        <form method="POST" action="{{ route('school-admin.events.events.complete', ['event' => $event->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Complete</button></form>
                    @endif
                    @if (in_array($event->status, [\App\Models\SchoolEvent::STATUS_DRAFT, \App\Models\SchoolEvent::STATUS_PUBLISHED], true))
                        <form method="POST" action="{{ route('school-admin.events.events.cancel', ['event' => $event->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No events yet</strong><span>Create the first event using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'participants')
<section class="module-card operations-form-card" id="events-participants-form">
    <div class="module-card__heading"><div><h2>Add participant</h2><p>Register a student or staff member for an event.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.events.participants.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Event</span><select name="school_event_id" required><option value="">Select event</option>@foreach($evEvents as $event)<option value="{{ $event->id }}" @selected((string) old('school_event_id') === (string) $event->id)>{{ $event->title }} ({{ $event->event_date?->format('d M Y') }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Participant type</span><select name="participant_type"><option value="student">Student</option><option value="user">Staff / user</option></select></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">No student</option>@foreach($evStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Staff / user</span><select name="user_id"><option value="">No user</option>@foreach($evUsers as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Role</span><select name="role">@foreach(\App\Models\EventParticipant::ROLES as $role)<option value="{{ $role }}" @selected($role === 'attendee')>{{ ucfirst($role) }}</option>@endforeach</select></label>
        </div>
        <div class="operations-form-footer"><span>A participant can only be registered once per event.</span><button class="ui-button ui-button--primary" type="submit">Add participant</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Participants</h2><p>{{ $evParticipants->count() }} registrations on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Participant</th><th>Event</th><th>Role</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($evParticipants as $participant)
            <tr>
                <td><strong>{{ $participant->label() }}</strong><small>{{ ucfirst($participant->participant_type) }}</small></td>
                <td>{{ $participant->event?->title ?: 'â€”' }}</td>
                <td>{{ ucfirst($participant->role) }}</td>
                <td>{{ ucfirst($participant->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.events.participants.status', ['participant' => $participant->id]) }}" class="operations-inline-form">@csrf
                        <select name="status" aria-label="New status">@foreach(\App\Models\EventParticipant::STATUSES as $status)<option value="{{ $status }}" @selected($participant->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Move</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No participants yet</strong><span>Add the first participant using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'attendance')
<section class="module-card operations-form-card" id="events-attendance-form">
    <div class="module-card__heading"><div><h2>Event attendance</h2><p>Confirm participants first, then mark present or absent.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Participant</th><th>Event</th><th>Status</th><th>Mark</th></tr></thead><tbody>
        @forelse($evParticipants as $participant)
            <tr>
                <td><strong>{{ $participant->label() }}</strong><small>{{ ucfirst($participant->participant_type) }}</small></td>
                <td>{{ $participant->event?->title ?: 'â€”' }}</td>
                <td>{{ ucfirst($participant->status) }}</td>
                <td>
                    @if ($participant->status === \App\Models\EventParticipant::STATUS_INVITED)
                        <form method="POST" action="{{ route('school-admin.events.participants.status', ['participant' => $participant->id]) }}" class="operations-inline-form">@csrf<input type="hidden" name="status" value="confirmed"><button class="operations-row-button" type="submit">Confirm</button></form>
                    @endif
                    @if ($participant->status === \App\Models\EventParticipant::STATUS_CONFIRMED)
                        <form method="POST" action="{{ route('school-admin.events.participants.attendance', ['participant' => $participant->id]) }}" class="operations-inline-form">@csrf<input type="hidden" name="present" value="1"><button class="operations-row-button" type="submit">Present</button></form>
                        <form method="POST" action="{{ route('school-admin.events.participants.attendance', ['participant' => $participant->id]) }}" class="operations-inline-form">@csrf<input type="hidden" name="present" value="0"><button class="operations-row-button" type="submit">Absent</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No participants to mark</strong><span>Register participants from the Participants screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'health')
            @php
    $healthMedicalRecords = $healthMedicalRecords ?? collect();
    $healthVisits = $healthVisits ?? collect();
    $healthIncidents = $healthIncidents ?? collect();
    $healthContacts = $healthContacts ?? collect();
    $healthStudents = $healthStudents ?? collect();
    $healthUsers = $healthUsers ?? collect();
@endphp

@if ($screen === 'student-profile')
<section class="module-card operations-form-card" id="health-student-profile-form">
    <div class="module-card__heading"><div><h2>Record medical profile</h2><p>Restricted health details are stored encrypted and shown only to permitted staff.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.health.medical-records.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($healthStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Conditions</span><textarea name="conditions" rows="2" maxlength="5000">{{ old('conditions') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Allergies</span><textarea name="allergies" rows="2" maxlength="5000">{{ old('allergies') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Medications</span><textarea name="medications" rows="2" maxlength="5000">{{ old('medications') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Emergency notes</span><textarea name="emergency_notes" rows="2" maxlength="5000">{{ old('emergency_notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Each submission is kept as a new dated record in the history below.</span><button class="ui-button ui-button--primary" type="submit">Save medical record</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Medical records</h2><p>{{ $healthMedicalRecords->count() }} records on file.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Recorded</th><th>Conditions / allergies</th><th>Medications</th></tr></thead><tbody>
        @forelse($healthMedicalRecords as $record)
            <tr>
                <td><strong>{{ $record->student?->full_name }}</strong><small>{{ $record->student?->class_name }} Â· {{ $record->student?->section }}</small></td>
                <td>{{ $record->created_at?->format('d M Y') }}<small>{{ $record->recorder?->name ?: 'â€”' }}</small></td>
                <td>{{ $record->conditions ?: 'â€”' }}<small>Allergies: {{ $record->allergies ?: 'â€”' }}</small></td>
                <td>{{ $record->medications ?: 'â€”' }}<small>{{ $record->emergency_notes ? 'Emergency note on file' : '' }}</small></td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No medical records</strong><span>Record the first restricted profile using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

<section class="module-card operations-form-card" id="health-student-profile-visit-form">
    <div class="module-card__heading"><div><h2>Record clinic visit</h2><p>Visits start as open and are discharged or referred when care ends.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.health.clinic-visits.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($healthStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Visited at</span><input type="datetime-local" name="visited_at" value="{{ old('visited_at', now()->format('Y-m-d\TH:i')) }}" required></label>
            <label class="operations-field"><span>Reason</span><input name="reason" value="{{ old('reason') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Attending staff</span><select name="attending_user_id"><option value="">Recorder</option>@foreach($healthUsers as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Symptoms</span><textarea name="symptoms" rows="2" maxlength="5000">{{ old('symptoms') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Diagnosis</span><textarea name="diagnosis" rows="2" maxlength="5000">{{ old('diagnosis') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Treatment</span><textarea name="treatment" rows="2" maxlength="5000">{{ old('treatment') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Open visits appear in the register below.</span><button class="ui-button ui-button--primary" type="submit">Record visit</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Clinic visits</h2><p>{{ $healthVisits->count() }} visits on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Visit</th><th>Care</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($healthVisits as $visit)
            <tr>
                <td><strong>{{ $visit->student?->full_name }}</strong><small>{{ $visit->reason }}</small></td>
                <td>{{ $visit->visited_at?->format('d M Y H:i') }}<small>{{ $visit->attendingUser?->name ?: ($visit->recorder?->name ?: 'â€”') }}</small></td>
                <td>{{ $visit->diagnosis ?: 'â€”' }}<small>{{ $visit->treatment ?: '' }}</small></td>
                <td>{{ ucfirst($visit->status) }}@if($visit->status === 'referred')<small>To {{ $visit->refer_to }}</small>@endif</td>
                <td>
                    @if($visit->status === 'open')
                        <form method="POST" action="{{ route('school-admin.health.clinic-visits.discharge', ['visit' => $visit->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Discharge</button></form>
                        <details class="operations-record-menu"><summary class="operations-row-button">Refer</summary>
                            <form method="POST" action="{{ route('school-admin.health.clinic-visits.refer', ['visit' => $visit->id]) }}" class="operations-record-edit">@csrf
                                <label>Refer to<input name="refer_to" value="{{ $visit->refer_to }}" maxlength="180" required></label>
                                <button class="ui-button ui-button--primary" type="submit">Refer visit</button>
                            </form>
                        </details>
                        <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                            <form method="POST" action="{{ route('school-admin.health.clinic-visits.update', ['visit' => $visit->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                                <label>Reason<input name="reason" value="{{ $visit->reason }}" maxlength="255" required></label>
                                <label>Diagnosis<textarea name="diagnosis" rows="2" maxlength="5000">{{ $visit->diagnosis }}</textarea></label>
                                <label>Treatment<textarea name="treatment" rows="2" maxlength="5000">{{ $visit->treatment }}</textarea></label>
                                <label>Notes<textarea name="notes" rows="2" maxlength="5000">{{ $visit->notes }}</textarea></label>
                                <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                            </form>
                        </details>
                    @else
                        <span class="operations-row-button">Closed</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No clinic visits</strong><span>Record a visit using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'emergency-contacts')
<section class="module-card operations-form-card" id="health-emergency-contacts-form">
    <div class="module-card__heading"><div><h2>Add emergency contact</h2><p>Marking a contact primary replaces the previous primary for that student.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.health.emergency-contacts.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($healthStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Relationship</span><input name="relationship" value="{{ old('relationship') }}" maxlength="60" placeholder="Parent, guardianâ€¦"></label>
            <label class="operations-field"><span>Phone</span><input name="phone" value="{{ old('phone') }}" maxlength="30" required></label>
            <label class="operations-field"><span>Alternate phone</span><input name="alternate_phone" value="{{ old('alternate_phone') }}" maxlength="30"></label>
            <label class="operations-field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" maxlength="150"></label>
            <label class="operations-field"><span>Primary contact</span><select name="is_primary"><option value="0">No</option><option value="1" @selected(old('is_primary'))>Yes</option></select></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="5000"></label>
        </div>
        <div class="operations-form-footer"><span>Contacts are scoped to the selected student.</span><button class="ui-button ui-button--primary" type="submit">Add contact</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Emergency contacts</h2><p>{{ $healthContacts->count() }} contacts on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Contact</th><th>Phone</th><th>Manage</th></tr></thead><tbody>
        @forelse($healthContacts as $contact)
            <tr>
                <td><strong>{{ $contact->student?->full_name }}</strong><small>{{ $contact->student?->class_name }}</small></td>
                <td><strong>{{ $contact->name }}</strong><small>{{ $contact->relationship ?: 'â€”' }}{{ $contact->is_primary ? ' Â· Primary' : '' }}</small></td>
                <td>{{ $contact->phone }}<small>{{ $contact->alternate_phone ?: ($contact->email ?: '') }}</small></td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.health.emergency-contacts.update', ['contact' => $contact->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $contact->name }}" maxlength="120" required></label>
                            <label>Relationship<input name="relationship" value="{{ $contact->relationship }}" maxlength="60"></label>
                            <label>Phone<input name="phone" value="{{ $contact->phone }}" maxlength="30" required></label>
                            <label>Alternate phone<input name="alternate_phone" value="{{ $contact->alternate_phone }}" maxlength="30"></label>
                            <label>Email<input type="email" name="email" value="{{ $contact->email }}" maxlength="150"></label>
                            <label>Primary contact<select name="is_primary"><option value="0" @selected(! $contact->is_primary)>No</option><option value="1" @selected($contact->is_primary)>Yes</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.health.emergency-contacts.destroy', ['contact' => $contact->id]) }}" data-confirm-title="Delete this contact?" data-confirm="This removes the emergency contact for {{ $contact->student?->full_name }}." data-confirm-action="Delete contact" data-confirm-danger="true" class="operations-inline-form">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No emergency contacts</strong><span>Add the first contact using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'incidents')
<section class="module-card operations-form-card" id="health-incidents-form">
    <div class="module-card__heading"><div><h2>Record incident</h2><p>Choose a student or staff subject; severity drives follow-up priority.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.health.incidents.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Subject type</span><select name="subject_type"><option value="student" @selected(old('subject_type', 'student') === 'student')>Student</option><option value="user" @selected(old('subject_type') === 'user')>Staff member</option></select></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">Select student</option>@foreach($healthStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Staff member</span><select name="user_id"><option value="">Select staff</option>@foreach($healthUsers as $user)<option value="{{ $user->id }}" @selected((string) old('user_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Incident at</span><input type="datetime-local" name="incident_at" value="{{ old('incident_at', now()->format('Y-m-d\TH:i')) }}" required></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="180"></label>
            <label class="operations-field"><span>Severity</span><select name="severity">@foreach(\App\Models\HealthIncident::SEVERITIES as $severity)<option value="{{ $severity }}" @selected(old('severity', 'low') === $severity)>{{ ucfirst($severity) }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3" maxlength="10000" required>{{ old('description') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Action taken</span><textarea name="action_taken" rows="2" maxlength="5000">{{ old('action_taken') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>New incidents start as open for investigation.</span><button class="ui-button ui-button--primary" type="submit">Record incident</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Incident records</h2><p>{{ $healthIncidents->count() }} incidents on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Subject</th><th>Incident</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($healthIncidents as $incident)
            <tr>
                <td><strong>{{ $incident->student?->full_name ?? $incident->user?->name }}</strong><small>{{ $incident->subject_type === 'user' ? 'Staff' : 'Student' }} Â· {{ ucfirst($incident->severity) }}</small></td>
                <td>{{ $incident->incident_at?->format('d M Y H:i') }}<small>{{ $incident->location ?: 'â€”' }} Â· {{ \Illuminate\Support\Str::limit($incident->description, 80) }}</small></td>
                <td>{{ ucfirst($incident->status) }}@if($incident->resolved_at)<small>Resolved {{ $incident->resolved_at->format('d M Y') }}</small>@endif</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.health.incidents.update', ['incident' => $incident->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Location<input name="location" value="{{ $incident->location }}" maxlength="180"></label>
                            <label>Severity<select name="severity">@foreach(\App\Models\HealthIncident::SEVERITIES as $severity)<option value="{{ $severity }}" @selected($incident->severity === $severity)>{{ ucfirst($severity) }}</option>@endforeach</select></label>
                            <label>Description<textarea name="description" rows="3" maxlength="10000" required>{{ $incident->description }}</textarea></label>
                            <label>Action taken<textarea name="action_taken" rows="2" maxlength="5000">{{ $incident->action_taken }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    @if($incident->status !== 'closed')
                        <details class="operations-record-menu"><summary class="operations-row-button">Status</summary>
                            <form method="POST" action="{{ route('school-admin.health.incidents.status', ['incident' => $incident->id]) }}" class="operations-record-edit">@csrf
                                <label>Move to<select name="status">@foreach(\App\Models\HealthIncident::STATUSES as $status)<option value="{{ $status }}" @disabled($status === $incident->status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                                <label>Resolution notes<textarea name="resolution_notes" rows="2" maxlength="5000">{{ $incident->resolution_notes }}</textarea></label>
                                <button class="ui-button ui-button--primary" type="submit">Update status</button>
                            </form>
                        </details>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No incidents</strong><span>Record the first incident using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'help-desk')
            @php
    $hdTickets = $hdTickets ?? collect();
    $hdReplies = $hdReplies ?? collect();
    $hdAttachments = $hdAttachments ?? collect();
    $hdUsers = $hdUsers ?? collect();
    $hdCategories = ['general', 'admissions', 'fees', 'academics', 'transport', 'hostel', 'it', 'facilities', 'hr'];
@endphp

@if ($screen === 'create-ticket')
<section class="module-card operations-form-card" id="help-desk-create-ticket-form">
    <div class="module-card__heading"><div><h2>Create ticket</h2><p>Tickets are numbered per school and start as open.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.help-desk.tickets.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Category</span><input name="category" value="{{ old('category', 'general') }}" maxlength="60" list="hd-categories"></label>
            <datalist id="hd-categories">@foreach($hdCategories as $category)<option value="{{ $category }}">@endforeach</datalist>
            <label class="operations-field"><span>Priority</span><select name="priority">@foreach(\App\Models\SupportTicket::PRIORITIES as $priority)<option value="{{ $priority }}" @selected(old('priority', 'normal') === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Requester</span><select name="requester_id"><option value="">Me</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) old('requester_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Assignee</span><select name="assignee_id"><option value="">Unassigned</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) old('assignee_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="4" maxlength="10000" required>{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>A ticket number is assigned automatically on creation.</span><button class="ui-button ui-button--primary" type="submit">Create ticket</button></div>
    </form>
</section>
@endif

@if ($screen === 'tickets')
<section class="module-card operations-list-card" id="help-desk-tickets-form">
    <div class="module-card__heading"><div><h2>Ticket list</h2><p>{{ $hdTickets->count() }} tickets on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Ticket</th><th>People</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hdTickets as $ticket)
            <tr>
                <td><strong>{{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }}</strong><small>{{ $ticket->subject }} Â· {{ ucfirst($ticket->category) }}/{{ ucfirst($ticket->priority) }}</small></td>
                <td>Requester: {{ $ticket->requester?->name ?: 'â€”' }}<small>Assignee: {{ $ticket->assignee?->name ?: 'Unassigned' }} Â· {{ $ticket->replies_count }} replies Â· {{ $ticket->attachments_count }} files</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $ticket->status) ) }}<small>{{ $ticket->last_reply_at?->format('d M Y H:i') ?: '' }}</small></td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.update', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Subject<input name="subject" value="{{ $ticket->subject }}" maxlength="180" required></label>
                            <label>Category<input name="category" value="{{ $ticket->category }}" maxlength="60" list="hd-categories"></label>
                            <label>Priority<select name="priority">@foreach(\App\Models\SupportTicket::PRIORITIES as $priority)<option value="{{ $priority }}" @selected($ticket->priority === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select></label>
                            <label>Assignee<select name="assignee_id"><option value="">Unassigned</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) $ticket->assignee_id === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
                            <label>Description<textarea name="description" rows="3" maxlength="10000" required>{{ $ticket->description }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <details class="operations-record-menu"><summary class="operations-row-button">Assign</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.assign', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf
                            <label>Assignee<select name="assignee_id"><option value="">Unassigned</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) $ticket->assignee_id === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
                            <button class="ui-button ui-button--primary" type="submit">Update assignee</button>
                        </form>
                    </details>
                    <details class="operations-record-menu"><summary class="operations-row-button">Status</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.status', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf
                            <label>Move to<select name="status">@foreach(\App\Models\SupportTicket::STATUSES as $status)<option value="{{ $status }}" @disabled($status === $ticket->status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <label>Resolution notes<textarea name="resolution_notes" rows="2" maxlength="5000">{{ $ticket->resolution_notes }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Update status</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.help-desk.tickets.destroy', ['ticket' => $ticket->id]) }}" data-confirm-title="Delete this ticket?" data-confirm="This permanently removes {{ $ticket->ticket_number ?: 'this ticket' }} with its replies and attachments." data-confirm-action="Delete ticket" data-confirm-danger="true" class="operations-inline-form">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No tickets</strong><span>Create the first ticket from the Create ticket screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'replies')
<section class="module-card operations-list-card" id="help-desk-replies-form">
    <div class="module-card__heading"><div><h2>Conversations</h2><p>Reply on any open ticket; replying to a resolved ticket reopens it for follow-up.</p></div></div>
    @forelse($hdTickets->take(20) as $ticket)
        <article class="operations-record-block">
            <h3>{{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }} Â· {{ $ticket->subject }}</h3>
            <p>{{ $ticket->description }}</p>
            @foreach($ticket->replies->sortBy('created_at') as $reply)
                <div class="operations-reply"><strong>{{ $reply->author?->name }}</strong> <span>{{ $reply->created_at?->format('d M Y H:i') }}{{ $reply->is_internal ? ' Â· Internal note' : '' }}</span><p>{{ $reply->body }}</p></div>
            @endforeach
            @if($ticket->status !== 'closed')
                <form method="POST" action="{{ route('school-admin.help-desk.replies.store', ['ticket' => $ticket->id]) }}" class="operations-form">
                    @csrf
                    <div class="operations-field-grid">
                        <label class="operations-field operations-field--wide"><span>Reply</span><textarea name="body" rows="2" maxlength="10000" required></textarea></label>
                        <label class="operations-field"><span>Visibility</span><select name="is_internal"><option value="0">Visible to requester</option><option value="1">Internal note</option></select></label>
                    </div>
                    <div class="operations-form-footer"><span>{{ $ticket->replies_count }} replies so far.</span><button class="ui-button ui-button--primary" type="submit">Add reply</button></div>
                </form>
            @else
                <p>Ticket is closed. Reopen it from the Ticket list before replying.</p>
            @endif
        </article>
    @empty
        <div class="operations-empty"><strong>No tickets</strong><span>Create a ticket first; replies will appear here.</span></div>
    @endforelse
</section>
@endif

@if ($screen === 'attachments')
<section class="module-card operations-list-card" id="help-desk-attachments-form">
    <div class="module-card__heading"><div><h2>Attachments</h2><p>{{ $hdAttachments->count() }} files attached to tickets.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>File</th><th>Ticket</th><th>Uploaded</th><th>Attach to</th></tr></thead><tbody>
        @forelse($hdAttachments as $attachment)
            <tr>
                <td><strong>{{ $attachment->file_name }}</strong><small>{{ $attachment->mime_type ?: 'â€”' }} Â· {{ $attachment->size ? number_format($attachment->size).' bytes' : '' }}</small></td>
                <td>{{ $attachment->ticket?->ticket_number ?: 'Ticket' }}<small>{{ $attachment->ticket?->subject }}</small></td>
                <td>{{ $attachment->created_at?->format('d M Y H:i') }}<small>{{ $attachment->uploader?->name ?: 'â€”' }}</small></td>
                <td>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('school-admin.help-desk.attachments.store', ['ticket' => $attachment->support_ticket_id]) }}" class="operations-inline-form">@csrf<input type="file" name="file" required><button class="operations-row-button" type="submit">Add file</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No attachments</strong><span>Attach files from any ticket below.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @foreach($hdTickets->where('status', '!=', 'closed')->take(20) as $ticket)
        <form method="POST" enctype="multipart/form-data" action="{{ route('school-admin.help-desk.attachments.store', ['ticket' => $ticket->id]) }}" class="operations-form">
            @csrf
            <div class="operations-field-grid">
                <label class="operations-field operations-field--wide"><span>File for {{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }} Â· {{ $ticket->subject }}</span><input type="file" name="file" required></label>
            </div>
            <div class="operations-form-footer"><span>Maximum 10 MB per file.</span><button class="ui-button ui-button--primary" type="submit">Attach file</button></div>
        </form>
    @endforeach
</section>
@endif

@if ($screen === 'resolution')
<section class="module-card operations-list-card" id="help-desk-resolution-form">
    <div class="module-card__heading"><div><h2>Resolution workflow</h2><p>Resolving requires notes; closed tickets can be reopened.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Ticket</th><th>Outcome</th><th>Status</th><th>Resolve</th></tr></thead><tbody>
        @forelse($hdTickets as $ticket)
            <tr>
                <td><strong>{{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }}</strong><small>{{ $ticket->subject }}</small></td>
                <td>{{ $ticket->resolution_notes ?: 'â€”' }}<small>{{ $ticket->resolved_at?->format('d M Y H:i') ? 'Resolved '.$ticket->resolved_at->format('d M Y H:i') : ($ticket->closed_at?->format('d M Y H:i') ? 'Closed '.$ticket->closed_at->format('d M Y H:i') : '') }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Move</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.status', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf
                            <label>Move to<select name="status">@foreach(\App\Models\SupportTicket::STATUSES as $status)<option value="{{ $status }}" @disabled($status === $ticket->status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <label>Resolution notes<textarea name="resolution_notes" rows="2" maxlength="5000">{{ $ticket->resolution_notes }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Update status</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No tickets</strong><span>Resolution tracking starts once tickets exist.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'certificates')
            @php
    $certTemplates = $certTemplates ?? collect();
    $certificates = $certificates ?? collect();
    $certStudents = $certStudents ?? collect();
    $activeTemplates = $certTemplates->where('status', 'active');
    $certificateTypes = ['character', 'bonafide', 'transfer', 'completion', 'achievement'];
@endphp

@if ($screen === 'templates')
<section class="module-card operations-form-card" id="certificates-templates-form">
    <div class="module-card__heading"><div><h2>Template builder</h2><p>Templates are versioned per school and selected when a certificate is generated.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.document-templates.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="80" placeholder="character-cert" required></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="150" required></label>
            <label class="operations-field"><span>Type</span><select name="type">@foreach(['certificate', 'id-card', 'receipt', 'payslip'] as $type)<option value="{{ $type }}" @selected(old('type', 'certificate') === $type)>{{ ucfirst(str_replace('-', ' ', $type)) }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Title</span><input name="content[title]" value="{{ old('content.title') }}" maxlength="180" required></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="content[body]" rows="3" maxlength="10000">{{ old('content.body') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Footer</span><input name="content[footer]" value="{{ old('content.footer') }}" maxlength="500"></label>
        </div>
        <div class="operations-form-footer"><span>New templates start active at version 1.</span><button class="ui-button ui-button--primary" type="submit">Create template</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Templates</h2><p>{{ $certTemplates->count() }} templates on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Template</th><th>Type</th><th>Status</th></tr></thead><tbody>
        @forelse($certTemplates as $template)
            <tr>
                <td><strong>{{ $template->name }}</strong><small>{{ $template->code }} Â· v{{ $template->version }}</small></td>
                <td>{{ ucfirst(str_replace('-', ' ', $template->type)) }}<small>{{ $template->content['title'] ?? '' }}</small></td>
                <td>{{ ucfirst($template->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="3"><div class="operations-empty"><strong>No templates</strong><span>Create the first template using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'student-selection')
<section class="module-card operations-form-card" id="certificates-student-selection-form">
    <div class="module-card__heading"><div><h2>Select student &amp; generate</h2><p>Generation queues a PDF with a school-scoped certificate number and verification code.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.certificates.generate') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($certStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Certificate type</span><select name="certificate_type">@foreach($certificateTypes as $type)<option value="{{ $type }}" @selected(old('certificate_type', 'character') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Template</span><select name="template_id"><option value="">Standard layout</option>@foreach($activeTemplates as $template)<option value="{{ $template->id }}" @selected((string) old('template_id') === (string) $template->id)>{{ $template->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Issued on</span><input type="date" name="issued_on" value="{{ old('issued_on', now()->toDateString()) }}"></label>
        </div>
        <div class="operations-form-footer"><span>Numbers are sequential per type and year; resubmitting the same key returns the existing certificate.</span><button class="ui-button ui-button--primary" type="submit">Generate certificate</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Students</h2><p>{{ $certStudents->count() }} students eligible for certificates.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Admission</th><th>Class</th></tr></thead><tbody>
        @forelse($certStudents as $student)
            <tr><td><strong>{{ $student->full_name }}</strong></td><td>{{ $student->admission_number }}</td><td>{{ $student->class_name }} {{ $student->section }}</td></tr>
        @empty
            <tr><td colspan="3"><div class="operations-empty"><strong>No students</strong><span>Students will appear here once enrolled.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'preview')
<section class="module-card operations-list-card" id="certificates-preview-form">
    <div class="module-card__heading"><div><h2>Certificate preview &amp; verification</h2><p>Issued certificates carry a public verification code; downloads require permission and are logged.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Certificate</th><th>Student</th><th>Status</th><th>Download</th></tr></thead><tbody>
        @forelse($certificates as $certificate)
            <tr>
                <td><strong>{{ $certificate->certificate_number }}</strong><small>{{ ucfirst(str_replace('_', ' ', $certificate->certificate_type)) }} Â· Issued {{ $certificate->issued_on?->format('d M Y') }}</small></td>
                <td>{{ $certificate->student?->full_name ?: 'â€”' }}<small>{{ $certificate->template?->name ?: 'Standard layout' }}</small></td>
                <td>{{ ucfirst($certificate->status) }}<small>{{ $certificate->generated_at?->format('d M Y H:i') ?: '' }}</small></td>
                <td><a class="operations-row-button" href="{{ route('school-admin.certificates.download', ['id' => $certificate->id]) }}">Download PDF</a></td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No certificates</strong><span>Generate a certificate from Student selection first.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'generation')
<section class="module-card operations-form-card" id="certificates-generation-form">
    <div class="module-card__heading"><div><h2>Generate certificate</h2><p>PDF rendering runs in the background; the record appears below immediately as pending.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.certificates.generate') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($certStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Certificate type</span><select name="certificate_type">@foreach($certificateTypes as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Template</span><select name="template_id"><option value="">Standard layout</option>@foreach($activeTemplates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Issued on</span><input type="date" name="issued_on" value="{{ now()->toDateString() }}"></label>
        </div>
        <div class="operations-form-footer"><span>Transfer certificates complete a student transfer; other types are standalone records.</span><button class="ui-button ui-button--primary" type="submit">Queue generation</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Recent generations</h2><p>{{ $certificates->count() }} certificates on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Certificate</th><th>Generated by</th><th>Status</th></tr></thead><tbody>
        @forelse($certificates as $certificate)
            <tr>
                <td><strong>{{ $certificate->certificate_number }}</strong><small>{{ $certificate->student?->full_name ?: 'â€”' }}</small></td>
                <td>{{ $certificate->generator?->name ?: 'â€”' }}<small>{{ $certificate->created_at?->format('d M Y H:i') }}</small></td>
                <td>{{ ucfirst($certificate->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="3"><div class="operations-empty"><strong>No generations yet</strong><span>Queue the first certificate using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'id-cards')
            @php
    $certTemplates = $certTemplates ?? collect();
    $certStudents = $certStudents ?? collect();
    $idCardTemplates = $certTemplates->where('type', 'id-card');
@endphp

@if ($screen === 'templates')
<section class="module-card operations-form-card" id="id-cards-templates-form">
    <div class="module-card__heading"><div><h2>ID card template builder</h2><p>ID card templates share the document template store with type â€œid-cardâ€.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.document-templates.store') }}">
        @csrf
        <input type="hidden" name="type" value="id-card">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="80" placeholder="student-id-card" required></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="150" required></label>
            <label class="operations-field operations-field--wide"><span>Title</span><input name="content[title]" value="{{ old('content.title', 'Student ID Card') }}" maxlength="180" required></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="content[body]" rows="3" maxlength="10000">{{ old('content.body') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Footer</span><input name="content[footer]" value="{{ old('content.footer') }}" maxlength="500"></label>
        </div>
        <div class="operations-form-footer"><span>Cards render the student name, admission number and class on the school layout.</span><button class="ui-button ui-button--primary" type="submit">Create template</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>ID card templates</h2><p>{{ $idCardTemplates->count() }} templates on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Template</th><th>Status</th></tr></thead><tbody>
        @forelse($idCardTemplates as $template)
            <tr>
                <td><strong>{{ $template->name }}</strong><small>{{ $template->code }} Â· v{{ $template->version }}</small></td>
                <td>{{ ucfirst($template->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="2"><div class="operations-empty"><strong>No ID card templates</strong><span>Create one with the builder above; cards also render with the standard layout.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'bulk-generation')
<section class="module-card operations-form-card" id="id-cards-bulk-generation-form">
    <div class="module-card__heading"><div><h2>Bulk generation</h2><p>Select up to 200 students; a printable PDF preview opens when generation completes.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.id-cards.preview') }}">
        @csrf
        <div class="operations-field-grid">
            @foreach($certStudents as $student)
                <label class="operations-field"><span><input type="checkbox" name="student_ids[]" value="{{ $student->id }}"> {{ $student->full_name }}</span><small>{{ $student->admission_number }} Â· {{ $student->class_name }} {{ $student->section }}</small></label>
            @endforeach
        </div>
        <div class="operations-form-footer"><span>{{ $certStudents->count() }} students available.</span><button class="ui-button ui-button--primary" type="submit">Generate ID cards</button></div>
    </form>
</section>
@endif

@if ($screen === 'printing')
<section class="module-card operations-form-card" id="id-cards-printing-form">
    <div class="module-card__heading"><div><h2>Printing</h2><p>Generate a fresh PDF preview for the selected students, then print from the preview.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.id-cards.preview') }}">
        @csrf
        <div class="operations-field-grid">
            @foreach($certStudents as $student)
                <label class="operations-field"><span><input type="checkbox" name="student_ids[]" value="{{ $student->id }}"> {{ $student->full_name }}</span><small>{{ $student->admission_number }} Â· {{ $student->class_name }} {{ $student->section }}</small></label>
            @endforeach
        </div>
        <div class="operations-form-footer"><span>Previews are access-logged and expire with the generated file.</span><button class="ui-button ui-button--primary" type="submit">Open print preview</button></div>
    </form>
</section>
@endif

        @elseif ($genericCrud)
            <section class="module-card operations-form-card" id="create-workspace-record">
    <div class="module-card__heading">
        <div>
            <span class="operations-eyebrow">Live school data</span>
            <h2>Add {{ strtolower($screenConfig['title']) }}</h2>
            <p>Save a school-scoped record here. It will be available to permitted staff across this workspace.</p>
        </div>
    </div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.workspace.records.store', ['module' => $module, 'screen' => $screen]) }}" data-operations-form data-unsaved-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name or title</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Reference or detail</span><input name="detail" value="{{ old('detail') }}" maxlength="255"></label>
            <label class="operations-field"><span>Owner or audience</span><input name="owner" value="{{ old('owner') }}" maxlength="180"></label>
            <label class="operations-field"><span>Effective date</span><input name="effective_date" type="date" value="{{ old('effective_date') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status" required>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(old('status', 'draft') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><textarea name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Records are stored against {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Save record</button></div>
    </form>
</section>

<section class="module-card operations-list-card" data-operations-list data-operations-import-url="{{ route('school-admin.workspace.records.import', ['module' => $module, 'screen' => $screen]) }}">
    <div class="operations-toolbar">
        <label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label>
        <div class="operations-toolbar-actions">
            <select data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
            <button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button>
            <button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button>
            <label class="ui-button ui-button--outline operations-upload"><svg class="icon icon-sm"><use href="#icon-upload"/></svg>Import CSV<input type="file" accept=".csv,.txt" data-operations-import></label>
            <button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button>
        </div>
    </div>
    <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Search, filters, export and bulk actions use this schoolâ€™s saved data.</span><span data-operations-selection>0 selected</span><button class="operations-text-button" type="button" data-operations-bulk disabled>Bulk actions</button></div>
    <form class="operations-bulk-form" method="POST" action="{{ route('school-admin.workspace.records.bulk', ['module' => $module, 'screen' => $screen]) }}" data-operations-bulk-form hidden>
        @csrf
        <label>Status action<select name="action" data-operations-bulk-action><option value="status">Set status</option><option value="delete">Delete selected</option></select></label>
        <label data-operations-bulk-status>New status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected($value === 'active')>{{ $label }}</option>@endforeach</select></label>
        <div data-operations-bulk-ids></div>
        <button class="ui-button ui-button--primary" type="submit">Apply</button>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th><th data-operations-column="name">Record</th><th data-operations-column="detail">Details</th><th data-operations-column="owner">Owner</th><th data-operations-column="effective_date">Effective date</th><th data-operations-column="updated">Updated</th><th data-operations-column="status">Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ strtolower(implode(' ', array_map(fn ($value) => (string) $value, $row))) }}" data-status="{{ $row['raw_status'] ?? strtolower(str_replace(' ', '_', $row['status'] ?? '')) }}">
                <td><input type="checkbox" value="{{ $row['id'] }}" data-operations-select aria-label="Select {{ $row['name'] }}"></td>
                <td data-operations-column="name"><strong>{{ $row['name'] }}</strong>@if(!empty($row['notes']))<small>{{ $row['notes'] }}</small>@endif</td>
                <td data-operations-column="detail">{{ $row['detail'] ?? 'â€”' }}</td>
                <td data-operations-column="owner">{{ $row['owner'] ?? 'â€”' }}</td>
                <td data-operations-column="effective_date">{{ $row['effective_date'] ?: 'â€”' }}</td>
                <td data-operations-column="updated">{{ $row['updated'] }}</td>
                <td data-operations-column="status"><x-ui.badge :status="$row['raw_status'] ?? 'draft'">{{ $row['status'] }}</x-ui.badge></td>
                <td><button class="operations-row-button" type="button" data-operations-view>View</button> <details class="operations-record-menu"><summary class="operations-row-button">Manage</summary><form method="POST" action="{{ route('school-admin.workspace.records.update', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" class="operations-record-edit">@csrf @method('PATCH')<label>Name<input name="name" value="{{ $row['name'] }}" required maxlength="180"></label><label>Detail<input name="detail" value="{{ $row['detail'] === 'â€”' ? '' : $row['detail'] }}" maxlength="255"></label><label>Owner<input name="owner" value="{{ $row['owner'] === 'â€”' ? '' : $row['owner'] }}" maxlength="180"></label><label>Date<input name="effective_date" type="date" value="{{ $row['effective_date'] }}"></label><label>Status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(($row['raw_status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label><label>Notes<textarea name="notes" rows="3" maxlength="5000">{{ $row['notes'] }}</textarea></label><button class="ui-button ui-button--primary" type="submit">Save changes</button></form><form method="POST" action="{{ route('school-admin.workspace.records.destroy', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" data-confirm="Delete {{ $row['name'] }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete record</button></form></details></td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No {{ strtolower($screenConfig['title']) }} yet</strong><span>Create a record above or import a CSV to start using this workspace.</span></div></td></tr>
        @endforelse
    </tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records match these filters</strong><span>Try a different search or reset the filters.</span></div></div>
    <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ count($rows) }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">â€¹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">â€º</button></div></div>
</section>

        @elseif ($screenKind === 'form')
            <section class="module-card operations-form-card" id="create-workspace-record">
    <div class="module-card__heading">
        <div>
            <span class="operations-eyebrow">Live school data</span>
            <h2>Add {{ strtolower($screenConfig['title']) }}</h2>
            <p>Save a school-scoped record here. It will be available to permitted staff across this workspace.</p>
        </div>
    </div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.workspace.records.store', ['module' => $module, 'screen' => $screen]) }}" data-operations-form data-unsaved-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name or title</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Reference or detail</span><input name="detail" value="{{ old('detail') }}" maxlength="255"></label>
            <label class="operations-field"><span>Owner or audience</span><input name="owner" value="{{ old('owner') }}" maxlength="180"></label>
            <label class="operations-field"><span>Effective date</span><input name="effective_date" type="date" value="{{ old('effective_date') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status" required>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(old('status', 'draft') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><textarea name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Records are stored against {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Save record</button></div>
    </form>
</section>

<section class="module-card operations-list-card" data-operations-list data-operations-import-url="{{ route('school-admin.workspace.records.import', ['module' => $module, 'screen' => $screen]) }}">
    <div class="operations-toolbar">
        <label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label>
        <div class="operations-toolbar-actions">
            <select data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
            <button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button>
            <button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button>
            <label class="ui-button ui-button--outline operations-upload"><svg class="icon icon-sm"><use href="#icon-upload"/></svg>Import CSV<input type="file" accept=".csv,.txt" data-operations-import></label>
            <button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button>
        </div>
    </div>
    <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Search, filters, export and bulk actions use this schoolâ€™s saved data.</span><span data-operations-selection>0 selected</span><button class="operations-text-button" type="button" data-operations-bulk disabled>Bulk actions</button></div>
    <form class="operations-bulk-form" method="POST" action="{{ route('school-admin.workspace.records.bulk', ['module' => $module, 'screen' => $screen]) }}" data-operations-bulk-form hidden>
        @csrf
        <label>Status action<select name="action" data-operations-bulk-action><option value="status">Set status</option><option value="delete">Delete selected</option></select></label>
        <label data-operations-bulk-status>New status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected($value === 'active')>{{ $label }}</option>@endforeach</select></label>
        <div data-operations-bulk-ids></div>
        <button class="ui-button ui-button--primary" type="submit">Apply</button>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th><th data-operations-column="name">Record</th><th data-operations-column="detail">Details</th><th data-operations-column="owner">Owner</th><th data-operations-column="effective_date">Effective date</th><th data-operations-column="updated">Updated</th><th data-operations-column="status">Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ strtolower(implode(' ', array_map(fn ($value) => (string) $value, $row))) }}" data-status="{{ $row['raw_status'] ?? strtolower(str_replace(' ', '_', $row['status'] ?? '')) }}">
                <td><input type="checkbox" value="{{ $row['id'] }}" data-operations-select aria-label="Select {{ $row['name'] }}"></td>
                <td data-operations-column="name"><strong>{{ $row['name'] }}</strong>@if(!empty($row['notes']))<small>{{ $row['notes'] }}</small>@endif</td>
                <td data-operations-column="detail">{{ $row['detail'] ?? 'â€”' }}</td>
                <td data-operations-column="owner">{{ $row['owner'] ?? 'â€”' }}</td>
                <td data-operations-column="effective_date">{{ $row['effective_date'] ?: 'â€”' }}</td>
                <td data-operations-column="updated">{{ $row['updated'] }}</td>
                <td data-operations-column="status"><x-ui.badge :status="$row['raw_status'] ?? 'draft'">{{ $row['status'] }}</x-ui.badge></td>
                <td><button class="operations-row-button" type="button" data-operations-view>View</button> <details class="operations-record-menu"><summary class="operations-row-button">Manage</summary><form method="POST" action="{{ route('school-admin.workspace.records.update', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" class="operations-record-edit">@csrf @method('PATCH')<label>Name<input name="name" value="{{ $row['name'] }}" required maxlength="180"></label><label>Detail<input name="detail" value="{{ $row['detail'] === 'â€”' ? '' : $row['detail'] }}" maxlength="255"></label><label>Owner<input name="owner" value="{{ $row['owner'] === 'â€”' ? '' : $row['owner'] }}" maxlength="180"></label><label>Date<input name="effective_date" type="date" value="{{ $row['effective_date'] }}"></label><label>Status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(($row['raw_status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label><label>Notes<textarea name="notes" rows="3" maxlength="5000">{{ $row['notes'] }}</textarea></label><button class="ui-button ui-button--primary" type="submit">Save changes</button></form><form method="POST" action="{{ route('school-admin.workspace.records.destroy', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" data-confirm="Delete {{ $row['name'] }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete record</button></form></details></td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No {{ strtolower($screenConfig['title']) }} yet</strong><span>Create a record above or import a CSV to start using this workspace.</span></div></td></tr>
        @endforelse
    </tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records match these filters</strong><span>Try a different search or reset the filters.</span></div></div>
    <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ count($rows) }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">â€¹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">â€º</button></div></div>
</section>

        @elseif ($screenKind === 'detail')
            <section class="operations-detail-layout"><article class="module-card operations-detail-card"><div class="operations-profile-header"><span class="operations-profile-avatar">{{ strtoupper(substr($screenConfig['title'], 0, 2)) }}</span><div><span class="operations-eyebrow">{{ $moduleConfig['label'] }} record</span><h2>{{ $detailBlocks[0]['value'] }}</h2><p>Permission-aware profile and activity overview.</p></div></div><div class="operations-detail-grid">@foreach ($detailBlocks as $block)<div><span>{{ $block['label'] }}</span><strong>{{ $block['value'] }}</strong></div>@endforeach</div></article><article class="module-card operations-activity-card"><div class="module-card__heading"><h2>Activity history</h2></div><div class="operations-empty"><strong>No activity records</strong><span>Authorized changes will appear here.</span></div></article></section>
        @elseif ($screenKind === 'workflow' || $screenKind === 'calendar')
            <section class="module-card operations-workflow-card"><div class="module-card__heading"><div><h2>{{ $screenConfig['title'] }} workflow</h2><p>Workflow and calendar records are loaded from the school database.</p></div></div><div class="operations-empty"><strong>No records available</strong><span>There is no live data for this screen yet.</span></div></section>
        @elseif ($module === 'settings' && $screen === 'users')
            <section class="module-card operations-form-card" id="create-school-user">
    <div class="module-card__heading"><div><h2>Create staff login</h2><p>Each staff member gets an individual login scoped to {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.users.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Full name</span><input name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Email address</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Role</span><select name="role" required><option value="">Select a role</option>@foreach($staffRoles as $role => $label)<option value="{{ $role }}" @selected(old('role') === $role)>{{ $label }}</option>@endforeach</select>@error('role')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Initial password</span><input type="password" name="password" required autocomplete="new-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Confirm password</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        </div>
        <div class="operations-form-footer"><span>Use at least 10 characters with letters and numbers. Share the password securely.</span><button class="ui-button ui-button--primary" type="submit">Create login</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>School accounts</h2><p>Only accounts belonging to {{ $school->name }} are shown here.</p></div><span class="operations-report-count">{{ $rowsTotal }} users</span></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last sign-in</th><th>Status</th><th>Access</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr><td>{{ $row['name'] }}</td><td>{{ $row['detail'] }}</td><td>{{ $row['owner'] }}</td><td>{{ $row['updated'] }}</td><td>{{ $row['status'] }}</td><td>
                @if($row['can_disable'])
                    <form method="POST" action="{{ route('school-admin.users.status', ['user' => $row['id']]) }}" class="operations-row-actions">
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $row['status'] === 'Disabled' ? 1 : 0 }}">
                        <button class="operations-row-button" type="submit">{{ $row['status'] === 'Disabled' ? 'Enable login' : 'Disable login' }}</button>
                    </form>
                @else
                    <span>Current account</span>
                @endif
                @if(($canAssignRoles ?? false) && isset($roles) && $roles->isNotEmpty())
                    <form method="POST" action="{{ route('school-admin.users.roles', ['user' => $row['id']]) }}" class="operations-row-actions">
                        @csrf @method('PUT')
                        <select name="roles[]" aria-label="Role for {{ $row['name'] }}">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected(in_array((int) $role->id, $row['role_ids'] ?? [], true) || $role->slug === ($row['role_slug'] ?? null))>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <button class="operations-row-button" type="submit">Save role</button>
                    </form>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No staff logins yet</strong><span>Create individual accounts above. They can sign in with their own email and password.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="operations-pagination">{{ $rows->links() }}</div>
    @endif
</section>

        @else
            <section class="module-card operations-list-card" data-operations-list>
                <div class="operations-toolbar"><label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label><div class="operations-toolbar-actions"><select data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($rowStatusOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select><button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button><button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button><button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button><button class="ui-button ui-button--outline" type="button" data-operations-columns aria-expanded="false"><svg class="icon icon-sm"><use href="#icon-settings"/></svg>Columns</button></div></div>
                <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Live school data Â· filters and exports respect this view</span><span data-operations-selection>0 selected</span></div>
                <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th>@foreach ($columns as $column)<th data-operations-column="{{ $column['key'] }}">{{ $column['label'] }}</th>@endforeach<th>Actions</th></tr></thead><tbody>@forelse ($rows as $row)<tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ strtolower(implode(' ', array_map(fn ($value) => (string) $value, $row))) }}" data-status="{{ strtolower($row['status'] ?? '') }}"><td><input type="checkbox" data-operations-select aria-label="Select record"></td>@foreach ($columns as $column)<td data-operations-column="{{ $column['key'] }}">{{ $row[$column['key']] ?? 'â€”' }}</td>@endforeach<td>@if($module === 'hr' && $screen === 'employee-list' && !empty($row['id']))@if($row['can_disable'] ?? false)<form method="POST" action="{{ route('school-admin.users.status', ['user' => $row['id']]) }}" class="operations-row-actions">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $row['status'] === 'Disabled' ? 1 : 0 }}"><button class="operations-row-button" type="submit">{{ $row['status'] === 'Disabled' ? 'Enable login' : 'Disable login' }}</button></form>@else<span class="operations-row-button">Current account</span>@endif @else<div class="operations-row-actions"><button class="operations-row-button" type="button" data-operations-view>View</button></div>@endif</td></tr> @empty <tr><td colspan="{{ count($columns) + 2 }}">No records found.</td></tr> @endforelse</tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records found</strong><span>Live records will appear here after data is added.</span></div></div>
                <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ count($rows) }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">â€¹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">â€º</button></div></div>
            </section>
        @endif
    </div>
</div>

@endif
@break
@case('reports')
<div id="main-content" class="content operations-content operations-content--reports">
    <div class="operations-page operations-report-center" data-report-center>
        <div class="operations-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><strong>Report Center</strong></div>
        <section class="operations-page-heading"><div><span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-chart"/></svg>Reports management</span><h1>{{ $screen === 'categories' ? 'Report Center' : $screenConfig['title'] }}</h1><p>Run academic, administrative and financial reports using the current school scope.</p></div><div class="operations-heading-actions"><button class="ui-button ui-button--outline" type="button" data-report-preview>Preview</button><button class="ui-button ui-button--outline" type="button" data-report-export="CSV">Export CSV</button><button class="ui-button ui-button--primary" type="button" data-report-export="PDF">Print / PDF</button></div></section>
        <section class="operations-stat-grid" aria-label="Report center summary">@foreach ($stats as $stat)<article class="operations-stat-card"><div class="operations-stat-card__top"><span class="operations-stat-icon operations-stat-icon--{{ $stat['tone'] }}"><svg class="icon"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span class="operations-stat-live">Live</span></div><strong>{{ $stat['value'] }}</strong><span>{{ $stat['label'] }}</span><small>{{ $stat['hint'] }}</small></article>@endforeach</section>
        <section class="module-card"><div class="module-card__heading"><div><h2>Report scope</h2><p>Choose filters and generate an authorized report from live records.</p></div></div><form class="operations-report-filters" data-report-filters><label class="operations-field"><span>Date from</span><input type="date" required data-report-filter="date_from"></label><label class="operations-field"><span>Date to</span><input type="date" required data-report-filter="date_to"></label><label class="operations-field"><span>School</span><input type="text" value="{{ $school->name }}" readonly></label><div class="operations-report-filter-actions"><button class="ui-button ui-button--primary" type="submit">Apply filters</button><button class="ui-button ui-button--quiet" type="button" data-report-reset>Reset</button></div></form></section>
        <section class="module-card operations-report-table-card"><div class="module-card__heading"><div><h2>Saved reports</h2><p>{{ $rowsTotal }} reports match the current scope.</p></div></div><div class="operations-report-table-wrap"><table class="data-table operations-report-table"><thead><tr><th>Report</th><th>Category</th><th>Format</th><th>Last run</th><th>Status</th></tr></thead><tbody>@forelse ($rows as $row)<tr data-report-row><td>{{ $row['name'] }}</td><td>{{ $row['detail'] }}</td><td>{{ $row['owner'] }}</td><td>{{ $row['updated'] }}</td><td>{{ $row['status'] }}</td></tr>@empty<tr><td colspan="5"><div class="operations-empty"><strong>No saved reports found</strong><span>Reports will appear after a report view is saved.</span></div></td></tr>@endforelse</tbody></table></div>@if($rows instanceof \Illuminate\Contracts\Pagination\Paginator)<div class="operations-pagination">{{ $rows->links() }}</div>@endif</section>
        <div class="operations-report-modal" data-report-modal hidden role="dialog" aria-modal="true" aria-label="Report preview">
            <div class="operations-report-modal__panel">
                <div class="module-card__heading"><div><h2>Report preview</h2><p>{{ $school->name }} Â· {{ $screenConfig['title'] }}</p></div><button class="ui-button ui-button--outline" type="button" data-report-close>Close</button></div>
                <div class="operations-report-table-wrap"><table class="data-table operations-report-table"><thead><tr><th>Report</th><th>Category</th><th>Format</th><th>Last run</th><th>Status</th></tr></thead><tbody>@forelse ($rows as $row)<tr><td>{{ $row['name'] }}</td><td>{{ $row['detail'] }}</td><td>{{ $row['owner'] }}</td><td>{{ $row['updated'] }}</td><td>{{ $row['status'] }}</td></tr>@empty<tr><td colspan="5">No saved reports in scope.</td></tr>@endforelse</tbody></table></div>
                <div class="operations-form-footer"><span>Preview reflects the current school scope.</span><button class="ui-button ui-button--primary" type="button" data-report-print>Print report</button></div>
            </div>
        </div>
    </div>
</div>
@break
@default
<div class="content school-admin-content operations-content operations-content--{{ $module }}" id="main-content" tabindex="-1">
    <div class="operations-page" data-operations-kind="{{ $screenKind }}">
        <div class="operations-breadcrumbs"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a><span>/</span><a href="{{ route('school-admin.operations.index', ['module' => $module]) }}">{{ $moduleConfig['label'] }}</a><span>/</span><strong>{{ $screenConfig['title'] }}</strong></div>
        <section class="operations-page-heading"><div><span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-{{ $moduleConfig['icon'] }}"/></svg>{{ $moduleConfig['label'] }} management</span><h1>{{ $screenConfig['title'] }}</h1><p>{{ $screenConfig['description'] }}</p></div><div class="operations-heading-actions">@if($module === 'library')<a class="ui-button ui-button--primary" href="#library-{{ in_array($screen, ['book-copies', 'stock-verification'], true) ? 'copy' : ($screen === 'reservation' ? 'reservation' : ($screen === 'issue' ? 'issue' : 'book')) }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'transport')<a class="ui-button ui-button--primary" href="#transport-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'payroll')<a class="ui-button ui-button--primary" href="#payroll-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'inventory')<a class="ui-button ui-button--primary" href="#inventory-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'hostel')<a class="ui-button ui-button--primary" href="#hostel-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'hr')<a class="ui-button ui-button--primary" href="#hr-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'front-office')<a class="ui-button ui-button--primary" href="#front-office-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'communication')<a class="ui-button ui-button--primary" href="#communication-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'events')<a class="ui-button ui-button--primary" href="#events-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'health')<a class="ui-button ui-button--primary" href="#health-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'help-desk')<a class="ui-button ui-button--primary" href="#help-desk-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'certificates')<a class="ui-button ui-button--primary" href="#certificates-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($module === 'id-cards')<a class="ui-button ui-button--primary" href="#id-cards-{{ $screen }}-form">{{ $screenConfig['action'] }}</a>@elseif($genericCrud)<a class="ui-button ui-button--primary" href="#create-workspace-record">Add record</a>@elseif($module === 'settings' && $screen === 'users')<a class="ui-button ui-button--primary" href="#create-school-user">Add user</a>@elseif($screenKind === 'form')<button class="ui-button ui-button--primary" type="button" data-operations-scroll-form>{{ $screenConfig['action'] }}</button>@else<button class="ui-button ui-button--primary" type="button" data-operations-action="{{ $screenConfig['action'] }}">{{ $screenConfig['action'] }}</button>@endif</div></section>
        @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="vendor-error-notice" role="alert">{{ $errors->first() }}</div>@endif
        <section class="operations-stat-grid" aria-label="{{ $moduleConfig['label'] }} summary">@foreach ($stats as $stat)<article class="operations-stat-card"><div class="operations-stat-card__top"><span class="operations-stat-icon operations-stat-icon--{{ $stat['tone'] }}"><svg class="icon"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span class="operations-stat-live">Live</span></div><strong>{{ $stat['value'] }}</strong><span>{{ $stat['label'] }}</span><small>{{ $stat['hint'] }}</small></article>@endforeach</section>

        @if ($module === 'library')
            @php
    $libraryBooks = $libraryBooks ?? collect();
    $libraryCopies = $libraryCopies ?? collect();
    $libraryReservations = $libraryReservations ?? collect();
    $libraryActiveLoans = $libraryActiveLoans ?? collect();
    $libraryBorrowers = $libraryBorrowers ?? collect();
    $availableCopies = $libraryCopies->where('status', \App\Models\BookCopy::STATUS_AVAILABLE);
@endphp

@if (in_array($screen, ['catalogue', 'add-book'], true))
<section class="module-card operations-form-card" id="library-book-form">
    <div class="module-card__heading"><div><h2>Add book</h2><p>Add a title to the {{ $school->name }} catalogue. Register physical copies afterwards from Book copies.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.books.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Author</span><input name="author" value="{{ old('author') }}" maxlength="255"></label>
            <label class="operations-field"><span>ISBN</span><input name="isbn" value="{{ old('isbn') }}" maxlength="20"></label>
            <label class="operations-field"><span>Publisher</span><input name="publisher" value="{{ old('publisher') }}" maxlength="255"></label>
            <label class="operations-field"><span>Edition</span><input name="edition" value="{{ old('edition') }}" maxlength="60"></label>
            <label class="operations-field"><span>Published year</span><input name="published_year" type="number" min="1000" max="{{ now()->year }}" value="{{ old('published_year') }}"></label>
            <label class="operations-field"><span>Category</span><input name="category" value="{{ old('category') }}" maxlength="120"></label>
            <label class="operations-field"><span>Shelf location</span><input name="shelf_location" value="{{ old('shelf_location') }}" maxlength="120"></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3">{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Catalogue entries are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Add book</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Book catalogue</h2><p>{{ $libraryBooks instanceof \Illuminate\Contracts\Pagination\Paginator ? $libraryBooks->total() : $libraryBooks->count() }} titles Â· {{ $libraryCopies->count() }} copies Â· {{ $availableCopies->count() }} available</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Category</th><th>Copies</th><th>Available</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($libraryBooks as $book)
            <tr>
                <td><strong>{{ $book->title }}</strong>@if($book->shelf_location)<small>{{ $book->shelf_location }}</small>@endif</td>
                <td>{{ $book->author ?: 'â€”' }}</td><td>{{ $book->isbn ?: 'â€”' }}</td><td>{{ $book->category ?: 'â€”' }}</td>
                <td>{{ $book->copies_count }}</td><td>{{ $book->available_copies_count }}</td><td>{{ $book->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.library.books.update', ['book' => $book->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Title<input name="title" value="{{ $book->title }}" maxlength="255" required></label>
                            <label>Author<input name="author" value="{{ $book->author }}" maxlength="255"></label>
                            <label>ISBN<input name="isbn" value="{{ $book->isbn }}" maxlength="20"></label>
                            <label>Category<input name="category" value="{{ $book->category }}" maxlength="120"></label>
                            <label>Shelf location<input name="shelf_location" value="{{ $book->shelf_location }}" maxlength="120"></label>
                            <label>Status<select name="is_active"><option value="1" @selected($book->is_active)>Active</option><option value="0" @selected(! $book->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.library.books.destroy', ['book' => $book->id]) }}" data-confirm="Delete {{ $book->title }}? Copies with active loans cannot be deleted." class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No books yet</strong><span>Add the first title using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @if ($libraryBooks instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="operations-pagination">{{ $libraryBooks->links() }}</div>
    @endif
</section>
@endif

@if (in_array($screen, ['book-copies', 'stock-verification'], true))
<section class="module-card operations-form-card" id="library-copy-form">
    <div class="module-card__heading"><div><h2>Register copy</h2><p>Each physical copy needs a unique accession number within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.copies.store', ['book' => '__BOOK__']) }}" data-library-copy-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Book</span><select name="book_id" required data-library-book-select><option value="">Select a book</option>@foreach($libraryBooks as $book)<option value="{{ $book->id }}" @selected((string) old('book_id') === (string) $book->id)>{{ $book->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Accession number</span><input name="accession_number" value="{{ old('accession_number') }}" maxlength="60" required></label>
            <label class="operations-field"><span>Barcode</span><input name="barcode" value="{{ old('barcode') }}" maxlength="60"></label>
            <label class="operations-field"><span>Condition</span><select name="condition"><option value="good">Good</option><option value="fair">Fair</option><option value="poor">Poor</option></select></label>
            <label class="operations-field"><span>Purchased on</span><input name="purchased_on" type="date" value="{{ old('purchased_on') }}"></label>
            <label class="operations-field"><span>Price</span><input name="price" type="number" min="0" step="0.01" value="{{ old('price') }}"></label>
        </div>
        <div class="operations-form-footer"><span>New copies start as available.</span><button class="ui-button ui-button--primary" type="submit">Register copy</button></div>
    </form>
</section>
<script>document.querySelectorAll('[data-library-copy-form]').forEach(function (f) { var s = f.querySelector('[data-library-book-select]'); var template = f.action; var sync = function () { f.action = template.replace('__BOOK__', s.value || '__BOOK__'); }; s.addEventListener('change', sync); sync(); });</script>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>{{ $screen === 'stock-verification' ? 'Stock verification' : 'Book copies' }}</h2><p>{{ $libraryCopies->count() }} copies on record for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Accession</th><th>Book</th><th>Barcode</th><th>Condition</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($libraryCopies as $copy)
            <tr>
                <td><strong>{{ $copy->accession_number }}</strong></td><td>{{ $copy->book?->title ?: 'â€”' }}</td><td>{{ $copy->barcode ?: 'â€”' }}</td><td>{{ $copy->condition ?: 'â€”' }}</td><td>{{ ucfirst($copy->status) }}</td>
                <td>
                    @if($screen === 'stock-verification')
                        <form method="POST" action="{{ route('school-admin.library.copies.verify', ['copy' => $copy->id]) }}" class="operations-row-actions">@csrf<input type="hidden" name="present" value="1"><button class="operations-row-button" type="submit">Verify present</button></form>
                        <form method="POST" action="{{ route('school-admin.library.copies.verify', ['copy' => $copy->id]) }}" class="operations-row-actions">@csrf<input type="hidden" name="present" value="0"><button class="operations-row-button" type="submit">Mark missing</button></form>
                    @else
                        <form method="POST" action="{{ route('school-admin.library.copies.update', ['copy' => $copy->id]) }}" class="operations-row-actions">@csrf @method('PATCH')
                            <select name="status" aria-label="Status for {{ $copy->accession_number }}">@foreach(\App\Models\BookCopy::STATUSES as $status)<option value="{{ $status }}" @selected($copy->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Save</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No copies yet</strong><span>Register a copy using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'issue')
<section class="module-card operations-form-card" id="library-issue-form">
    <div class="module-card__heading"><div><h2>Issue book</h2><p>Select an available copy and a student or staff borrower.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.loans.issue') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Copy</span><select name="book_copy_id" required><option value="">Select an available copy</option>@foreach($availableCopies as $copy)<option value="{{ $copy->id }}" @selected((string) old('book_copy_id') === (string) $copy->id)>{{ $copy->accession_number }} â€” {{ $copy->book?->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Borrower</span><select name="borrower" required><option value="">Select borrower</option>@foreach($libraryBorrowers as $borrower)<option value="{{ $borrower['value'] }}" @selected(old('borrower') === $borrower['value'])>{{ $borrower['label'] }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Due date</span><input name="due_at" type="date" value="{{ old('due_at') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Default loan period is 14 days.</span><button class="ui-button ui-button--primary" type="submit">Issue book</button></div>
    </form>
</section>
@endif

@if (in_array($screen, ['issue', 'return', 'overdue'], true))
<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>{{ $screen === 'overdue' ? 'Overdue loans' : 'Active loans' }}</h2><p>{{ $libraryActiveLoans->count() }} books currently out.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Borrower</th><th>Book</th><th>Accession</th><th>Issued</th><th>Due</th><th>Status</th><th>Fine</th><th>Actions</th></tr></thead><tbody>
        @forelse($libraryActiveLoans->when($screen === 'overdue', fn ($loans) => $loans->filter(fn ($loan) => $loan->isOverdue())) as $loan)
            <tr>
                <td><strong>{{ $loan->borrower_name }}</strong><small>{{ ucfirst($loan->borrower_type) }}</small></td>
                <td>{{ $loan->copy?->book?->title ?: 'â€”' }}</td><td>{{ $loan->copy?->accession_number ?: 'â€”' }}</td>
                <td>{{ $loan->issued_at?->format('d M Y') }}</td><td>{{ $loan->due_at?->format('d M Y') }}</td>
                <td>{{ $loan->isOverdue() ? 'Overdue' : ucfirst($loan->status) }}</td>
                <td>{{ number_format(app(\App\Services\LibraryService::class)->calculateFine($loan->school, $loan), 2) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.library.loans.return', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf
                        <select name="copy_status" aria-label="Return condition"><option value="available">Available</option><option value="damaged">Damaged</option><option value="lost">Lost</option></select>
                        <button class="operations-row-button" type="submit">Return</button>
                    </form>
                    <form method="POST" action="{{ route('school-admin.library.loans.renew', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Renew 14 days</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No active loans</strong><span>Issued books will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

@if ($screen === 'return')
<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Closed loans &amp; fines</h2><p>Record fine payments or waive fines for returned books.</p></div></div>
    @php
        $closedLoans = \App\Models\BookLoan::query()->where('school_id', $school->getKey())->whereNotIn('status', \App\Models\BookLoan::ACTIVE_STATUSES)->with('copy.book')->latest('returned_at')->limit(50)->get();
    @endphp
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Borrower</th><th>Book</th><th>Returned</th><th>Status</th><th>Fine</th><th>Paid</th><th>Outstanding</th><th>Actions</th></tr></thead><tbody>
        @forelse($closedLoans as $loan)
            <tr>
                <td>{{ $loan->borrower_name }}</td><td>{{ $loan->copy?->book?->title ?: 'â€”' }}</td><td>{{ $loan->returned_at?->format('d M Y') ?: 'â€”' }}</td><td>{{ ucfirst($loan->status) }}{{ $loan->fine_waived ? ' (waived)' : '' }}</td>
                <td>{{ number_format((float) $loan->fine_amount, 2) }}</td><td>{{ number_format((float) $loan->fine_paid_amount, 2) }}</td><td>{{ number_format((float) $loan->fine_outstanding, 2) }}</td>
                <td>
                    @if((float) $loan->fine_outstanding > 0)
                        <form method="POST" action="{{ route('school-admin.library.loans.fine-payment', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf<input name="amount" type="number" min="0.01" step="0.01" max="{{ $loan->fine_outstanding }}" required aria-label="Payment amount"><button class="operations-row-button" type="submit">Record payment</button></form>
                        <form method="POST" action="{{ route('school-admin.library.loans.waive-fine', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Waive fine</button></form>
                    @else
                        <span>Settled</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No closed loans yet</strong><span>Returned books and their fines will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif
@endif

@if ($screen === 'reservation')
<section class="module-card operations-form-card" id="library-reservation-form">
    <div class="module-card__heading"><div><h2>New reservation</h2><p>Reserve a title for a student or staff borrower.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.reservations.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Book</span><select name="book_id" required><option value="">Select a book</option>@foreach($libraryBooks->where('is_active', true) as $book)<option value="{{ $book->id }}" @selected((string) old('book_id') === (string) $book->id)>{{ $book->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Borrower</span><select name="borrower" required><option value="">Select borrower</option>@foreach($libraryBorrowers as $borrower)<option value="{{ $borrower['value'] }}" @selected(old('borrower') === $borrower['value'])>{{ $borrower['label'] }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Expires</span><input name="expires_at" type="date" value="{{ old('expires_at') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Reservations expire after 7 days by default.</span><button class="ui-button ui-button--primary" type="submit">Create reservation</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Reservations</h2><p>Fulfil a waiting reservation by issuing an available copy of the book.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Borrower</th><th>Book</th><th>Reserved</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($libraryReservations as $reservation)
            <tr>
                <td><strong>{{ $reservation->borrower_name }}</strong><small>{{ ucfirst($reservation->borrower_type) }}</small></td>
                <td>{{ $reservation->book?->title ?: 'â€”' }}</td><td>{{ $reservation->reserved_at?->format('d M Y') }}</td><td>{{ $reservation->expires_at?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ ucfirst($reservation->status) }}</td>
                <td>
                    @if($reservation->status === \App\Models\BookReservation::STATUS_WAITING)
                        <form method="POST" action="{{ route('school-admin.library.reservations.fulfil', ['reservation' => $reservation->id]) }}" class="operations-row-actions">@csrf
                            <select name="book_copy_id" required aria-label="Copy to issue"><option value="">Select copy</option>@foreach($availableCopies->where('book_id', $reservation->book_id) as $copy)<option value="{{ $copy->id }}">{{ $copy->accession_number }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Fulfil &amp; issue</button>
                        </form>
                        <form method="POST" action="{{ route('school-admin.library.reservations.cancel', ['reservation' => $reservation->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @else
                        <span>â€”</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No reservations yet</strong><span>Create a reservation using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'transport')
            @php
    $transportVehicles = $transportVehicles ?? collect();
    $transportDrivers = $transportDrivers ?? collect();
    $transportRoutes = $transportRoutes ?? collect();
    $transportStops = $transportStops ?? collect();
    $transportAllocations = $transportAllocations ?? collect();
    $transportMaintenance = $transportMaintenance ?? collect();
    $transportStudents = $transportStudents ?? collect();
    $selectedRouteId = $transportSelectedRouteId ?? null;
@endphp

@if ($screen === 'vehicles')
<section class="module-card operations-form-card" id="transport-vehicles-form">
    <div class="module-card__heading"><div><h2>Add vehicle</h2><p>Register a bus or van for {{ $school->name }}. Registration numbers must be unique in this school.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.vehicles.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Registration number</span><input name="registration_number" value="{{ old('registration_number') }}" maxlength="30" required></label>
            <label class="operations-field"><span>Type</span><select name="type"><option value="bus">Bus</option><option value="minibus">Minibus</option><option value="van">Van</option></select></label>
            <label class="operations-field"><span>Make</span><input name="make" value="{{ old('make') }}" maxlength="255"></label>
            <label class="operations-field"><span>Model</span><input name="model" value="{{ old('model') }}" maxlength="255"></label>
            <label class="operations-field"><span>Capacity</span><input name="capacity" type="number" min="1" max="200" value="{{ old('capacity') }}"></label>
            <label class="operations-field"><span>Fuel type</span><input name="fuel_type" value="{{ old('fuel_type') }}" maxlength="20"></label>
            <label class="operations-field"><span>Insurance expiry</span><input name="insurance_expiry" type="date" value="{{ old('insurance_expiry') }}"></label>
            <label class="operations-field"><span>Fitness expiry</span><input name="fitness_expiry" type="date" value="{{ old('fitness_expiry') }}"></label>
            <label class="operations-field"><span>Odometer (km)</span><input name="odometer_km" type="number" min="0" value="{{ old('odometer_km') }}"></label>
            <label class="operations-field"><span>GPS device ID</span><input name="gps_device_id" value="{{ old('gps_device_id') }}" maxlength="80"></label>
        </div>
        <div class="operations-form-footer"><span>Vehicles are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Add vehicle</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Vehicles</h2><p>{{ $transportVehicles->count() }} vehicles on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Registration</th><th>Type</th><th>Capacity</th><th>Insurance</th><th>Fitness</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportVehicles as $vehicle)
            <tr>
                <td><strong>{{ $vehicle->registration_number }}</strong>@if($vehicle->make)<small>{{ $vehicle->make }} {{ $vehicle->model }}</small>@endif</td>
                <td>{{ ucfirst($vehicle->type) }}</td><td>{{ $vehicle->capacity ?: 'â€”' }}</td>
                <td>{{ $vehicle->insurance_expiry?->format('d M Y') ?: 'â€”' }}{{ $vehicle->insuranceExpiringSoon() ? ' (expiring)' : '' }}</td>
                <td>{{ $vehicle->fitness_expiry?->format('d M Y') ?: 'â€”' }}{{ $vehicle->fitnessExpiringSoon() ? ' (expiring)' : '' }}</td>
                <td>{{ $vehicle->is_active ? ucfirst($vehicle->status) : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.transport.vehicles.update', ['vehicle' => $vehicle->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Registration<input name="registration_number" value="{{ $vehicle->registration_number }}" maxlength="30" required></label>
                            <label>Type<select name="type"><option value="bus" @selected($vehicle->type === 'bus')>Bus</option><option value="minibus" @selected($vehicle->type === 'minibus')>Minibus</option><option value="van" @selected($vehicle->type === 'van')>Van</option></select></label>
                            <label>Capacity<input name="capacity" type="number" min="1" max="200" value="{{ $vehicle->capacity }}"></label>
                            <label>Insurance expiry<input name="insurance_expiry" type="date" value="{{ $vehicle->insurance_expiry?->format('Y-m-d') }}"></label>
                            <label>Fitness expiry<input name="fitness_expiry" type="date" value="{{ $vehicle->fitness_expiry?->format('Y-m-d') }}"></label>
                            <label>Status<select name="status">@foreach(\App\Models\Vehicle::STATUSES as $status)<option value="{{ $status }}" @selected($vehicle->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                            <label>GPS device ID<input name="gps_device_id" value="{{ $vehicle->gps_device_id }}" maxlength="80"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.transport.vehicles.destroy', ['vehicle' => $vehicle->id]) }}" data-confirm="Delete {{ $vehicle->registration_number }}?" class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No vehicles yet</strong><span>Add the first vehicle using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'drivers')
<section class="module-card operations-form-card" id="transport-drivers-form">
    <div class="module-card__heading"><div><h2>Add driver</h2><p>Drivers are scoped to {{ $school->name }}. Optionally link a staff login.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.drivers.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Full name</span><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Phone</span><input name="phone" value="{{ old('phone') }}" maxlength="30"></label>
            <label class="operations-field"><span>Licence number</span><input name="license_number" value="{{ old('license_number') }}" maxlength="60"></label>
            <label class="operations-field"><span>Licence expiry</span><input name="license_expiry" type="date" value="{{ old('license_expiry') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status">@foreach(\App\Models\TransportDriver::STATUSES as $status)<option value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}"></label>
        </div>
        <div class="operations-form-footer"><span>Expired licences block route assignment.</span><button class="ui-button ui-button--primary" type="submit">Add driver</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Drivers</h2><p>{{ $transportDrivers->count() }} drivers on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Phone</th><th>Licence</th><th>Expiry</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportDrivers as $driver)
            <tr>
                <td><strong>{{ $driver->name }}</strong></td><td>{{ $driver->phone ?: 'â€”' }}</td><td>{{ $driver->license_number ?: 'â€”' }}</td>
                <td>{{ $driver->license_expiry?->format('d M Y') ?: 'â€”' }}{{ $driver->licenseExpired() ? ' (expired)' : ($driver->licenseExpiringSoon() ? ' (expiring)' : '') }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $driver->status)) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.transport.drivers.update', ['driver' => $driver->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $driver->name }}" maxlength="255" required></label>
                            <label>Phone<input name="phone" value="{{ $driver->phone }}" maxlength="30"></label>
                            <label>Licence number<input name="license_number" value="{{ $driver->license_number }}" maxlength="60"></label>
                            <label>Licence expiry<input name="license_expiry" type="date" value="{{ $driver->license_expiry?->format('Y-m-d') }}"></label>
                            <label>Status<select name="status">@foreach(\App\Models\TransportDriver::STATUSES as $status)<option value="{{ $status }}" @selected($driver->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.transport.drivers.destroy', ['driver' => $driver->id]) }}" data-confirm="Delete driver {{ $driver->name }}?" class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No drivers yet</strong><span>Add the first driver using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'route-builder')
<section class="module-card operations-form-card" id="transport-route-builder-form">
    <div class="module-card__heading"><div><h2>Create route</h2><p>Assign a vehicle and driver now, or assign them afterwards from the route list.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.routes.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Route name</span><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="30" required></label>
            <label class="operations-field"><span>Start point</span><input name="start_point" value="{{ old('start_point') }}" maxlength="255"></label>
            <label class="operations-field"><span>End point</span><input name="end_point" value="{{ old('end_point') }}" maxlength="255"></label>
            <label class="operations-field"><span>Vehicle</span><select name="vehicle_id"><option value="">Unassigned</option>@foreach($transportVehicles->where('is_active', true) as $vehicle)<option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id') === (string) $vehicle->id)>{{ $vehicle->registration_number }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Driver</span><select name="driver_id"><option value="">Unassigned</option>@foreach($transportDrivers->where('status', \App\Models\TransportDriver::STATUS_ACTIVE) as $driver)<option value="{{ $driver->id }}" @selected((string) old('driver_id') === (string) $driver->id)>{{ $driver->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Distance (km)</span><input name="distance_km" type="number" min="0" step="0.01" value="{{ old('distance_km') }}"></label>
            <label class="operations-field"><span>Estimated minutes</span><input name="estimated_minutes" type="number" min="0" value="{{ old('estimated_minutes') }}"></label>
        </div>
        <div class="operations-form-footer"><span>A vehicle/driver can belong to only one active route.</span><button class="ui-button ui-button--primary" type="submit">Create route</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Routes</h2><p>Build stops for a route from the Stops screen.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Route</th><th>Vehicle</th><th>Driver</th><th>Stops</th><th>Students</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportRoutes as $route)
            <tr>
                <td><strong>{{ $route->name }}</strong><small>{{ $route->code }} Â· {{ $route->start_point }} â†’ {{ $route->end_point }}</small></td>
                <td>{{ $route->vehicle?->registration_number ?: 'Unassigned' }}</td><td>{{ $route->driver?->name ?: 'Unassigned' }}</td>
                <td>{{ $route->stops_count }}</td><td>{{ $route->active_allocations_count }}</td><td>{{ ucfirst($route->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.transport.routes.assign', ['route' => $route->id]) }}" class="operations-row-actions">@csrf
                        <select name="vehicle_id" aria-label="Vehicle"><option value="">No vehicle</option>@foreach($transportVehicles->where('is_active', true) as $vehicle)<option value="{{ $vehicle->id }}" @selected((int) $route->vehicle_id === (int) $vehicle->id)>{{ $vehicle->registration_number }}</option>@endforeach</select>
                        <select name="driver_id" aria-label="Driver"><option value="">No driver</option>@foreach($transportDrivers->where('status', \App\Models\TransportDriver::STATUS_ACTIVE) as $driver)<option value="{{ $driver->id }}" @selected((int) $route->driver_id === (int) $driver->id)>{{ $driver->name }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Assign</button>
                    </form>
                    <form method="POST" action="{{ route('school-admin.transport.routes.destroy', ['route' => $route->id]) }}" data-confirm="Delete route {{ $route->name }}?" class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No routes yet</strong><span>Create the first route using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'stops')
<section class="module-card operations-form-card" id="transport-stops-form">
    <div class="module-card__heading"><div><h2>Add stop</h2><p>Stops are sequenced per route. Filter by route to manage one route at a time.</p></div></div>
    <form class="operations-form" method="GET" action="{{ route('school-admin.operations.screen', ['module' => 'transport', 'screen' => 'stops']) }}">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Filter route</span><select name="route_id" onchange="this.form.submit()"><option value="">All routes</option>@foreach($transportRoutes as $route)<option value="{{ $route->id }}" @selected((int) $selectedRouteId === (int) $route->id)>{{ $route->name }} ({{ $route->code }})</option>@endforeach</select></label>
        </div>
    </form>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.stops.store', ['route' => '__ROUTE__']) }}" data-transport-stop-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Route</span><select name="route_id" required data-transport-route-select><option value="">Select a route</option>@foreach($transportRoutes as $route)<option value="{{ $route->id }}" @selected((int) $selectedRouteId === (int) $route->id)>{{ $route->name }} ({{ $route->code }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Stop name</span><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Sequence</span><input name="sequence" type="number" min="1" value="{{ old('sequence') }}" placeholder="Auto"></label>
            <label class="operations-field"><span>Pickup time</span><input name="pickup_time" type="time" value="{{ old('pickup_time') }}"></label>
            <label class="operations-field"><span>Drop time</span><input name="drop_time" type="time" value="{{ old('drop_time') }}"></label>
            <label class="operations-field"><span>Distance (km)</span><input name="distance_km" type="number" min="0" step="0.01" value="{{ old('distance_km') }}"></label>
        </div>
        <div class="operations-form-footer"><span>Sequence defaults to the next stop on the route.</span><button class="ui-button ui-button--primary" type="submit">Add stop</button></div>
    </form>
</section>
<script>document.querySelectorAll('[data-transport-stop-form]').forEach(function (f) { var s = f.querySelector('[data-transport-route-select]'); var template = f.action; var sync = function () { f.action = template.replace('__ROUTE__', s.value || '__ROUTE__'); }; s.addEventListener('change', sync); sync(); });</script>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Stops</h2><p>{{ $transportStops->count() }} stops shown.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>#</th><th>Stop</th><th>Route</th><th>Pickup</th><th>Drop</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportStops as $stop)
            <tr>
                <td>{{ $stop->sequence }}</td><td><strong>{{ $stop->name }}</strong></td><td>{{ $stop->transportRoute?->name ?: 'â€”' }}</td>
                <td>{{ $stop->pickup_time ?: 'â€”' }}</td><td>{{ $stop->drop_time ?: 'â€”' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.transport.stops.update', ['stop' => $stop->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $stop->name }}" maxlength="255" required></label>
                            <label>Sequence<input name="sequence" type="number" min="1" value="{{ $stop->sequence }}"></label>
                            <label>Pickup time<input name="pickup_time" type="time" value="{{ $stop->pickup_time }}"></label>
                            <label>Drop time<input name="drop_time" type="time" value="{{ $stop->drop_time }}"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.transport.stops.destroy', ['stop' => $stop->id]) }}" data-confirm="Delete stop {{ $stop->name }}?" class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No stops yet</strong><span>Add a stop using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'allocation')
<section class="module-card operations-form-card" id="transport-allocation-form">
    <div class="module-card__heading"><div><h2>Allocate student</h2><p>A student can have only one active transport allocation. Vehicle capacity is enforced.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.allocations.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($transportStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Route</span><select name="transport_route_id" required><option value="">Select route</option>@foreach($transportRoutes->where('status', \App\Models\TransportRoute::STATUS_ACTIVE) as $route)<option value="{{ $route->id }}" @selected((string) old('transport_route_id') === (string) $route->id)>{{ $route->name }} ({{ $route->code }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Stop (optional)</span><select name="route_stop_id"><option value="">No specific stop</option>@foreach($transportStops as $stop)<option value="{{ $stop->id }}" @selected((string) old('route_stop_id') === (string) $stop->id)>{{ $stop->transportRoute?->name }} â€” {{ $stop->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Starts on</span><input name="starts_on" type="date" value="{{ old('starts_on') }}"></label>
            <label class="operations-field"><span>Pickup address</span><input name="pickup_address" value="{{ old('pickup_address') }}" maxlength="255"></label>
            <label class="operations-field"><span>Drop address</span><input name="drop_address" value="{{ old('drop_address') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Allocations are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Allocate student</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Allocations</h2><p>{{ $transportAllocations->count() }} allocations on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Route</th><th>Stop</th><th>Status</th><th>From</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportAllocations as $allocation)
            <tr>
                <td><strong>{{ $allocation->student?->full_name ?: 'â€”' }}</strong><small>{{ $allocation->student?->class_name }}</small></td>
                <td>{{ $allocation->transportRoute?->name ?: 'â€”' }}</td><td>{{ $allocation->routeStop?->name ?: 'â€”' }}</td>
                <td>{{ ucfirst($allocation->status) }}</td><td>{{ $allocation->starts_on?->format('d M Y') ?: 'â€”' }}</td>
                <td>
                    @if($allocation->status === \App\Models\StudentTransportAllocation::STATUS_ACTIVE)
                        <form method="POST" action="{{ route('school-admin.transport.allocations.cancel', ['allocation' => $allocation->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @else
                        <span>â€”</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No allocations yet</strong><span>Allocate a student using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'authorized-tracking')
<section class="module-card operations-list-card" id="transport-authorized-tracking-form">
    <div class="module-card__heading"><div><h2>Authorized tracking</h2><p>Live GPS positions require a configured GPS provider feed; assignments and device IDs are shown for authorized staff.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Route</th><th>Vehicle</th><th>Driver</th><th>GPS device</th><th>Students</th><th>Tracking</th></tr></thead><tbody>
        @forelse($transportRoutes->where('status', \App\Models\TransportRoute::STATUS_ACTIVE) as $route)
            <tr>
                <td><strong>{{ $route->name }}</strong><small>{{ $route->code }}</small></td>
                <td>{{ $route->vehicle?->registration_number ?: 'Unassigned' }}</td><td>{{ $route->driver?->name ?: 'Unassigned' }}</td>
                <td>{{ $route->vehicle?->gps_device_id ?: 'Not configured' }}</td><td>{{ $route->active_allocations_count }}</td>
                <td>{{ filled($route->vehicle?->gps_device_id) ? 'Device configured' : 'No GPS device' }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No active routes</strong><span>Create and assign a route in the Route builder screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'maintenance')
<section class="module-card operations-form-card" id="transport-maintenance-form">
    <div class="module-card__heading"><div><h2>Add maintenance record</h2><p>Completing a record returns its vehicle to active service when it was in maintenance.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.transport.maintenance.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Vehicle</span><select name="vehicle_id" required><option value="">Select vehicle</option>@foreach($transportVehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id') === (string) $vehicle->id)>{{ $vehicle->registration_number }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Type</span><select name="type">@foreach(\App\Models\VehicleMaintenance::TYPES as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Vendor</span><input name="vendor" value="{{ old('vendor') }}" maxlength="255"></label>
            <label class="operations-field"><span>Cost</span><input name="cost" type="number" min="0" step="0.01" value="{{ old('cost') }}"></label>
            <label class="operations-field"><span>Odometer (km)</span><input name="odometer_km" type="number" min="0" value="{{ old('odometer_km') }}"></label>
            <label class="operations-field"><span>Serviced on</span><input name="serviced_on" type="date" value="{{ old('serviced_on') }}"></label>
            <label class="operations-field"><span>Next due on</span><input name="next_due_on" type="date" value="{{ old('next_due_on') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status">@foreach(\App\Models\VehicleMaintenance::STATUSES as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3">{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Records are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Add record</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Maintenance</h2><p>{{ $transportMaintenance->count() }} records on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Title</th><th>Vehicle</th><th>Type</th><th>Serviced</th><th>Next due</th><th>Cost</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($transportMaintenance as $record)
            <tr>
                <td><strong>{{ $record->title }}</strong>@if($record->vendor)<small>{{ $record->vendor }}</small>@endif</td>
                <td>{{ $record->vehicle?->registration_number ?: 'â€”' }}</td><td>{{ ucfirst($record->type) }}</td>
                <td>{{ $record->serviced_on?->format('d M Y') ?: 'â€”' }}</td><td>{{ $record->next_due_on?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ number_format((float) $record->cost, 2) }}</td><td>{{ ucfirst($record->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.transport.maintenance.update', ['maintenance' => $record->id]) }}" class="operations-row-actions">@csrf @method('PATCH')
                        <select name="status" aria-label="Status for {{ $record->title }}">@foreach(\App\Models\VehicleMaintenance::STATUSES as $status)<option value="{{ $status }}" @selected($record->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Save</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No maintenance records yet</strong><span>Add a record using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'payroll')
            @php
    $payrollEmployees = $payrollEmployees ?? collect();
    $payrollStructures = $payrollStructures ?? collect();
    $payrollRuns = $payrollRuns ?? collect();
    $payrollPayslips = $payrollPayslips ?? collect();
    $payrollSelectedPayslip = $payrollSelectedPayslip ?? null;
    $activeStructureByUser = $payrollStructures->where('status', \App\Models\SalaryStructure::STATUS_ACTIVE)->keyBy('user_id');
@endphp

@if ($screen === 'salary-structure')
<section class="module-card operations-form-card" id="payroll-salary-structure-form">
    <div class="module-card__heading"><div><h2>Assign salary structure</h2><p>Assigning a new structure supersedes the employee's previous active structure for {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.payroll.structures.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="user_id" required><option value="">Select employee</option>@foreach($payrollEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('user_id') === (string) $employee->id)>{{ $employee->name }} ({{ ucfirst(str_replace('_', ' ', $employee->role)) }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Basic salary</span><input name="basic_salary" type="number" min="0" step="0.01" value="{{ old('basic_salary') }}" required></label>
            <label class="operations-field"><span>Effective from</span><input name="effective_from" type="date" value="{{ old('effective_from', now()->toDateString()) }}" required></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
            @for($i = 0; $i < 3; $i++)
                <label class="operations-field"><span>Allowance {{ $i + 1 }} name</span><input name="allowance_name[]" value="{{ old('allowance_name.'.$i) }}" maxlength="120"></label>
                <label class="operations-field"><span>Allowance {{ $i + 1 }} amount</span><input name="allowance_amount[]" type="number" min="0" step="0.01" value="{{ old('allowance_amount.'.$i) }}"></label>
                <label class="operations-field"><span>Deduction {{ $i + 1 }} name</span><input name="deduction_name[]" value="{{ old('deduction_name.'.$i) }}" maxlength="120"></label>
                <label class="operations-field"><span>Deduction {{ $i + 1 }} amount</span><input name="deduction_amount[]" type="number" min="0" step="0.01" value="{{ old('deduction_amount.'.$i) }}"></label>
            @endfor
        </div>
        <div class="operations-form-footer"><span>Gross = basic + allowances. Net = gross âˆ’ deductions.</span><button class="ui-button ui-button--primary" type="submit">Assign structure</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Salary structures</h2><p>{{ $payrollStructures->count() }} structures on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Basic</th><th>Allowances</th><th>Deductions</th><th>Effective</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($payrollStructures as $structure)
            <tr>
                <td><strong>{{ $structure->user?->name ?: 'â€”' }}</strong><small>{{ ucfirst(str_replace('_', ' ', (string) $structure->user?->role)) }}</small></td>
                <td>{{ number_format((float) $structure->basic_salary, 2) }}</td>
                <td>{{ number_format($structure->allowancesTotal(), 2) }}<small>{{ collect($structure->allowanceLines())->pluck('name')->implode(', ') }}</small></td>
                <td>{{ number_format($structure->deductionsTotal(), 2) }}<small>{{ collect($structure->deductionLines())->pluck('name')->implode(', ') }}</small></td>
                <td>{{ $structure->effective_from?->format('d M Y') }}{{ $structure->effective_to ? ' â†’ '.$structure->effective_to->format('d M Y') : '' }}</td>
                <td>{{ ucfirst($structure->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.payroll.structures.update', ['structure' => $structure->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Basic salary<input name="basic_salary" type="number" min="0" step="0.01" value="{{ $structure->basic_salary }}" required></label>
                            <label>Effective from<input name="effective_from" type="date" value="{{ $structure->effective_from?->format('Y-m-d') }}"></label>
                            @for($i = 0; $i < 3; $i++)
                                <label>Allowance {{ $i + 1 }} name<input name="allowance_name[]" value="{{ $structure->allowanceLines()[$i]['name'] ?? '' }}" maxlength="120"></label>
                                <label>Allowance {{ $i + 1 }} amount<input name="allowance_amount[]" type="number" min="0" step="0.01" value="{{ $structure->allowanceLines()[$i]['amount'] ?? '' }}"></label>
                                <label>Deduction {{ $i + 1 }} name<input name="deduction_name[]" value="{{ $structure->deductionLines()[$i]['name'] ?? '' }}" maxlength="120"></label>
                                <label>Deduction {{ $i + 1 }} amount<input name="deduction_amount[]" type="number" min="0" step="0.01" value="{{ $structure->deductionLines()[$i]['amount'] ?? '' }}"></label>
                            @endfor
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No salary structures yet</strong><span>Assign the first structure using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'payroll-run')
<section class="module-card operations-form-card" id="payroll-payroll-run-form">
    <div class="module-card__heading"><div><h2>Create payroll run</h2><p>One run per month. Generate payslips from active salary structures, then approve and mark paid.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.payroll.runs.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Year</span><input name="period_year" type="number" min="2000" max="2100" value="{{ old('period_year', now()->year) }}" required></label>
            <label class="operations-field"><span>Month</span><select name="period_month" required>@for($m = 1; $m <= 12; $m++)<option value="{{ $m }}" @selected((int) old('period_month', now()->month) === $m)>{{ now()->setMonth($m)->format('F') }}</option>@endfor</select></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Only employees with an active structure effective in the period are paid.</span><button class="ui-button ui-button--primary" type="submit">Create run</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Payroll runs</h2><p>{{ $payrollRuns->count() }} runs on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Period</th><th>Employees</th><th>Gross</th><th>Deductions</th><th>Net</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($payrollRuns as $run)
            <tr>
                <td><strong>{{ $run->period_label }}</strong></td><td>{{ $run->employee_count }}</td>
                <td>{{ number_format((float) $run->gross_total, 2) }}</td><td>{{ number_format((float) $run->deductions_total, 2) }}</td><td>{{ number_format((float) $run->net_total, 2) }}</td>
                <td>{{ ucfirst($run->status) }}</td>
                <td>
                    @if($run->status === \App\Models\PayrollRun::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.payroll.runs.generate', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Generate payslips</button></form>
                        <form method="POST" action="{{ route('school-admin.payroll.runs.cancel', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @elseif($run->status === \App\Models\PayrollRun::STATUS_GENERATED)
                        <form method="POST" action="{{ route('school-admin.payroll.runs.approve', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve</button></form>
                        <form method="POST" action="{{ route('school-admin.payroll.runs.cancel', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @elseif($run->status === \App\Models\PayrollRun::STATUS_APPROVED)
                        <form method="POST" action="{{ route('school-admin.payroll.runs.pay', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<input name="payment_reference" placeholder="Payment reference" maxlength="120"><button class="operations-row-button" type="submit">Mark paid</button></form>
                    @else
                        <span>{{ ucfirst($run->status) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No payroll runs yet</strong><span>Create the first run using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'deductions')
<section class="module-card operations-list-card" id="payroll-deductions-form">
    <div class="module-card__heading"><div><h2>Deductions</h2><p>Deduction lines recorded on generated payslips.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Period</th><th>Component</th><th>Amount</th><th>Payslip status</th></tr></thead><tbody>
        @php $deductionRows = $payrollPayslips->flatMap(fn ($payslip) => collect($payslip->lines ?? [])->where('type', 'deduction')->map(fn ($line) => ['employee' => $payslip->employee_name, 'period' => $payslip->payrollRun?->period_label, 'name' => $line['name'], 'amount' => $line['amount'], 'status' => $payslip->status])); @endphp
        @forelse($deductionRows as $row)
            <tr><td>{{ $row['employee'] }}</td><td>{{ $row['period'] ?: 'â€”' }}</td><td>{{ $row['name'] }}</td><td>{{ number_format((float) $row['amount'], 2) }}</td><td>{{ ucfirst($row['status']) }}</td></tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No deductions yet</strong><span>Generate a payroll run to see deduction lines.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'approvals')
<section class="module-card operations-list-card" id="payroll-approvals-form">
    <div class="module-card__heading"><div><h2>Awaiting approval</h2><p>Generated runs waiting for approval before payment.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Period</th><th>Employees</th><th>Net total</th><th>Generated</th><th>Actions</th></tr></thead><tbody>
        @forelse($payrollRuns->where('status', \App\Models\PayrollRun::STATUS_GENERATED) as $run)
            <tr>
                <td><strong>{{ $run->period_label }}</strong></td><td>{{ $run->employee_count }}</td><td>{{ number_format((float) $run->net_total, 2) }}</td>
                <td>{{ $run->generated_at?->format('d M Y') ?: 'â€”' }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.payroll.runs.approve', ['run' => $run->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve run</button></form>
                    <a class="operations-row-button" href="{{ route('school-admin.operations.screen', ['module' => 'payroll', 'screen' => 'payroll-run']) }}">Open run</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>Nothing awaiting approval</strong><span>Generated payroll runs will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'payslip')
<section class="module-card operations-form-card" id="payroll-payslip-form">
    <div class="module-card__heading"><div><h2>View payslip</h2><p>Select a payslip to see its itemised lines.</p></div></div>
    <form class="operations-form" method="GET" action="{{ route('school-admin.operations.screen', ['module' => 'payroll', 'screen' => 'payslip']) }}">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Payslip</span><select name="payslip_id" onchange="this.form.submit()"><option value="">Select payslip</option>@foreach($payrollPayslips as $payslip)<option value="{{ $payslip->id }}" @selected($payrollSelectedPayslip && (int) $payrollSelectedPayslip->id === (int) $payslip->id)>{{ $payslip->employee_name }} â€” {{ $payslip->payrollRun?->period_label }} ({{ number_format((float) $payslip->net_salary, 2) }})</option>@endforeach</select></label>
        </div>
    </form>
    @if($payrollSelectedPayslip)
        <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Component</th><th>Type</th><th>Amount</th></tr></thead><tbody>
            @foreach($payrollSelectedPayslip->lines ?? [] as $line)
                <tr><td>{{ $line['name'] }}</td><td>{{ ucfirst($line['type']) }}</td><td>{{ number_format((float) $line['amount'], 2) }}</td></tr>
            @endforeach
            <tr><td><strong>Gross salary</strong></td><td></td><td><strong>{{ number_format((float) $payrollSelectedPayslip->gross_salary, 2) }}</strong></td></tr>
            <tr><td><strong>Net salary</strong></td><td></td><td><strong>{{ number_format((float) $payrollSelectedPayslip->net_salary, 2) }}</strong></td></tr>
        </tbody></table></div>
        <p>Employee: {{ $payrollSelectedPayslip->employee_name }} Â· Period: {{ $payrollSelectedPayslip->payrollRun?->period_label }} Â· Status: {{ ucfirst($payrollSelectedPayslip->status) }}{{ $payrollSelectedPayslip->payment_reference ? ' Â· Ref '.$payrollSelectedPayslip->payment_reference : '' }}</p>
    @else
        <div class="operations-empty"><strong>No payslip selected</strong><span>Choose a payslip above. Generate a payroll run first if none are listed.</span></div>
    @endif
</section>
@endif

@if ($screen === 'payment-history')
<section class="module-card operations-list-card" id="payroll-payment-history-form">
    <div class="module-card__heading"><div><h2>Payment history</h2><p>Paid payslips for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Period</th><th>Payment date</th><th>Reference</th><th>Net paid</th></tr></thead><tbody>
        @forelse($payrollPayslips->where('status', \App\Models\Payslip::STATUS_PAID) as $payslip)
            <tr>
                <td><strong>{{ $payslip->employee_name }}</strong></td><td>{{ $payslip->payrollRun?->period_label ?: 'â€”' }}</td>
                <td>{{ $payslip->payment_date?->format('d M Y') ?: 'â€”' }}</td><td>{{ $payslip->payment_reference ?: 'â€”' }}</td>
                <td>{{ number_format((float) $payslip->net_salary, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No payments yet</strong><span>Mark an approved run as paid to record payment history.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'inventory')
            @php
    $inventoryCategories = $inventoryCategories ?? collect();
    $inventoryWarehouses = $inventoryWarehouses ?? collect();
    $inventorySuppliers = $inventorySuppliers ?? collect();
    $inventoryItems = $inventoryItems ?? collect();
    $inventoryMovements = $inventoryMovements ?? collect();
    $inventoryPurchaseOrders = $inventoryPurchaseOrders ?? collect();
    $inventoryReceipts = $inventoryReceipts ?? collect();
    $inventoryAssets = $inventoryAssets ?? collect();
    $inventoryUsers = $inventoryUsers ?? collect();
@endphp

@if ($screen === 'items')
<section class="module-card operations-form-card" id="inventory-items-form">
    <div class="module-card__heading"><div><h2>Add inventory item</h2><p>SKU must be unique within {{ $school->name }}. Stock on hand is calculated from stock movements.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.items.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>SKU</span><input name="sku" value="{{ old('sku') }}" maxlength="80" required></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Category</span><select name="category_id"><option value="">No category</option>@foreach($inventoryCategories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Warehouse</span><select name="warehouse_id"><option value="">No warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id') === (string) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Preferred supplier</span><select name="supplier_id"><option value="">No supplier</option>@foreach($inventorySuppliers as $supplier)<option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Unit</span><input name="unit" value="{{ old('unit', 'pcs') }}" maxlength="40"></label>
            <label class="operations-field"><span>Unit cost</span><input name="unit_cost" type="number" min="0" step="0.01" value="{{ old('unit_cost') }}"></label>
            <label class="operations-field"><span>Reorder level</span><input name="reorder_level" type="number" min="0" step="1" value="{{ old('reorder_level', 0) }}"></label>
            <label class="operations-field"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Record an opening balance with a stock-in movement below.</span><button class="ui-button ui-button--primary" type="submit">Add item</button></div>
    </form>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Record stock movement</h2><p>Stock out cannot exceed the item's on-hand quantity. Adjustments use a signed quantity.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}" id="inventory-movement-form" data-action-template="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Item</span><select name="item_id" required onchange="this.form.action = this.form.dataset.actionTemplate.replace('__ITEM__', this.value)"><option value="">Select item</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }}) â€” {{ $item->on_hand ?? 0 }} on hand</option>@endforeach</select></label>
            <label class="operations-field"><span>Type</span><select name="type" required><option value="in">Stock in</option><option value="out">Stock out</option><option value="adjustment">Adjustment</option></select></label>
            <label class="operations-field"><span>Quantity</span><input name="quantity" type="number" step="1" required></label>
            <label class="operations-field"><span>Warehouse</span><select name="warehouse_id"><option value="">Item's warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Date</span><input name="moved_at" type="date" value="{{ now()->toDateString() }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Select an item first so the movement is posted against it.</span><button class="ui-button ui-button--primary" type="submit">Record movement</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Items</h2><p>{{ $inventoryItems->count() }} items on record for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Item</th><th>Category / Warehouse</th><th>On hand</th><th>Unit cost</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($inventoryItems as $item)
            <tr>
                <td><strong>{{ $item->name }}</strong><small>{{ $item->sku }}{{ $item->supplier?->name ? ' Â· '.$item->supplier->name : '' }}</small></td>
                <td>{{ $item->category?->name ?: 'â€”' }}<small>{{ $item->warehouse?->name ?: 'No warehouse' }}</small></td>
                <td>{{ $item->on_hand ?? $item->onHand() }} {{ $item->unit }}<small>Reorder at {{ $item->reorder_level }}</small></td>
                <td>{{ number_format((float) $item->unit_cost, 2) }}</td>
                <td>{{ ! $item->is_active ? 'Inactive' : ($item->isLowStock() ? 'Low stock' : 'Active') }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.items.update', ['item' => $item->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $item->name }}" maxlength="180" required></label>
                            <label>Unit<input name="unit" value="{{ $item->unit }}" maxlength="40"></label>
                            <label>Unit cost<input name="unit_cost" type="number" min="0" step="0.01" value="{{ $item->unit_cost }}"></label>
                            <label>Reorder level<input name="reorder_level" type="number" min="0" step="1" value="{{ $item->reorder_level }}"></label>
                            <label>Category<select name="category_id"><option value="">No category</option>@foreach($inventoryCategories as $category)<option value="{{ $category->id }}" @selected((int) $item->category_id === (int) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                            <label>Warehouse<select name="warehouse_id"><option value="">No warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((int) $item->warehouse_id === (int) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
                            <label>Supplier<select name="supplier_id"><option value="">No supplier</option>@foreach($inventorySuppliers as $supplier)<option value="{{ $supplier->id }}" @selected((int) $item->supplier_id === (int) $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
                            <label>Status<select name="is_active"><option value="1" @selected($item->is_active)>Active</option><option value="0" @selected(! $item->is_active)>Inactive</option></select></label>
                            <label>Description<input name="description" value="{{ $item->description }}" maxlength="255"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No inventory items yet</strong><span>Add the first item using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'categories')
<section class="module-card operations-form-card" id="inventory-categories-form">
    <div class="module-card__heading"><div><h2>Add category</h2><p>Categories group items for reporting within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.categories.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Category names must be unique within the school.</span><button class="ui-button ui-button--primary" type="submit">Add category</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Categories</h2><p>{{ $inventoryCategories->count() }} categories on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Description</th><th>Items</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($inventoryCategories as $category)
            <tr>
                <td><strong>{{ $category->name }}</strong></td><td>{{ $category->description ?: 'â€”' }}</td><td>{{ $category->items_count ?? $category->items->count() }}</td>
                <td>{{ $category->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.categories.update', ['category' => $category->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $category->name }}" maxlength="120" required></label>
                            <label>Description<input name="description" value="{{ $category->description }}" maxlength="255"></label>
                            <label>Status<select name="is_active"><option value="1" @selected($category->is_active)>Active</option><option value="0" @selected(! $category->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No categories yet</strong><span>Add the first category using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'warehouses')
<section class="module-card operations-form-card" id="inventory-warehouses-form">
    <div class="module-card__heading"><div><h2>Add warehouse</h2><p>Stock locations within {{ $school->name }}. Movements can be scoped per warehouse.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.warehouses.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Warehouse names must be unique within the school.</span><button class="ui-button ui-button--primary" type="submit">Add warehouse</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Warehouses</h2><p>{{ $inventoryWarehouses->count() }} warehouses on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Location</th><th>Items</th><th>Movements</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($inventoryWarehouses as $warehouse)
            <tr>
                <td><strong>{{ $warehouse->name }}</strong></td><td>{{ $warehouse->location ?: 'â€”' }}</td>
                <td>{{ $warehouse->items_count ?? $warehouse->items->count() }}</td><td>{{ $warehouse->movements_count ?? $warehouse->movements->count() }}</td>
                <td>{{ $warehouse->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.warehouses.update', ['warehouse' => $warehouse->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $warehouse->name }}" maxlength="120" required></label>
                            <label>Location<input name="location" value="{{ $warehouse->location }}" maxlength="255"></label>
                            <label>Status<select name="is_active"><option value="1" @selected($warehouse->is_active)>Active</option><option value="0" @selected(! $warehouse->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No warehouses yet</strong><span>Add the first warehouse using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'stock-movements')
<section class="module-card operations-form-card" id="inventory-stock-movements-form">
    <div class="module-card__heading"><div><h2>Record stock movement</h2><p>Stock out cannot exceed on-hand quantity. Adjustment quantities are signed (negative reduces stock).</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}" id="inventory-movement-form" data-action-template="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Item</span><select name="item_id" required onchange="this.form.action = this.form.dataset.actionTemplate.replace('__ITEM__', this.value)"><option value="">Select item</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }}) â€” {{ $item->on_hand ?? 0 }} on hand</option>@endforeach</select></label>
            <label class="operations-field"><span>Type</span><select name="type" required><option value="in">Stock in</option><option value="out">Stock out</option><option value="adjustment">Adjustment</option></select></label>
            <label class="operations-field"><span>Quantity</span><input name="quantity" type="number" step="1" required></label>
            <label class="operations-field"><span>Warehouse</span><select name="warehouse_id"><option value="">Item's warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Date</span><input name="moved_at" type="date" value="{{ now()->toDateString() }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Select an item first so the movement is posted against it.</span><button class="ui-button ui-button--primary" type="submit">Record movement</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Stock movements</h2><p>Most recent {{ $inventoryMovements->count() }} movements for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Item</th><th>Type</th><th>Quantity</th><th>Warehouse</th><th>Date</th><th>Recorded by</th><th>Notes</th></tr></thead><tbody>
        @forelse($inventoryMovements as $movement)
            <tr>
                <td><strong>{{ $movement->item?->name ?: 'â€”' }}</strong><small>{{ $movement->item?->sku }}</small></td>
                <td>{{ ucfirst($movement->type) }}</td>
                <td>{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }} {{ $movement->item?->unit }}</td>
                <td>{{ $movement->warehouse?->name ?: 'Main stock' }}</td>
                <td>{{ $movement->moved_at?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ $movement->performer?->name ?: 'â€”' }}</td>
                <td>{{ $movement->notes ?: 'â€”' }}</td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No stock movements yet</strong><span>Record a movement using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'purchase-orders')
<section class="module-card operations-form-card" id="inventory-purchase-orders-form">
    <div class="module-card__heading"><div><h2>Create purchase order</h2><p>Draft orders must be approved before goods can be received against them.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.purchase-orders.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Supplier</span><select name="supplier_id" required><option value="">Select supplier</option>@foreach($inventorySuppliers->where('status', 'active') as $supplier)<option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Order date</span><input name="order_date" type="date" value="{{ old('order_date', now()->toDateString()) }}"></label>
            <label class="operations-field"><span>Expected date</span><input name="expected_date" type="date" value="{{ old('expected_date') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
            @for($i = 0; $i < 3; $i++)
                <label class="operations-field"><span>Line {{ $i + 1 }} item</span><select name="line_item_id[]"><option value="">Select item</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }})</option>@endforeach</select></label>
                <label class="operations-field"><span>Line {{ $i + 1 }} quantity</span><input name="line_quantity[]" type="number" min="1" step="1"></label>
                <label class="operations-field"><span>Line {{ $i + 1 }} unit cost</span><input name="line_unit_cost[]" type="number" min="0" step="0.01" placeholder="Item cost"></label>
            @endfor
        </div>
        <div class="operations-form-footer"><span>Add at least one line. Leave unit cost blank to use the item's cost.</span><button class="ui-button ui-button--primary" type="submit">Create purchase order</button></div>
    </form>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Suppliers</h2><p>Active suppliers available for purchase orders.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.suppliers.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Supplier name</span><input name="name" maxlength="180" required></label>
            <label class="operations-field"><span>Contact person</span><input name="contact_person" maxlength="120"></label>
            <label class="operations-field"><span>Email</span><input name="email" type="email" maxlength="180"></label>
            <label class="operations-field"><span>Phone</span><input name="phone" maxlength="60"></label>
            <label class="operations-field"><span>Address</span><input name="address" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Supplier names must be unique within the school.</span><button class="ui-button ui-button--primary" type="submit">Add supplier</button></div>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Supplier</th><th>Contact</th><th>Status</th></tr></thead><tbody>
        @forelse($inventorySuppliers as $supplier)
            <tr><td><strong>{{ $supplier->name }}</strong></td><td>{{ trim(($supplier->contact_person ?: '').($supplier->phone ? ' Â· '.$supplier->phone : '')) ?: 'â€”' }}</td><td>{{ ucfirst($supplier->status) }}</td></tr>
        @empty
            <tr><td colspan="3"><div class="operations-empty"><strong>No suppliers yet</strong><span>Add the first supplier using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Purchase orders</h2><p>{{ $inventoryPurchaseOrders->count() }} orders on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Order</th><th>Supplier</th><th>Lines</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($inventoryPurchaseOrders as $order)
            <tr>
                <td><strong>{{ $order->po_number }}</strong><small>{{ $order->order_date?->format('d M Y') }}</small></td>
                <td>{{ $order->supplier?->name ?: 'â€”' }}</td>
                <td>{{ $order->items->count() }} lines<small>{{ $order->items->map(fn ($line) => ($line->item?->name ?: 'Item').' Ã— '.$line->quantity.' ('.$line->quantity_received.' received)')->implode(', ') }}</small></td>
                <td>{{ number_format((float) $order->total_amount, 2) }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</td>
                <td>
                    @if($order->status === \App\Models\PurchaseOrder::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.approve', ['order' => $order->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve</button></form>
                        <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.cancel', ['order' => $order->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @elseif(in_array($order->status, [\App\Models\PurchaseOrder::STATUS_APPROVED, \App\Models\PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true))
                        <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.cancel', ['order' => $order->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                        <details class="operations-record-menu"><summary class="operations-row-button">Receive goods</summary>
                            <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.receive', ['order' => $order->id]) }}" class="operations-record-edit">@csrf
                                <label>Received date<input name="received_at" type="date" value="{{ now()->toDateString() }}"></label>
                                <label>Invoice reference<input name="invoice_reference" maxlength="120"></label>
                                <label>Invoice amount<input name="invoice_amount" type="number" min="0" step="0.01"></label>
                                @foreach($order->items as $line)
                                    @if($line->pendingQuantity() > 0)
                                        <input type="hidden" name="received_order_item_id[]" value="{{ $line->id }}">
                                        <label>Receive {{ $line->item?->name }} (pending {{ $line->pendingQuantity() }})<input name="received_quantity[]" type="number" min="0" max="{{ $line->pendingQuantity() }}" step="1" value="{{ $line->pendingQuantity() }}"></label>
                                        <label>Warehouse<select name="received_warehouse_id[]"><option value="">Item's warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((int) ($line->item?->warehouse_id) === (int) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
                                    @endif
                                @endforeach
                                <button class="ui-button ui-button--primary" type="submit">Record receipt</button>
                            </form>
                        </details>
                    @else
                        <span>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No purchase orders yet</strong><span>Create the first order using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'goods-receipts')
<section class="module-card operations-list-card" id="inventory-goods-receipts-form">
    <div class="module-card__heading"><div><h2>Goods receipts</h2><p>Receipts post stock-in movements and advance purchase order status.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Receipt</th><th>Purchase order</th><th>Received</th><th>Invoice</th><th>Lines</th><th>Received by</th></tr></thead><tbody>
        @forelse($inventoryReceipts as $receipt)
            <tr>
                <td><strong>#{{ $receipt->id }}</strong></td>
                <td>{{ $receipt->purchaseOrder?->po_number ?: 'â€”' }}<small>{{ ucfirst(str_replace('_', ' ', (string) $receipt->purchaseOrder?->status)) }}</small></td>
                <td>{{ $receipt->received_at?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ $receipt->invoice_reference ?: 'â€”' }}<small>{{ $receipt->invoice_amount !== null ? number_format((float) $receipt->invoice_amount, 2) : '' }}</small></td>
                <td>@foreach($receipt->lines ?? [] as $line)<small>{{ $inventoryItems->firstWhere('id', $line['inventory_item_id'])?->name ?: 'Item #'.$line['inventory_item_id'] }} Ã— {{ $line['quantity'] }}</small>@endforeach</td>
                <td>{{ $receipt->receiver?->name ?: 'â€”' }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No goods receipts yet</strong><span>Receive goods against an approved purchase order to create a receipt.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    <div class="operations-form-footer"><a class="operations-row-button" href="{{ route('school-admin.operations.screen', ['module' => 'inventory', 'screen' => 'purchase-orders']) }}">Open purchase orders</a></div>
</section>
@endif

@if ($screen === 'assets')
<section class="module-card operations-form-card" id="inventory-assets-form">
    <div class="module-card__heading"><div><h2>Add asset</h2><p>Asset tags must be unique within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.assets.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Asset tag</span><input name="asset_tag" value="{{ old('asset_tag') }}" maxlength="80" required></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Linked item</span><select name="inventory_item_id"><option value="">None</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}" @selected((string) old('inventory_item_id') === (string) $item->id)>{{ $item->name }} ({{ $item->sku }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Serial number</span><input name="serial_number" value="{{ old('serial_number') }}" maxlength="120"></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="255"></label>
            <label class="operations-field"><span>Purchase date</span><input name="purchase_date" type="date" value="{{ old('purchase_date') }}"></label>
            <label class="operations-field"><span>Purchase cost</span><input name="purchase_cost" type="number" min="0" step="0.01" value="{{ old('purchase_cost') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>New assets start as available.</span><button class="ui-button ui-button--primary" type="submit">Add asset</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Assets</h2><p>{{ $inventoryAssets->count() }} assets on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Asset</th><th>Tag / Serial</th><th>Status</th><th>Assigned to</th><th>Location</th><th>Actions</th></tr></thead><tbody>
        @forelse($inventoryAssets as $asset)
            <tr>
                <td><strong>{{ $asset->name }}</strong><small>{{ $asset->item?->name }}</small></td>
                <td>{{ $asset->asset_tag }}<small>{{ $asset->serial_number ?: 'â€”' }}</small></td>
                <td>{{ ucfirst($asset->status) }}</td>
                <td>{{ $asset->assignedTo?->name ?: 'â€”' }}<small>{{ $asset->assigned_at?->format('d M Y') }}</small></td>
                <td>{{ $asset->location ?: 'â€”' }}</td>
                <td>
                    @if($asset->status === \App\Models\SchoolAsset::STATUS_AVAILABLE)
                        <form method="POST" action="{{ route('school-admin.inventory.assets.assign', ['asset' => $asset->id]) }}" class="operations-row-actions">@csrf
                            <select name="user_id" required><option value="">Assign toâ€¦</option>@foreach($inventoryUsers as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Assign</button>
                        </form>
                    @elseif($asset->status === \App\Models\SchoolAsset::STATUS_ASSIGNED)
                        <form method="POST" action="{{ route('school-admin.inventory.assets.release', ['asset' => $asset->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Release</button></form>
                    @endif
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.assets.update', ['asset' => $asset->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $asset->name }}" maxlength="180" required></label>
                            <label>Serial number<input name="serial_number" value="{{ $asset->serial_number }}" maxlength="120"></label>
                            <label>Location<input name="location" value="{{ $asset->location }}" maxlength="255"></label>
                            <label>Purchase cost<input name="purchase_cost" type="number" min="0" step="0.01" value="{{ $asset->purchase_cost }}"></label>
                            @if($asset->status !== \App\Models\SchoolAsset::STATUS_ASSIGNED)
                                <label>Status<select name="status">
                                    @foreach([\App\Models\SchoolAsset::STATUS_AVAILABLE, \App\Models\SchoolAsset::STATUS_MAINTENANCE, \App\Models\SchoolAsset::STATUS_RETIRED] as $status)
                                        <option value="{{ $status }}" @selected($asset->status === $status)>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select></label>
                            @endif
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No assets yet</strong><span>Add the first asset using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'hostel')
            @php
    $hostelHostels = $hostelHostels ?? collect();
    $hostelRooms = $hostelRooms ?? collect();
    $hostelAllocations = $hostelAllocations ?? collect();
    $hostelAttendance = $hostelAttendance ?? collect();
    $hostelMessMenus = $hostelMessMenus ?? collect();
    $hostelComplaints = $hostelComplaints ?? collect();
    $hostelLeaveRequests = $hostelLeaveRequests ?? collect();
    $hostelStudents = $hostelStudents ?? collect();
    $hostelUsers = $hostelUsers ?? collect();
    $activeAllocations = $hostelAllocations->where('status', \App\Models\HostelAllocation::STATUS_ACTIVE);
@endphp

@if ($screen === 'hostels')
<section class="module-card operations-form-card" id="hostel-hostels-form">
    <div class="module-card__heading"><div><h2>Add hostel</h2><p>Hostel names must be unique within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.hostels.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Type</span><select name="type"><option value="boys">Boys</option><option value="girls">Girls</option><option value="mixed" selected>Mixed</option></select></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="255"></label>
            <label class="operations-field"><span>Warden</span><select name="warden_user_id"><option value="">No warden</option>@foreach($hostelUsers as $user)<option value="{{ $user->id }}" @selected((string) old('warden_user_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Create rooms for this hostel from the Room layout screen.</span><button class="ui-button ui-button--primary" type="submit">Add hostel</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Hostels</h2><p>{{ $hostelHostels->count() }} hostels on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Hostel</th><th>Warden</th><th>Rooms</th><th>Residents</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hostelHostels as $hostel)
            <tr>
                <td><strong>{{ $hostel->name }}</strong><small>{{ ucfirst($hostel->type) }}{{ $hostel->location ? ' Â· '.$hostel->location : '' }}</small></td>
                <td>{{ $hostel->warden?->name ?: 'â€”' }}</td>
                <td>{{ $hostel->rooms_count ?? $hostel->rooms->count() }}</td>
                <td>{{ $hostel->active_allocations_count ?? $hostel->activeAllocations->count() }}</td>
                <td>{{ ucfirst($hostel->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hostel.hostels.update', ['hostel' => $hostel->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $hostel->name }}" maxlength="120" required></label>
                            <label>Type<select name="type">@foreach(['boys', 'girls', 'mixed'] as $type)<option value="{{ $type }}" @selected($hostel->type === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
                            <label>Location<input name="location" value="{{ $hostel->location }}" maxlength="255"></label>
                            <label>Warden<select name="warden_user_id"><option value="">No warden</option>@foreach($hostelUsers as $user)<option value="{{ $user->id }}" @selected((int) $hostel->warden_user_id === (int) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
                            <label>Status<select name="status"><option value="active" @selected($hostel->status === 'active')>Active</option><option value="inactive" @selected($hostel->status === 'inactive')>Inactive</option></select></label>
                            <label>Description<input name="description" value="{{ $hostel->description }}" maxlength="255"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No hostels yet</strong><span>Add the first hostel using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'room-layout')
<section class="module-card operations-form-card" id="hostel-room-layout-form">
    <div class="module-card__heading"><div><h2>Add room</h2><p>Room capacity defines the beds available for allocation in {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.rooms.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Hostel</span><select name="hostel_id" required><option value="">Select hostel</option>@foreach($hostelHostels as $hostel)<option value="{{ $hostel->id }}" @selected((string) old('hostel_id') === (string) $hostel->id)>{{ $hostel->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Room number</span><input name="room_number" value="{{ old('room_number') }}" maxlength="40" required></label>
            <label class="operations-field"><span>Capacity (beds)</span><input name="capacity" type="number" min="1" step="1" value="{{ old('capacity', 1) }}" required></label>
            <label class="operations-field"><span>Floor</span><input name="floor" value="{{ old('floor') }}" maxlength="40"></label>
            <label class="operations-field"><span>Room type</span><input name="room_type" value="{{ old('room_type') }}" maxlength="40" placeholder="Single, double, dormitoryâ€¦"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Room numbers must be unique within a hostel.</span><button class="ui-button ui-button--primary" type="submit">Add room</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Rooms</h2><p>{{ $hostelRooms->count() }} rooms on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Room</th><th>Capacity</th><th>Occupants</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hostelRooms as $room)
            <tr>
                <td><strong>{{ $room->hostel?->name }} Â· {{ $room->room_number }}</strong><small>{{ trim(($room->floor ? 'Floor '.$room->floor : '').($room->room_type ? ' Â· '.ucfirst($room->room_type) : '')) }}</small></td>
                <td>{{ $room->capacity }} beds<small>{{ $room->active_allocations_count ?? 0 }} occupied Â· {{ max(0, $room->capacity - ($room->active_allocations_count ?? 0)) }} available</small></td>
                <td>{{ $activeAllocations->where('hostel_room_id', $room->id)->map(fn ($a) => trim(($a->student?->full_name ?: 'Student').($a->bed_label ? ' (Bed '.$a->bed_label.')' : '')))->implode(', ') ?: 'â€”' }}</td>
                <td>{{ ucfirst($room->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hostel.rooms.update', ['room' => $room->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <input type="hidden" name="hostel_id" value="{{ $room->hostel_id }}">
                            <label>Room number<input name="room_number" value="{{ $room->room_number }}" maxlength="40" required></label>
                            <label>Capacity<input name="capacity" type="number" min="1" step="1" value="{{ $room->capacity }}" required></label>
                            <label>Floor<input name="floor" value="{{ $room->floor }}" maxlength="40"></label>
                            <label>Room type<input name="room_type" value="{{ $room->room_type }}" maxlength="40"></label>
                            <label>Status<select name="status">@foreach(['active', 'maintenance', 'inactive'] as $status)<option value="{{ $status }}" @selected($room->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                            <label>Notes<input name="notes" value="{{ $room->notes }}" maxlength="255"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No rooms yet</strong><span>Add a room using the form above. Create a hostel first if none are listed.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'bed-availability')
<section class="module-card operations-list-card" id="hostel-bed-availability-form">
    <div class="module-card__heading"><div><h2>Bed availability</h2><p>Live occupancy per room for {{ $school->name }}. Capacity {{ $hostelRooms->sum('capacity') }} beds Â· {{ $activeAllocations->count() }} occupied Â· {{ max(0, $hostelRooms->sum('capacity') - $activeAllocations->count()) }} available.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Room</th><th>Capacity</th><th>Occupied</th><th>Available</th><th>Occupancy</th><th>Status</th></tr></thead><tbody>
        @forelse($hostelRooms as $room)
            @php $occupied = $room->active_allocations_count ?? $activeAllocations->where('hostel_room_id', $room->id)->count(); @endphp
            <tr>
                <td><strong>{{ $room->hostel?->name }} Â· {{ $room->room_number }}</strong></td>
                <td>{{ $room->capacity }}</td><td>{{ $occupied }}</td><td>{{ max(0, $room->capacity - $occupied) }}</td>
                <td>{{ $room->capacity > 0 ? round($occupied / $room->capacity * 100) : 0 }}%</td>
                <td>{{ ucfirst($room->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No rooms yet</strong><span>Set up hostels and rooms to see bed availability.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    <div class="operations-form-footer"><a class="operations-row-button" href="{{ route('school-admin.operations.screen', ['module' => 'hostel', 'screen' => 'allocation']) }}">Allocate a student</a></div>
</section>
@endif

@if ($screen === 'allocation')
<section class="module-card operations-form-card" id="hostel-allocation-form">
    <div class="module-card__heading"><div><h2>Allocate student (check-in)</h2><p>A student can hold one active hostel allocation at a time, subject to room capacity.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.allocations.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($hostelStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->admission_number }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Room</span><select name="hostel_room_id" required><option value="">Select room</option>@foreach($hostelRooms->where('status', 'active') as $room)<option value="{{ $room->id }}" @selected((string) old('hostel_room_id') === (string) $room->id)>{{ $room->hostel?->name }} Â· Room {{ $room->room_number }} ({{ max(0, $room->capacity - ($room->active_allocations_count ?? 0)) }} beds free)</option>@endforeach</select></label>
            <label class="operations-field"><span>Bed label</span><input name="bed_label" value="{{ old('bed_label') }}" maxlength="40" placeholder="e.g. B2"></label>
            <label class="operations-field"><span>Allocated on</span><input name="allocated_on" type="date" value="{{ old('allocated_on', now()->toDateString()) }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Transfer or check out a resident from the table below.</span><button class="ui-button ui-button--primary" type="submit">Allocate student</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Allocations</h2><p>{{ $hostelAllocations->count() }} allocations on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Hostel / Room</th><th>Since</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($hostelAllocations as $allocation)
            <tr>
                <td><strong>{{ $allocation->student?->full_name ?: 'â€”' }}</strong><small>{{ $allocation->student?->admission_number }}</small></td>
                <td>{{ $allocation->hostel?->name }} Â· Room {{ $allocation->room?->room_number }}{{ $allocation->bed_label ? ' Â· Bed '.$allocation->bed_label : '' }}</td>
                <td>{{ $allocation->allocated_on?->format('d M Y') }}{{ $allocation->checked_out_on ? ' â†’ '.$allocation->checked_out_on->format('d M Y') : '' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $allocation->status)) }}</td>
                <td>
                    @if($allocation->status === \App\Models\HostelAllocation::STATUS_ACTIVE)
                        <form method="POST" action="{{ route('school-admin.hostel.allocations.transfer', ['allocation' => $allocation->id]) }}" class="operations-row-actions">@csrf
                            <select name="hostel_room_id" required><option value="">Transfer toâ€¦</option>@foreach($hostelRooms->where('status', 'active') as $room)<option value="{{ $room->id }}">{{ $room->hostel?->name }} Â· Room {{ $room->room_number }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Transfer</button>
                        </form>
                        <form method="POST" action="{{ route('school-admin.hostel.allocations.checkout', ['allocation' => $allocation->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Check out</button></form>
                    @else
                        <span>Checked out</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No allocations yet</strong><span>Allocate the first student using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Leave &amp; visit requests</h2><p>Record a student's leave or visit request, then approve or reject it below.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.leave-requests.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($hostelStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->admission_number }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Type</span><select name="request_type"><option value="leave">Leave</option><option value="visit">Visit</option></select></label>
            <label class="operations-field"><span>Starts on</span><input name="starts_on" type="date" value="{{ now()->toDateString() }}" required></label>
            <label class="operations-field"><span>Ends on</span><input name="ends_on" type="date" value="{{ now()->addDays(2)->toDateString() }}" required></label>
            <label class="operations-field"><span>Reason</span><input name="reason" maxlength="255" required></label>
            <label class="operations-field"><span>Guardian name</span><input name="guardian_name" maxlength="120"></label>
            <label class="operations-field"><span>Guardian contact</span><input name="guardian_contact" maxlength="120"></label>
        </div>
        <div class="operations-form-footer"><span>Requests start as pending.</span><button class="ui-button ui-button--primary" type="submit">Record request</button></div>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Type / Dates</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($hostelLeaveRequests as $leaveRequest)
            <tr>
                <td><strong>{{ $leaveRequest->student?->full_name ?: 'â€”' }}</strong></td>
                <td>{{ ucfirst($leaveRequest->request_type) }}<small>{{ $leaveRequest->starts_on?->format('d M Y') }} â†’ {{ $leaveRequest->ends_on?->format('d M Y') }}</small></td>
                <td>{{ $leaveRequest->reason }}<small>{{ trim(($leaveRequest->guardian_name ?: '').($leaveRequest->guardian_contact ? ' Â· '.$leaveRequest->guardian_contact : '')) }}</small></td>
                <td>{{ ucfirst($leaveRequest->status) }}{{ $leaveRequest->review_notes ? ' Â· '.$leaveRequest->review_notes : '' }}</td>
                <td>
                    @if($leaveRequest->status === \App\Models\HostelLeaveRequest::STATUS_PENDING)
                        <form method="POST" action="{{ route('school-admin.hostel.leave-requests.approve', ['leaveRequest' => $leaveRequest->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve</button></form>
                        <form method="POST" action="{{ route('school-admin.hostel.leave-requests.reject', ['leaveRequest' => $leaveRequest->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Reject</button></form>
                    @else
                        <span>{{ ucfirst($leaveRequest->status) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No leave requests yet</strong><span>Record a request using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'attendance')
<section class="module-card operations-form-card" id="hostel-attendance-form">
    <div class="module-card__heading"><div><h2>Mark attendance</h2><p>Marking the same student twice on one date updates the earlier record.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.attendance.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Resident</span><select name="hostel_allocation_id" required><option value="">Select resident</option>@foreach($activeAllocations as $allocation)<option value="{{ $allocation->id }}">{{ $allocation->student?->full_name }} â€” {{ $allocation->hostel?->name }} Room {{ $allocation->room?->room_number }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Date</span><input name="attendance_date" type="date" value="{{ now()->toDateString() }}" required></label>
            <label class="operations-field"><span>Status</span><select name="status"><option value="present">Present</option><option value="absent">Absent</option><option value="on_leave">On leave</option></select></label>
            <label class="operations-field"><span>In time</span><input name="in_time" type="time"></label>
            <label class="operations-field"><span>Out time</span><input name="out_time" type="time"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Only currently allocated residents can be marked.</span><button class="ui-button ui-button--primary" type="submit">Record attendance</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Attendance records</h2><p>Most recent {{ $hostelAttendance->count() }} records.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Hostel</th><th>Date</th><th>Status</th><th>In / Out</th><th>Marked by</th></tr></thead><tbody>
        @forelse($hostelAttendance as $record)
            <tr>
                <td><strong>{{ $record->student?->full_name ?: 'â€”' }}</strong></td>
                <td>{{ $record->hostel?->name ?: 'â€”' }}</td>
                <td>{{ $record->attendance_date?->format('d M Y') }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $record->status)) }}</td>
                <td>{{ trim(($record->in_time ?: 'â€”').' / '.($record->out_time ?: 'â€”')) }}</td>
                <td>{{ $record->marker?->name ?: 'â€”' }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No attendance yet</strong><span>Mark attendance using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'mess')
<section class="module-card operations-form-card" id="hostel-mess-form">
    <div class="module-card__heading"><div><h2>Publish mess menu</h2><p>Menus apply to one hostel, or to all hostels when none is selected.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.mess-menus.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Hostel</span><select name="hostel_id"><option value="">All hostels</option>@foreach($hostelHostels as $hostel)<option value="{{ $hostel->id }}">{{ $hostel->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Date</span><input name="menu_date" type="date" value="{{ now()->toDateString() }}" required></label>
            <label class="operations-field"><span>Meal</span><select name="meal_type"><option value="breakfast">Breakfast</option><option value="lunch">Lunch</option><option value="snacks">Snacks</option><option value="dinner">Dinner</option></select></label>
            <label class="operations-field"><span>Title</span><input name="title" maxlength="120" placeholder="e.g. South Indian"></label>
            <label class="operations-field"><span>Menu items</span><textarea name="items" rows="2" maxlength="5000" required></textarea></label>
            <label class="operations-field"><span>Notes</span><input name="notes" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>List dishes per item or line.</span><button class="ui-button ui-button--primary" type="submit">Publish menu</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Mess menus</h2><p>{{ $hostelMessMenus->count() }} menus on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Date / Meal</th><th>Hostel</th><th>Menu</th><th>Manage</th></tr></thead><tbody>
        @forelse($hostelMessMenus as $menu)
            <tr>
                <td><strong>{{ $menu->menu_date?->format('d M Y') }}</strong><small>{{ ucfirst($menu->meal_type) }}{{ $menu->title ? ' Â· '.$menu->title : '' }}</small></td>
                <td>{{ $menu->hostel?->name ?: 'All hostels' }}</td>
                <td>{{ \Illuminate\Support\Str::limit($menu->items, 120) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hostel.mess-menus.update', ['menu' => $menu->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Hostel<select name="hostel_id"><option value="">All hostels</option>@foreach($hostelHostels as $hostel)<option value="{{ $hostel->id }}" @selected((int) $menu->hostel_id === (int) $hostel->id)>{{ $hostel->name }}</option>@endforeach</select></label>
                            <label>Title<input name="title" value="{{ $menu->title }}" maxlength="120"></label>
                            <label>Menu items<textarea name="items" rows="2" maxlength="5000" required>{{ $menu->items }}</textarea></label>
                            <label>Notes<input name="notes" value="{{ $menu->notes }}" maxlength="255"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No menus yet</strong><span>Publish the first menu using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'complaints')
<section class="module-card operations-form-card" id="hostel-complaints-form">
    <div class="module-card__heading"><div><h2>Record complaint</h2><p>Complaints start as open and can be resolved from the table below.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hostel.complaints.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Hostel</span><select name="hostel_id"><option value="">Any hostel</option>@foreach($hostelHostels as $hostel)<option value="{{ $hostel->id }}">{{ $hostel->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">Not student-specific</option>@foreach($hostelStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->admission_number }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Category</span><input name="category" value="general" maxlength="60"></label>
            <label class="operations-field"><span>Title</span><input name="title" maxlength="180" required></label>
            <label class="operations-field"><span>Description</span><textarea name="description" rows="2" maxlength="5000" required></textarea></label>
        </div>
        <div class="operations-form-footer"><span>Recorded by the signed-in user.</span><button class="ui-button ui-button--primary" type="submit">Record complaint</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Complaints</h2><p>{{ $hostelComplaints->count() }} complaints on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Complaint</th><th>Status</th><th>Resolution</th><th>Actions</th></tr></thead><tbody>
        @forelse($hostelComplaints as $complaint)
            <tr>
                <td><strong>{{ $complaint->title }}</strong><small>{{ ucfirst($complaint->category) }} Â· {{ $complaint->hostel?->name ?: 'Hostel' }}{{ $complaint->student?->full_name ? ' Â· '.$complaint->student->full_name : '' }} Â· {{ \Illuminate\Support\Str::limit($complaint->description, 80) }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $complaint->status)) }}</td>
                <td>{{ $complaint->resolution ?: 'â€”' }}<small>{{ $complaint->resolved_at?->format('d M Y') }} {{ $complaint->resolver?->name }}</small></td>
                <td>
                    @if(in_array($complaint->status, ['open', 'in_progress'], true))
                        <form method="POST" action="{{ route('school-admin.hostel.complaints.resolve', ['complaint' => $complaint->id]) }}" class="operations-row-actions">@csrf<textarea name="resolution" rows="1" maxlength="5000" placeholder="Resolutionâ€¦" required></textarea><button class="operations-row-button" type="submit">Resolve</button></form>
                        <form method="POST" action="{{ route('school-admin.hostel.complaints.update', ['complaint' => $complaint->id]) }}" class="operations-row-actions">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $complaint->status === 'open' ? 'in_progress' : 'closed' }}"><button class="operations-row-button" type="submit">{{ $complaint->status === 'open' ? 'Start work' : 'Close' }}</button></form>
                    @else
                        <span>{{ ucfirst($complaint->status) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No complaints yet</strong><span>Record a complaint using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'hr')
            @php
    $hrEmployees = $hrEmployees ?? collect();
    $hrDesignations = $hrDesignations ?? collect();
    $hrOnboardings = $hrOnboardings ?? collect();
    $hrOffboardings = $hrOffboardings ?? collect();
    $hrCertifications = $hrCertifications ?? collect();
    $hrLeaves = $hrLeaves ?? collect();
    $hrJobOpenings = $hrJobOpenings ?? collect();
    $hrJobApplications = $hrJobApplications ?? collect();
    $hrSelectedEmployee = $hrSelectedEmployee ?? null;
    $hrDepartments = $departments ?? collect();
@endphp

@if ($screen === 'employee-profile')
<section class="module-card operations-form-card" id="hr-employee-profile-form">
    <div class="module-card__heading"><div><h2>Employee profile</h2><p>Select an employee to view department, designation, certifications and HR cases.</p></div></div>
    <form class="operations-form" method="GET" action="{{ route('school-admin.operations.screen', ['module' => 'hr', 'screen' => 'employee-profile']) }}">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="employee_id">@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected($hrSelectedEmployee && (int) $hrSelectedEmployee->id === (int) $employee->id)>{{ $employee->name }} ({{ ucfirst(str_replace('_', ' ', $employee->role)) }})</option>@endforeach</select></label>
        </div>
        <div class="operations-form-footer"><span>Profiles are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">View profile</button></div>
    </form>
</section>

@if ($hrSelectedEmployee)
<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>{{ $hrSelectedEmployee->name }}</h2><p>{{ $hrSelectedEmployee->email }}</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Role</th><th>Department</th><th>Designation</th><th>Status</th><th>Certifications</th><th>Leave requests</th></tr></thead><tbody>
        <tr><td>{{ ucfirst(str_replace('_', ' ', $hrSelectedEmployee->role)) }}</td><td>{{ $hrSelectedEmployee->department?->name ?: 'â€”' }}</td><td>{{ $hrSelectedEmployee->designation?->name ?: $hrSelectedEmployee->teacherProfile?->designation ?: 'â€”' }}</td><td>{{ $hrSelectedEmployee->is_active ? 'Active' : 'Disabled' }}</td><td>{{ $hrSelectedEmployee->certifications->count() }}</td><td>{{ $hrSelectedEmployee->leaveApplications->count() }}</td></tr>
    </tbody></table></div>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Update employee</h2><p>Assignment changes sync the teacher designation where a teacher profile exists.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.employees.update', ['user' => $hrSelectedEmployee->id]) }}">
        @csrf @method('PATCH')
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name', $hrSelectedEmployee->name) }}" maxlength="255" required></label>
            <label class="operations-field"><span>Email</span><input type="email" name="email" value="{{ old('email', $hrSelectedEmployee->email) }}" maxlength="255" required></label>
            <label class="operations-field"><span>Department</span><select name="department_id"><option value="">No department</option>@foreach($hrDepartments as $department)<option value="{{ $department->id }}" @selected((int) old('department_id', $hrSelectedEmployee->department_id) === (int) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Designation</span><select name="designation_id"><option value="">No designation</option>@foreach($hrDesignations as $designation)<option value="{{ $designation->id }}" @selected((int) old('designation_id', $hrSelectedEmployee->designation_id) === (int) $designation->id)>{{ $designation->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Account</span><select name="is_active"><option value="1" @selected($hrSelectedEmployee->is_active)>Active</option><option value="0" @selected(! $hrSelectedEmployee->is_active)>Disabled</option></select></label>
        </div>
        <div class="operations-form-footer"><span>Disabling blocks login without deleting records.</span><button class="ui-button ui-button--primary" type="submit">Save employee</button></div>
    </form>
</section>

<section class="module-card operations-form-card" id="hr-certifications-form">
    <div class="module-card__heading"><div><h2>Add certification</h2><p>Record professional certifications held by {{ $hrSelectedEmployee->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.certifications.store') }}">
        @csrf
        <input type="hidden" name="user_id" value="{{ $hrSelectedEmployee->id }}">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Issuer</span><input name="issuer" value="{{ old('issuer') }}" maxlength="180"></label>
            <label class="operations-field"><span>Issued on</span><input type="date" name="issued_on" value="{{ old('issued_on') }}"></label>
            <label class="operations-field"><span>Expires on</span><input type="date" name="expires_on" value="{{ old('expires_on') }}"></label>
            <label class="operations-field"><span>Credential ID</span><input name="credential_id" value="{{ old('credential_id') }}" maxlength="120"></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Expiry cannot precede the issue date.</span><button class="ui-button ui-button--primary" type="submit">Add certification</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Certifications</h2><p>{{ $hrCertifications->where('user_id', $hrSelectedEmployee->id)->count() }} certifications on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Title</th><th>Issuer</th><th>Issued</th><th>Expires</th><th>Credential</th><th>Manage</th></tr></thead><tbody>
        @forelse($hrSelectedEmployee->certifications as $certification)
            <tr>
                <td><strong>{{ $certification->title }}</strong><small>{{ $certification->isExpired() ? 'Expired' : 'Current' }}</small></td>
                <td>{{ $certification->issuer ?: 'â€”' }}</td>
                <td>{{ $certification->issued_on?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ $certification->expires_on?->format('d M Y') ?: 'No expiry' }}</td>
                <td>{{ $certification->credential_id ?: 'â€”' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hr.certifications.update', ['certification' => $certification->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Title<input name="title" value="{{ $certification->title }}" maxlength="180" required></label>
                            <label>Issuer<input name="issuer" value="{{ $certification->issuer }}" maxlength="180"></label>
                            <label>Issued on<input type="date" name="issued_on" value="{{ $certification->issued_on?->format('Y-m-d') }}"></label>
                            <label>Expires on<input type="date" name="expires_on" value="{{ $certification->expires_on?->format('Y-m-d') }}"></label>
                            <label>Credential ID<input name="credential_id" value="{{ $certification->credential_id }}" maxlength="120"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No certifications yet</strong><span>Add the first certification using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@else
<section class="module-card operations-list-card"><div class="operations-empty"><strong>No employees yet</strong><span>Create an employee to populate HR profiles.</span></div></section>
@endif
@endif

@if ($screen === 'designations')
<section class="module-card operations-form-card" id="hr-designations-form">
    <div class="module-card__heading"><div><h2>Add designation</h2><p>Designation names must be unique within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.designations.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="40"></label>
            <label class="operations-field"><span>Department</span><select name="department_id"><option value="">School-wide</option>@foreach($hrDepartments as $department)<option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Assign designations to employees from the row actions below.</span><button class="ui-button ui-button--primary" type="submit">Add designation</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Designations</h2><p>{{ $hrDesignations->count() }} designations on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Designation</th><th>Department</th><th>Employees</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hrDesignations as $designation)
            <tr>
                <td><strong>{{ $designation->name }}</strong><small>{{ $designation->code ?: $designation->description ?: 'No code recorded' }}</small></td>
                <td>{{ $designation->department?->name ?: 'School-wide' }}</td>
                <td>{{ $designation->users_count }}</td>
                <td>{{ $designation->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hr.designations.update', ['designation' => $designation->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $designation->name }}" maxlength="120" required></label>
                            <label>Code<input name="code" value="{{ $designation->code }}" maxlength="40"></label>
                            <label>Department<select name="department_id"><option value="">School-wide</option>@foreach($hrDepartments as $department)<option value="{{ $department->id }}" @selected((int) $designation->department_id === (int) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
                            <label>Active<select name="is_active"><option value="1" @selected($designation->is_active)>Active</option><option value="0" @selected(! $designation->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <details class="operations-record-menu"><summary class="operations-row-button">Assign</summary>
                        <form method="POST" action="{{ route('school-admin.hr.designations.assign', ['designation' => $designation->id]) }}" class="operations-record-edit">@csrf
                            <label>Employee<select name="user_id" required>@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected((int) $designation->users->first()?->id === (int) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
                            <button class="ui-button ui-button--primary" type="submit">Assign designation</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No designations yet</strong><span>Add the first designation using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'onboarding')
<section class="module-card operations-form-card" id="hr-onboarding-form">
    <div class="module-card__heading"><div><h2>Start onboarding</h2><p>Each employee can have one open onboarding case at a time.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.onboardings.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="user_id" required><option value="">Select employee</option>@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('user_id') === (string) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Mentor</span><select name="mentor_user_id"><option value="">No mentor</option>@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('mentor_user_id') === (string) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Job application</span><select name="job_application_id"><option value="">None</option>@foreach($hrJobApplications as $application)<option value="{{ $application->id }}" @selected((string) old('job_application_id') === (string) $application->id)>{{ $application->candidate_name }} â€” {{ $application->jobOpening?->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Start date</span><input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}"></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Completing every required task closes the case automatically.</span><button class="ui-button ui-button--primary" type="submit">Start onboarding</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Onboarding cases</h2><p>{{ $hrOnboardings->count() }} cases on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Mentor</th><th>Progress</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hrOnboardings as $onboarding)
            <tr>
                <td><strong>{{ $onboarding->user?->name ?: 'Employee' }}</strong><small>Starts {{ $onboarding->start_date?->format('d M Y') ?: 'â€”' }}</small></td>
                <td>{{ $onboarding->mentor?->name ?: 'â€”' }}</td>
                <td>{{ $onboarding->completedRequiredTasks() }}/{{ $onboarding->requiredTasksTotal() }} required done Â· {{ $onboarding->tasks->count() }} tasks</td>
                <td>{{ ucfirst(str_replace('_', ' ', $onboarding->status)) }}</td>
                <td>
                    @foreach($onboarding->tasks as $task)
                        <span>{{ $task->title }} ({{ ucfirst($task->status) }})</span>
                        @if ($task->status === \App\Models\OnboardingTask::STATUS_PENDING)
                            <form method="POST" action="{{ route('school-admin.hr.onboarding-tasks.complete', ['task' => $task->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Complete</button></form>
                        @endif
                    @endforeach
                    <details class="operations-record-menu"><summary class="operations-row-button">Add task</summary>
                        <form method="POST" action="{{ route('school-admin.hr.onboardings.tasks.store', ['onboarding' => $onboarding->id]) }}" class="operations-record-edit">@csrf
                            <label>Title<input name="title" maxlength="180" required></label>
                            <label>Category<input name="category" maxlength="60"></label>
                            <label>Required<select name="is_required"><option value="1">Required</option><option value="0">Optional</option></select></label>
                            <label>Due date<input type="date" name="due_date"></label>
                            <button class="ui-button ui-button--primary" type="submit">Add task</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No onboarding cases yet</strong><span>Start the first case using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'recruitment')
<section class="module-card operations-form-card" id="hr-recruitment-form">
    <div class="module-card__heading"><div><h2>Create job opening</h2><p>Open vacancies accept applications until their deadline.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.job-openings.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Department</span><select name="department_id"><option value="">School-wide</option>@foreach($hrDepartments as $department)<option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>{{ $department->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Employment type</span><select name="employment_type">@foreach(\App\Models\JobOpening::EMPLOYMENT_TYPES as $type)<option value="{{ $type }}" @selected(old('employment_type', 'full_time') === $type)>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Status</span><select name="status">@foreach(\App\Models\JobOpening::STATUSES as $status)<option value="{{ $status }}" @selected(old('status', 'draft') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Application deadline</span><input type="date" name="application_deadline" value="{{ old('application_deadline') }}"></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3" maxlength="5000">{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Applications can only be recorded against open vacancies.</span><button class="ui-button ui-button--primary" type="submit">Create opening</button></div>
    </form>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Record application</h2><p>Capture a candidate application against an open vacancy.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.job-applications.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Vacancy</span><select name="job_opening_id" required><option value="">Select vacancy</option>@foreach($hrJobOpenings as $opening)<option value="{{ $opening->id }}" @selected((string) old('job_opening_id') === (string) $opening->id)>{{ $opening->title }} ({{ ucfirst($opening->status) }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Candidate name</span><input name="candidate_name" value="{{ old('candidate_name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" maxlength="180"></label>
            <label class="operations-field"><span>Phone</span><input name="phone" value="{{ old('phone') }}" maxlength="60"></label>
            <label class="operations-field"><span>Applied on</span><input type="date" name="applied_at" value="{{ old('applied_at', now()->toDateString()) }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Applications move forward through screening, interview, offer and hire.</span><button class="ui-button ui-button--primary" type="submit">Record application</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Vacancies &amp; applications</h2><p>{{ $hrJobApplications->count() }} applications on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Vacancy</th><th>Applications</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hrJobOpenings as $opening)
            <tr>
                <td><strong>{{ $opening->title }}</strong><small>{{ ucfirst(str_replace('_', ' ', $opening->employment_type)) }}{{ $opening->department ? ' Â· '.$opening->department->name : '' }}</small></td>
                <td>{{ $opening->applications_count }}</td>
                <td>{{ ucfirst($opening->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.hr.job-openings.update', ['opening' => $opening->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Title<input name="title" value="{{ $opening->title }}" maxlength="180" required></label>
                            <label>Status<select name="status">@foreach(\App\Models\JobOpening::STATUSES as $status)<option value="{{ $status }}" @selected($opening->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                            <label>Deadline<input type="date" name="application_deadline" value="{{ $opening->application_deadline?->format('Y-m-d') }}"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No vacancies yet</strong><span>Create the first opening using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Candidate</th><th>Vacancy</th><th>Status</th><th>Advance</th></tr></thead><tbody>
        @forelse($hrJobApplications as $application)
            <tr>
                <td><strong>{{ $application->candidate_name }}</strong><small>{{ $application->email ?: $application->phone ?: 'No contact' }}</small></td>
                <td>{{ $application->jobOpening?->title ?: 'â€”' }}</td>
                <td>{{ ucfirst($application->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.hr.job-applications.advance', ['application' => $application->id]) }}" class="operations-inline-form">@csrf
                        <select name="status" aria-label="New status">@foreach(\App\Models\JobApplication::STATUSES as $status)<option value="{{ $status }}" @selected($application->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Move</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No applications yet</strong><span>Record the first application using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'leave')
<section class="module-card operations-form-card" id="hr-leave-form">
    <div class="module-card__heading"><div><h2>Record leave request</h2><p>Leave requests start as pending and await HR review.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.leaves.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="employee_id" required><option value="">Select employee</option>@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('employee_id') === (string) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Leave type</span><input name="leave_type" value="{{ old('leave_type') }}" maxlength="50" required></label>
            <label class="operations-field"><span>Starts on</span><input type="date" name="starts_on" value="{{ old('starts_on') }}" required></label>
            <label class="operations-field"><span>Ends on</span><input type="date" name="ends_on" value="{{ old('ends_on') }}" required></label>
            <label class="operations-field operations-field--wide"><span>Reason</span><textarea name="reason" rows="3" maxlength="2000" required>{{ old('reason') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Review decisions are recorded against each request below.</span><button class="ui-button ui-button--primary" type="submit">Record leave</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Leave requests</h2><p>{{ $hrLeaves->count() }} requests on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Type</th><th>Period</th><th>Status</th><th>Review</th></tr></thead><tbody>
        @forelse($hrLeaves as $leave)
            <tr>
                <td><strong>{{ $leave->employee?->name ?: 'Employee' }}</strong><small>{{ $leave->employee?->department?->name ?: 'â€”' }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $leave->leave_type)) }}<small>{{ $leave->reason }}</small></td>
                <td>{{ $leave->starts_on?->format('d M Y') }} â€“ {{ $leave->ends_on?->format('d M Y') }}</td>
                <td>{{ ucfirst($leave->status) }}</td>
                <td>
                    @if ($leave->status === 'pending')
                        <form method="POST" action="{{ route('school-admin.hr.leaves.review', ['leave' => $leave->id]) }}" class="operations-inline-form">@csrf
                            <input name="review_note" maxlength="2000" placeholder="Review note" aria-label="Review note">
                            <button class="operations-row-button" type="submit" name="decision" value="approved">Approve</button>
                            <button class="operations-row-button" type="submit" name="decision" value="rejected">Reject</button>
                        </form>
                    @else
                        <span>{{ $leave->review_note ?: 'Reviewed' }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No leave requests yet</strong><span>Record the first request using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'offboarding')
<section class="module-card operations-form-card" id="hr-offboarding-form">
    <div class="module-card__heading"><div><h2>Initiate offboarding</h2><p>Completing an approved case disables the employee login.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.hr.offboardings.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Employee</span><select name="user_id" required><option value="">Select employee</option>@foreach($hrEmployees as $employee)<option value="{{ $employee->id }}" @selected((string) old('user_id') === (string) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Reason</span><input name="reason" value="{{ old('reason') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Last working day</span><input type="date" name="last_working_day" value="{{ old('last_working_day') }}" required></label>
            <label class="operations-field operations-field--wide"><span>Exit interview notes</span><textarea name="exit_interview_notes" rows="2" maxlength="5000">{{ old('exit_interview_notes') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Handover notes</span><textarea name="handover_notes" rows="2" maxlength="5000">{{ old('handover_notes') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Clearance notes</span><textarea name="clearance_notes" rows="2" maxlength="5000">{{ old('clearance_notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Only one open case per employee.</span><button class="ui-button ui-button--primary" type="submit">Initiate offboarding</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Offboarding cases</h2><p>{{ $hrOffboardings->count() }} cases on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Employee</th><th>Reason</th><th>Last day</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hrOffboardings as $offboarding)
            <tr>
                <td><strong>{{ $offboarding->user?->name ?: 'Employee' }}</strong><small>{{ $offboarding->user?->email ?: '' }}</small></td>
                <td>{{ $offboarding->reason }}</td>
                <td>{{ $offboarding->last_working_day?->format('d M Y') }}</td>
                <td>{{ ucfirst($offboarding->status) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Notes</summary>
                        <form method="POST" action="{{ route('school-admin.hr.offboardings.update', ['offboarding' => $offboarding->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Exit interview<textarea name="exit_interview_notes" rows="2" maxlength="5000">{{ $offboarding->exit_interview_notes }}</textarea></label>
                            <label>Handover<textarea name="handover_notes" rows="2" maxlength="5000">{{ $offboarding->handover_notes }}</textarea></label>
                            <label>Clearance<textarea name="clearance_notes" rows="2" maxlength="5000">{{ $offboarding->clearance_notes }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save notes</button>
                        </form>
                    </details>
                    @if ($offboarding->status === \App\Models\EmployeeOffboarding::STATUS_PENDING)
                        <form method="POST" action="{{ route('school-admin.hr.offboardings.approve', ['offboarding' => $offboarding->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Approve</button></form>
                    @endif
                    @if ($offboarding->status === \App\Models\EmployeeOffboarding::STATUS_APPROVED)
                        <form method="POST" action="{{ route('school-admin.hr.offboardings.complete', ['offboarding' => $offboarding->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Complete</button></form>
                    @endif
                    @if (in_array($offboarding->status, \App\Models\EmployeeOffboarding::OPEN_STATUSES, true))
                        <form method="POST" action="{{ route('school-admin.hr.offboardings.cancel', ['offboarding' => $offboarding->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No offboarding cases yet</strong><span>Initiate the first case using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'front-office')
            @php
    $foEnquiries = $foEnquiries ?? collect();
    $foVisitorPasses = $foVisitorPasses ?? collect();
    $foAppointments = $foAppointments ?? collect();
    $foComplaints = $foComplaints ?? collect();
    $foCorrespondence = $foCorrespondence ?? collect();
    $foPickupRequests = $foPickupRequests ?? collect();
    $foStudents = $foStudents ?? collect();
    $foUsers = $foUsers ?? collect();
    $foBranches = $school->branches ?? collect();
@endphp

@if ($screen === 'enquiries')
<section class="module-card operations-form-card" id="front-office-enquiries-form">
    <div class="module-card__heading"><div><h2>Record enquiry</h2><p>New enquiries start in the New status for follow-up.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.enquiries.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student / child name</span><input name="name" value="{{ old('name') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Guardian name</span><input name="guardian_name" value="{{ old('guardian_name') }}" maxlength="255"></label>
            <label class="operations-field"><span>Contact</span><input name="contact" value="{{ old('contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Class sought</span><input name="class_name" value="{{ old('class_name') }}" maxlength="50"></label>
            <label class="operations-field"><span>Source</span><input name="source" value="{{ old('source') }}" maxlength="50"></label>
            <label class="operations-field"><span>Branch</span><select name="branch_id"><option value="">No branch</option>@foreach($foBranches as $branch)<option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Follow up at</span><input type="datetime-local" name="follow_up_at" value="{{ old('follow_up_at') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="5000"></label>
        </div>
        <div class="operations-form-footer"><span>Move enquiries through contacted, visited, applied and converted.</span><button class="ui-button ui-button--primary" type="submit">Record enquiry</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Admission enquiries</h2><p>{{ $foEnquiries->count() }} enquiries on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Enquiry</th><th>Guardian</th><th>Class</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foEnquiries as $enquiry)
            <tr>
                <td><strong>{{ $enquiry->name }}</strong><small>{{ $enquiry->contact ?: 'No contact recorded' }}</small></td>
                <td>{{ $enquiry->guardian_name ?: 'â€”' }}</td>
                <td>{{ $enquiry->class_name ?: 'â€”' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $enquiry->status)) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.front-office.enquiries.update', ['enquiry' => $enquiry->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $enquiry->name }}" maxlength="255" required></label>
                            <label>Guardian<input name="guardian_name" value="{{ $enquiry->guardian_name }}" maxlength="255"></label>
                            <label>Contact<input name="contact" value="{{ $enquiry->contact }}" maxlength="80"></label>
                            <label>Class<input name="class_name" value="{{ $enquiry->class_name }}" maxlength="50"></label>
                            <label>Follow up<input type="datetime-local" name="follow_up_at" value="{{ $enquiry->follow_up_at?->format('Y-m-d\TH:i') }}"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.front-office.enquiries.status', ['enquiry' => $enquiry->id]) }}" class="operations-inline-form">@csrf
                        <select name="status" aria-label="New status">@foreach(\App\Models\AdmissionEnquiry::STATUSES as $status)<option value="{{ $status }}" @selected($enquiry->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Move</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No enquiries yet</strong><span>Record the first enquiry using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'visitors')
<section class="module-card operations-form-card" id="front-office-visitors-form">
    <div class="module-card__heading"><div><h2>Issue visitor pass</h2><p>Pass numbers are generated automatically when left blank.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.visitor-passes.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Visitor name</span><input name="visitor_name" value="{{ old('visitor_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Contact</span><input name="contact" value="{{ old('contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Purpose</span><input name="purpose" value="{{ old('purpose') }}" maxlength="255"></label>
            <label class="operations-field"><span>Host</span><select name="host_user_id"><option value="">No host</option>@foreach($foUsers as $user)<option value="{{ $user->id }}" @selected((string) old('host_user_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">No student</option>@foreach($foStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Expected at</span><input type="datetime-local" name="expected_at" value="{{ old('expected_at') }}"></label>
            <label class="operations-field"><span>Pass number</span><input name="pass_number" value="{{ old('pass_number') }}" maxlength="40"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Check visitors in at the gate and out on departure.</span><button class="ui-button ui-button--primary" type="submit">Issue pass</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Visitor passes</h2><p>{{ $foVisitorPasses->count() }} passes on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Visitor</th><th>Host / student</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foVisitorPasses as $pass)
            <tr>
                <td><strong>{{ $pass->visitor_name }}</strong><small>{{ $pass->pass_number }}{{ $pass->purpose ? ' Â· '.$pass->purpose : '' }}</small></td>
                <td>{{ $pass->host?->name ?: ($pass->student?->full_name ?? 'â€”') }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $pass->status)) }}</td>
                <td>
                    @if ($pass->status === \App\Models\VisitorPass::STATUS_EXPECTED)
                        <form method="POST" action="{{ route('school-admin.front-office.visitor-passes.check-in', ['pass' => $pass->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Check in</button></form>
                        <form method="POST" action="{{ route('school-admin.front-office.visitor-passes.cancel', ['pass' => $pass->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                    @endif
                    @if ($pass->status === \App\Models\VisitorPass::STATUS_CHECKED_IN)
                        <form method="POST" action="{{ route('school-admin.front-office.visitor-passes.check-out', ['pass' => $pass->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Check out</button></form>
                    @endif
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.front-office.visitor-passes.update', ['pass' => $pass->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Visitor<input name="visitor_name" value="{{ $pass->visitor_name }}" maxlength="120" required></label>
                            <label>Purpose<input name="purpose" value="{{ $pass->purpose }}" maxlength="255"></label>
                            <label>Contact<input name="contact" value="{{ $pass->contact }}" maxlength="80"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No visitor passes yet</strong><span>Issue the first pass using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'appointments')
<section class="module-card operations-form-card" id="front-office-appointments-form">
    <div class="module-card__heading"><div><h2>Request appointment</h2><p>Appointments start as requested and can be confirmed by staff.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.appointments.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Requester name</span><input name="requester_name" value="{{ old('requester_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Requester contact</span><input name="requester_contact" value="{{ old('requester_contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Requester type</span><select name="requester_type">@foreach(\App\Models\FrontOfficeAppointment::REQUESTER_TYPES as $type)<option value="{{ $type }}" @selected(old('requester_type', 'parent') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">No student</option>@foreach($foStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Host</span><select name="host_user_id"><option value="">No host</option>@foreach($foUsers as $user)<option value="{{ $user->id }}" @selected((string) old('host_user_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Scheduled at</span><input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" required></label>
            <label class="operations-field"><span>Ends at</span><input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}"></label>
            <label class="operations-field operations-field--wide"><span>Purpose</span><input name="purpose" value="{{ old('purpose') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>End time cannot precede the start time.</span><button class="ui-button ui-button--primary" type="submit">Request appointment</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Appointments</h2><p>{{ $foAppointments->count() }} appointments on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Appointment</th><th>Host</th><th>Scheduled</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foAppointments as $appointment)
            <tr>
                <td><strong>{{ $appointment->title }}</strong><small>{{ $appointment->requester_name }}{{ $appointment->student ? ' Â· '.$appointment->student->full_name : '' }}</small></td>
                <td>{{ $appointment->host?->name ?: 'â€”' }}</td>
                <td>{{ $appointment->scheduled_at?->format('d M Y H:i') }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $appointment->status)) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.front-office.appointments.status', ['appointment' => $appointment->id]) }}" class="operations-inline-form">@csrf
                        <select name="status" aria-label="New status">@foreach(\App\Models\FrontOfficeAppointment::STATUSES as $status)<option value="{{ $status }}" @selected($appointment->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Move</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No appointments yet</strong><span>Request the first appointment using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'complaints')
<section class="module-card operations-form-card" id="front-office-complaints-form">
    <div class="module-card__heading"><div><h2>Record complaint</h2><p>Complaint numbers are generated automatically when left blank.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.complaints.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Complainant name</span><input name="complainant_name" value="{{ old('complainant_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Contact</span><input name="contact" value="{{ old('contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Category</span><input name="category" value="{{ old('category', 'general') }}" maxlength="60"></label>
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">No student</option>@foreach($foStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Assign to</span><select name="assigned_to"><option value="">Unassigned</option>@foreach($foUsers as $user)<option value="{{ $user->id }}" @selected((string) old('assigned_to') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3" maxlength="5000" required>{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Assigning a complaint moves it to In progress.</span><button class="ui-button ui-button--primary" type="submit">Record complaint</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Complaints</h2><p>{{ $foComplaints->count() }} complaints on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Complaint</th><th>Assignee</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foComplaints as $complaint)
            <tr>
                <td><strong>{{ $complaint->subject }}</strong><small>{{ $complaint->complaint_number }} Â· {{ $complaint->complainant_name }}</small></td>
                <td>{{ $complaint->assignee?->name ?: 'Unassigned' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $complaint->status)) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.front-office.complaints.assign', ['complaint' => $complaint->id]) }}" class="operations-inline-form">@csrf
                        <select name="assigned_to" aria-label="Assign to">@foreach($foUsers as $user)<option value="{{ $user->id }}" @selected((int) $complaint->assigned_to === (int) $user->id)>{{ $user->name }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Assign</button>
                    </form>
                    @if ($complaint->status === \App\Models\FrontOfficeComplaint::STATUS_IN_PROGRESS)
                        <details class="operations-record-menu"><summary class="operations-row-button">Resolve</summary>
                            <form method="POST" action="{{ route('school-admin.front-office.complaints.resolve', ['complaint' => $complaint->id]) }}" class="operations-record-edit">@csrf
                                <label>Resolution<textarea name="resolution" rows="3" maxlength="5000" required></textarea></label>
                                <button class="ui-button ui-button--primary" type="submit">Resolve complaint</button>
                            </form>
                        </details>
                    @endif
                    @if (! in_array($complaint->status, [\App\Models\FrontOfficeComplaint::STATUS_CLOSED, \App\Models\FrontOfficeComplaint::STATUS_REJECTED], true))
                        <form method="POST" action="{{ route('school-admin.front-office.complaints.status', ['complaint' => $complaint->id]) }}" class="operations-inline-form">@csrf
                            <select name="status" aria-label="New status">@foreach(\App\Models\FrontOfficeComplaint::STATUSES as $status)<option value="{{ $status }}" @selected($complaint->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Move</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No complaints yet</strong><span>Record the first complaint using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'correspondence')
<section class="module-card operations-form-card" id="front-office-correspondence-form">
    <div class="module-card__heading"><div><h2>File correspondence</h2><p>Reference numbers are generated automatically when left blank.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.correspondence.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Correspondent</span><input name="correspondent_name" value="{{ old('correspondent_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Contact</span><input name="contact" value="{{ old('contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Direction</span><select name="direction">@foreach(\App\Models\CorrespondenceRecord::DIRECTIONS as $direction)<option value="{{ $direction }}" @selected(old('direction', 'inbound') === $direction)>{{ ucfirst($direction) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Channel</span><select name="channel">@foreach(\App\Models\CorrespondenceRecord::CHANNELS as $channel)<option value="{{ $channel }}" @selected(old('channel', 'letter') === $channel)>{{ ucfirst($channel) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Reference number</span><input name="reference_number" value="{{ old('reference_number') }}" maxlength="60"></label>
            <label class="operations-field"><span>Date</span><input type="date" name="correspondent_date" value="{{ old('correspondent_date', now()->toDateString()) }}"></label>
            <label class="operations-field"><span>Status</span><select name="status">@foreach(\App\Models\CorrespondenceRecord::STATUSES as $status)<option value="{{ $status }}" @selected(old('status', 'filed') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Summary</span><textarea name="summary" rows="3" maxlength="5000">{{ old('summary') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Mark items Action required when a reply is owed.</span><button class="ui-button ui-button--primary" type="submit">File correspondence</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Correspondence register</h2><p>{{ $foCorrespondence->count() }} records on file.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Reference</th><th>Correspondent</th><th>Date</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foCorrespondence as $record)
            <tr>
                <td><strong>{{ $record->subject }}</strong><small>{{ $record->reference_number }} Â· {{ ucfirst($record->direction) }} Â· {{ ucfirst($record->channel) }}</small></td>
                <td>{{ $record->correspondent_name }}</td>
                <td>{{ $record->correspondent_date?->format('d M Y') ?: 'â€”' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $record->status)) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.front-office.correspondence.update', ['record' => $record->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Subject<input name="subject" value="{{ $record->subject }}" maxlength="180" required></label>
                            <label>Status<select name="status">@foreach(\App\Models\CorrespondenceRecord::STATUSES as $status)<option value="{{ $status }}" @selected($record->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <label>Summary<textarea name="summary" rows="3" maxlength="5000">{{ $record->summary }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No correspondence filed yet</strong><span>File the first record using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'pickup-authorization')
<section class="module-card operations-form-card" id="front-office-pickup-authorization-form">
    <div class="module-card__heading"><div><h2>Request pickup authorization</h2><p>Requests start as pending and await staff review.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.front-office.pickup-requests.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($foStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Requested by</span><input name="requested_by_name" value="{{ old('requested_by_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Contact</span><input name="contact" value="{{ old('contact') }}" maxlength="80"></label>
            <label class="operations-field"><span>Authorized person</span><input name="authorized_person_name" value="{{ old('authorized_person_name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Relationship</span><input name="relationship" value="{{ old('relationship') }}" maxlength="80"></label>
            <label class="operations-field"><span>Requested date</span><input type="date" name="requested_date" value="{{ old('requested_date', now()->toDateString()) }}"></label>
            <label class="operations-field operations-field--wide"><span>Reason</span><input name="reason" value="{{ old('reason') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Approved requests can be marked completed after pickup.</span><button class="ui-button ui-button--primary" type="submit">Record request</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Pickup authorization requests</h2><p>{{ $foPickupRequests->count() }} requests on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Authorized person</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($foPickupRequests as $request)
            <tr>
                <td><strong>{{ $request->student?->full_name ?: 'Student' }}</strong><small>Requested by {{ $request->requested_by_name }}</small></td>
                <td>{{ $request->authorized_person_name }}{{ $request->relationship ? ' Â· '.$request->relationship : '' }}</td>
                <td>{{ ucfirst($request->status) }}</td>
                <td>
                    @if ($request->status === \App\Models\PickupChangeRequest::STATUS_PENDING)
                        <form method="POST" action="{{ route('school-admin.front-office.pickup-requests.review', ['pickup' => $request->id]) }}" class="operations-inline-form">@csrf
                            <input name="review_notes" maxlength="255" placeholder="Review note" aria-label="Review note">
                            <button class="operations-row-button" type="submit" name="decision" value="approved">Approve</button>
                            <button class="operations-row-button" type="submit" name="decision" value="rejected">Reject</button>
                        </form>
                    @endif
                    @if ($request->status === \App\Models\PickupChangeRequest::STATUS_APPROVED)
                        <form method="POST" action="{{ route('school-admin.front-office.pickup-requests.complete', ['pickup' => $request->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Mark completed</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No pickup requests yet</strong><span>Record the first request using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'communication')
            @php
    $commAnnouncements = $commAnnouncements ?? collect();
    $commTemplates = $commTemplates ?? collect();
    $commMessages = $commMessages ?? collect();
    $commDeliveries = $commDeliveries ?? collect();
    $commInbox = $commInbox ?? collect();
    $commPreviews = $commPreviews ?? [];
@endphp

@if ($screen === 'announcements')
<section class="module-card operations-form-card" id="communication-announcements-form">
    <div class="module-card__heading"><div><h2>Compose announcement</h2><p>Drafts can be published when ready; publishing stamps the publish time.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.communication.announcements.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Audience</span><select name="audience">@foreach(\App\Models\Announcement::AUDIENCES as $audience)<option value="{{ $audience }}" @selected(old('audience', 'all') === $audience)>{{ ucfirst($audience) }} ({{ $commPreviews[$audience]['total'] ?? 0 }} recipients)</option>@endforeach</select></label>
            <label class="operations-field"><span>Status</span><select name="status"><option value="draft">Draft</option><option value="published" @selected(old('status') === 'published')>Publish now</option></select></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="body" rows="4" maxlength="10000" required>{{ old('body') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Audience counts reflect active students, parents and staff.</span><button class="ui-button ui-button--primary" type="submit">Save announcement</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Announcements</h2><p>{{ $commAnnouncements->count() }} announcements on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Announcement</th><th>Audience</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commAnnouncements as $announcement)
            <tr>
                <td><strong>{{ $announcement->title }}</strong><small>{{ $announcement->published_at ? 'Published '.$announcement->published_at->format('d M Y') : 'Not published' }}</small></td>
                <td>{{ ucfirst($announcement->audience) }} ({{ $commPreviews[$announcement->audience]['total'] ?? 0 }})</td>
                <td>{{ ucfirst($announcement->status) }}</td>
                <td>
                    @if ($announcement->status === \App\Models\Announcement::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.communication.announcements.publish', ['announcement' => $announcement->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Publish</button></form>
                    @endif
                    @if ($announcement->status === \App\Models\Announcement::STATUS_PUBLISHED)
                        <form method="POST" action="{{ route('school-admin.communication.announcements.archive', ['announcement' => $announcement->id]) }}" class="operations-inline-form" data-confirm="Archive this announcement? It will no longer be shown to recipients." data-confirm-action="Archive">@csrf<button class="operations-row-button" type="submit">Archive</button></form>
                    @endif
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.communication.announcements.update', ['announcement' => $announcement->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Title<input name="title" value="{{ $announcement->title }}" maxlength="180" required></label>
                            <label>Audience<select name="audience">@foreach(\App\Models\Announcement::AUDIENCES as $audience)<option value="{{ $audience }}" @selected($announcement->audience === $audience)>{{ ucfirst($audience) }}</option>@endforeach</select></label>
                            <label>Body<textarea name="body" rows="4" maxlength="10000" required>{{ $announcement->body }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No announcements yet</strong><span>Compose the first announcement using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'inbox')
<section class="module-card operations-form-card" id="communication-inbox-form">
    <div class="module-card__heading"><div><h2>Inbox</h2><p>Messages delivered to your account.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Message</th><th>Channel</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commInbox as $delivery)
            <tr>
                <td><strong>{{ $delivery->message?->subject ?? 'Message' }}</strong><small>{{ $delivery->sent_at?->format('d M Y H:i') ?: 'â€”' }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $delivery->channel)) }}</td>
                <td>{{ ucfirst($delivery->status) }}</td>
                <td>
                    @if ($delivery->status === \App\Models\MessageDelivery::STATUS_SENT)
                        <form method="POST" action="{{ route('school-admin.communication.deliveries.read', ['delivery' => $delivery->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Mark read</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>Your inbox is empty</strong><span>Messages sent to you will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'compose')
<section class="module-card operations-form-card" id="communication-compose-form">
    <div class="module-card__heading"><div><h2>Compose message</h2><p>Save as draft, send now, or schedule for a future time.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.communication.messages.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Template</span><select name="message_template_id"><option value="">No template</option>@foreach($commTemplates->where('is_active', true) as $template)<option value="{{ $template->id }}" @selected((string) old('message_template_id') === (string) $template->id)>{{ $template->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Channel</span><select name="channel">@foreach(\App\Models\CommunicationMessage::CHANNELS as $channel)<option value="{{ $channel }}" @selected(old('channel', 'in_app') === $channel)>{{ ucfirst(str_replace('_', ' ', $channel)) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Audience</span><select name="audience">@foreach(\App\Models\CommunicationMessage::AUDIENCES as $audience)<option value="{{ $audience }}" @selected(old('audience', 'all') === $audience)>{{ ucfirst($audience) }} ({{ $commPreviews[$audience]['total'] ?? 0 }} recipients)</option>@endforeach</select></label>
            <label class="operations-field"><span>Schedule at (if scheduling)</span><input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}"></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="body" rows="4" maxlength="10000" required>{{ old('body') }}</textarea></label>
        </div>
        <div class="operations-form-footer">
            <span>Email deliveries without an address are recorded as failed.</span>
            <span>
                <button class="ui-button ui-button--quiet" type="submit" name="intent" value="draft">Save draft</button>
                <button class="ui-button ui-button--outline" type="submit" name="intent" value="schedule">Schedule</button>
                <button class="ui-button ui-button--primary" type="submit" name="intent" value="send">Send now</button>
            </span>
        </div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Messages</h2><p>{{ $commMessages->count() }} messages on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Message</th><th>Recipients</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commMessages as $message)
            <tr>
                <td><strong>{{ $message->subject }}</strong><small>{{ ucfirst(str_replace('_', ' ', $message->channel)) }} Â· {{ ucfirst($message->audience) }}{{ $message->template ? ' Â· '.$message->template->name : '' }}</small></td>
                <td>{{ $message->recipient_count }}</td>
                <td>{{ ucfirst($message->status) }}</td>
                <td>
                    @if (in_array($message->status, [\App\Models\CommunicationMessage::STATUS_DRAFT, \App\Models\CommunicationMessage::STATUS_SCHEDULED], true))
                        <form method="POST" action="{{ route('school-admin.communication.messages.send', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Send now</button></form>
                        <form method="POST" action="{{ route('school-admin.communication.messages.cancel', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No messages yet</strong><span>Compose the first message using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'templates')
<section class="module-card operations-form-card" id="communication-templates-form">
    <div class="module-card__heading"><div><h2>Create template</h2><p>Template names must be unique within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.communication.templates.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Channel</span><select name="channel">@foreach(\App\Models\MessageTemplate::CHANNELS as $channel)<option value="{{ $channel }}" @selected(old('channel', 'in_app') === $channel)>{{ ucfirst(str_replace('_', ' ', $channel)) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180"></label>
            <label class="operations-field"><span>Active</span><select name="is_active"><option value="1">Active</option><option value="0">Inactive</option></select></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="body" rows="4" maxlength="10000" required>{{ old('body') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Only active templates can be used when composing.</span><button class="ui-button ui-button--primary" type="submit">Create template</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Templates</h2><p>{{ $commTemplates->count() }} templates on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Template</th><th>Channel</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commTemplates as $template)
            <tr>
                <td><strong>{{ $template->name }}</strong><small>{{ $template->subject ?: 'No subject' }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $template->channel)) }}</td>
                <td>{{ $template->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.communication.templates.update', ['template' => $template->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $template->name }}" maxlength="120" required></label>
                            <label>Active<select name="is_active"><option value="1" @selected($template->is_active)>Active</option><option value="0" @selected(! $template->is_active)>Inactive</option></select></label>
                            <label>Body<textarea name="body" rows="4" maxlength="10000" required>{{ $template->body }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No templates yet</strong><span>Create the first template using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'scheduled-messages')
<section class="module-card operations-form-card" id="communication-scheduled-messages-form">
    <div class="module-card__heading"><div><h2>Scheduled messages</h2><p>Dispatch sends every due scheduled message immediately.</p></div></div>
    <form method="POST" action="{{ route('school-admin.communication.messages.dispatch-due') }}" class="operations-inline-form">@csrf<button class="ui-button ui-button--primary" type="submit">Dispatch due messages</button></form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Queue</h2><p>{{ $commMessages->where('status', \App\Models\CommunicationMessage::STATUS_SCHEDULED)->count() }} scheduled messages.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Message</th><th>Scheduled</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commMessages->where('status', \App\Models\CommunicationMessage::STATUS_SCHEDULED) as $message)
            <tr>
                <td><strong>{{ $message->subject }}</strong><small>{{ ucfirst(str_replace('_', ' ', $message->channel)) }} Â· {{ ucfirst($message->audience) }}</small></td>
                <td>{{ $message->scheduled_at?->format('d M Y H:i') }}</td>
                <td>{{ ucfirst($message->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.communication.messages.send', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Send now</button></form>
                    <form method="POST" action="{{ route('school-admin.communication.messages.cancel', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>Nothing scheduled</strong><span>Schedule a message from the Compose screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'delivery-history')
<section class="module-card operations-form-card" id="communication-delivery-history-form">
    <div class="module-card__heading"><div><h2>Delivery history</h2><p>Every delivery attempt recorded for sent messages.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Recipient</th><th>Message</th><th>Channel</th><th>Status</th></tr></thead><tbody>
        @forelse($commDeliveries as $delivery)
            <tr>
                <td><strong>{{ $delivery->recipient_label }}</strong><small>{{ ucfirst($delivery->recipient_type) }}</small></td>
                <td>{{ $delivery->message?->subject ?? 'Message' }}{{ $delivery->failure_reason ? ' Â· '.$delivery->failure_reason : '' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $delivery->channel)) }}</td>
                <td>{{ ucfirst($delivery->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No deliveries yet</strong><span>Sent messages will appear here with per-recipient status.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'events')
            @php
    $evEvents = $evEvents ?? collect();
    $evParticipants = $evParticipants ?? collect();
    $evHolidays = $evHolidays ?? collect();
    $evStudents = $evStudents ?? collect();
    $evUsers = $evUsers ?? collect();
    $evBranches = $school->branches ?? collect();
    $evAcademicYears = $school->academicYears ?? collect();
    $upcomingHolidays = $evHolidays->filter(fn ($holiday) => $holiday->ends_on && $holiday->ends_on->gte(now()->startOfDay()));
    $upcomingEvents = $evEvents->where('status', \App\Models\SchoolEvent::STATUS_PUBLISHED)->filter(fn ($event) => $event->event_date && $event->event_date->gte(now()->startOfDay()));
@endphp

@if ($screen === 'calendar')
<section class="module-card operations-form-card" id="events-calendar-form">
    <div class="module-card__heading"><div><h2>Add holiday</h2><p>Holidays appear on the school calendar for students, parents and staff.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.events.holidays.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="150" required></label>
            <label class="operations-field"><span>Type</span><select name="type">@foreach(\App\Models\AcademicHoliday::TYPES as $type)<option value="{{ $type }}" @selected(old('type', 'holiday') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Starts on</span><input type="date" name="starts_on" value="{{ old('starts_on') }}" required></label>
            <label class="operations-field"><span>Ends on</span><input type="date" name="ends_on" value="{{ old('ends_on') }}" required></label>
            <label class="operations-field"><span>Branch</span><select name="branch_id"><option value="">Whole school</option>@foreach($evBranches as $branch)<option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Academic year</span><select name="academic_year_id"><option value="">No year</option>@foreach($evAcademicYears as $year)<option value="{{ $year->id }}" @selected((string) old('academic_year_id') === (string) $year->id)>{{ $year->name ?? ('Year '.$year->id) }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="5000"></label>
        </div>
        <div class="operations-form-footer"><span>End date cannot precede the start date.</span><button class="ui-button ui-button--primary" type="submit">Add holiday</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Upcoming holidays</h2><p>{{ $upcomingHolidays->count() }} holidays ahead.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Holiday</th><th>Period</th><th>Type</th><th>Manage</th></tr></thead><tbody>
        @forelse($upcomingHolidays as $holiday)
            <tr>
                <td><strong>{{ $holiday->name }}</strong><small>{{ $holiday->branch?->name ?: 'Whole school' }}</small></td>
                <td>{{ $holiday->starts_on?->format('d M Y') }} â€“ {{ $holiday->ends_on?->format('d M Y') }}</td>
                <td>{{ ucfirst($holiday->type) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.events.holidays.update', ['holiday' => $holiday->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $holiday->name }}" maxlength="150" required></label>
                            <label>Starts on<input type="date" name="starts_on" value="{{ $holiday->starts_on?->format('Y-m-d') }}" required></label>
                            <label>Ends on<input type="date" name="ends_on" value="{{ $holiday->ends_on?->format('Y-m-d') }}" required></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.events.holidays.destroy', ['holiday' => $holiday->id]) }}" data-confirm-title="Delete this holiday?" data-confirm="This removes it from the school calendar." data-confirm-action="Delete holiday" data-confirm-danger="true" class="operations-inline-form">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No upcoming holidays</strong><span>Add the first holiday using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Upcoming events</h2><p>{{ $upcomingEvents->count() }} published events ahead.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Event</th><th>Date</th><th>Location</th><th>Participants</th></tr></thead><tbody>
        @forelse($upcomingEvents as $event)
            <tr>
                <td><strong>{{ $event->title }}</strong><small>{{ ucfirst($event->category) }}</small></td>
                <td>{{ $event->event_date?->format('d M Y') }}</td>
                <td>{{ $event->location ?: 'â€”' }}</td>
                <td>{{ $event->participants_count }}</td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No upcoming events</strong><span>Publish an event from the Create event screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'create-event')
<section class="module-card operations-form-card" id="events-create-event-form">
    <div class="module-card__heading"><div><h2>Create event</h2><p>Events start as drafts and can be published when ready.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.events.events.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Category</span><select name="category">@foreach(\App\Models\SchoolEvent::CATEGORIES as $category)<option value="{{ $category }}" @selected(old('category', 'academic') === $category)>{{ ucfirst($category) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Event date</span><input type="date" name="event_date" value="{{ old('event_date') }}" required></label>
            <label class="operations-field"><span>Starts at</span><input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}"></label>
            <label class="operations-field"><span>Ends at</span><input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}"></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="180"></label>
            <label class="operations-field"><span>Audience</span><select name="audience">@foreach(\App\Models\SchoolEvent::AUDIENCES as $audience)<option value="{{ $audience }}" @selected(old('audience', 'all') === $audience)>{{ ucfirst($audience) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Organizer</span><select name="organizer_user_id"><option value="">No organizer</option>@foreach($evUsers as $user)<option value="{{ $user->id }}" @selected((string) old('organizer_user_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3" maxlength="10000">{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Add participants from the Participants screen after creating the event.</span><button class="ui-button ui-button--primary" type="submit">Create event</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Events</h2><p>{{ $evEvents->count() }} events on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Event</th><th>Date</th><th>Participants</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($evEvents as $event)
            <tr>
                <td><strong>{{ $event->title }}</strong><small>{{ ucfirst($event->category) }}{{ $event->location ? ' Â· '.$event->location : '' }}</small></td>
                <td>{{ $event->event_date?->format('d M Y') }}</td>
                <td>{{ $event->participants_count }}</td>
                <td>{{ ucfirst($event->status) }}</td>
                <td>
                    @if ($event->status === \App\Models\SchoolEvent::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.events.events.publish', ['event' => $event->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Publish</button></form>
                    @endif
                    @if ($event->status === \App\Models\SchoolEvent::STATUS_PUBLISHED)
                        <form method="POST" action="{{ route('school-admin.events.events.complete', ['event' => $event->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Complete</button></form>
                    @endif
                    @if (in_array($event->status, [\App\Models\SchoolEvent::STATUS_DRAFT, \App\Models\SchoolEvent::STATUS_PUBLISHED], true))
                        <form method="POST" action="{{ route('school-admin.events.events.cancel', ['event' => $event->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No events yet</strong><span>Create the first event using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'participants')
<section class="module-card operations-form-card" id="events-participants-form">
    <div class="module-card__heading"><div><h2>Add participant</h2><p>Register a student or staff member for an event.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.events.participants.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Event</span><select name="school_event_id" required><option value="">Select event</option>@foreach($evEvents as $event)<option value="{{ $event->id }}" @selected((string) old('school_event_id') === (string) $event->id)>{{ $event->title }} ({{ $event->event_date?->format('d M Y') }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Participant type</span><select name="participant_type"><option value="student">Student</option><option value="user">Staff / user</option></select></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">No student</option>@foreach($evStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Staff / user</span><select name="user_id"><option value="">No user</option>@foreach($evUsers as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Role</span><select name="role">@foreach(\App\Models\EventParticipant::ROLES as $role)<option value="{{ $role }}" @selected($role === 'attendee')>{{ ucfirst($role) }}</option>@endforeach</select></label>
        </div>
        <div class="operations-form-footer"><span>A participant can only be registered once per event.</span><button class="ui-button ui-button--primary" type="submit">Add participant</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Participants</h2><p>{{ $evParticipants->count() }} registrations on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Participant</th><th>Event</th><th>Role</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($evParticipants as $participant)
            <tr>
                <td><strong>{{ $participant->label() }}</strong><small>{{ ucfirst($participant->participant_type) }}</small></td>
                <td>{{ $participant->event?->title ?: 'â€”' }}</td>
                <td>{{ ucfirst($participant->role) }}</td>
                <td>{{ ucfirst($participant->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.events.participants.status', ['participant' => $participant->id]) }}" class="operations-inline-form">@csrf
                        <select name="status" aria-label="New status">@foreach(\App\Models\EventParticipant::STATUSES as $status)<option value="{{ $status }}" @selected($participant->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                        <button class="operations-row-button" type="submit">Move</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No participants yet</strong><span>Add the first participant using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'attendance')
<section class="module-card operations-form-card" id="events-attendance-form">
    <div class="module-card__heading"><div><h2>Event attendance</h2><p>Confirm participants first, then mark present or absent.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Participant</th><th>Event</th><th>Status</th><th>Mark</th></tr></thead><tbody>
        @forelse($evParticipants as $participant)
            <tr>
                <td><strong>{{ $participant->label() }}</strong><small>{{ ucfirst($participant->participant_type) }}</small></td>
                <td>{{ $participant->event?->title ?: 'â€”' }}</td>
                <td>{{ ucfirst($participant->status) }}</td>
                <td>
                    @if ($participant->status === \App\Models\EventParticipant::STATUS_INVITED)
                        <form method="POST" action="{{ route('school-admin.events.participants.status', ['participant' => $participant->id]) }}" class="operations-inline-form">@csrf<input type="hidden" name="status" value="confirmed"><button class="operations-row-button" type="submit">Confirm</button></form>
                    @endif
                    @if ($participant->status === \App\Models\EventParticipant::STATUS_CONFIRMED)
                        <form method="POST" action="{{ route('school-admin.events.participants.attendance', ['participant' => $participant->id]) }}" class="operations-inline-form">@csrf<input type="hidden" name="present" value="1"><button class="operations-row-button" type="submit">Present</button></form>
                        <form method="POST" action="{{ route('school-admin.events.participants.attendance', ['participant' => $participant->id]) }}" class="operations-inline-form">@csrf<input type="hidden" name="present" value="0"><button class="operations-row-button" type="submit">Absent</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No participants to mark</strong><span>Register participants from the Participants screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'health')
            @php
    $healthMedicalRecords = $healthMedicalRecords ?? collect();
    $healthVisits = $healthVisits ?? collect();
    $healthIncidents = $healthIncidents ?? collect();
    $healthContacts = $healthContacts ?? collect();
    $healthStudents = $healthStudents ?? collect();
    $healthUsers = $healthUsers ?? collect();
@endphp

@if ($screen === 'student-profile')
<section class="module-card operations-form-card" id="health-student-profile-form">
    <div class="module-card__heading"><div><h2>Record medical profile</h2><p>Restricted health details are stored encrypted and shown only to permitted staff.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.health.medical-records.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($healthStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Conditions</span><textarea name="conditions" rows="2" maxlength="5000">{{ old('conditions') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Allergies</span><textarea name="allergies" rows="2" maxlength="5000">{{ old('allergies') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Medications</span><textarea name="medications" rows="2" maxlength="5000">{{ old('medications') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Emergency notes</span><textarea name="emergency_notes" rows="2" maxlength="5000">{{ old('emergency_notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Each submission is kept as a new dated record in the history below.</span><button class="ui-button ui-button--primary" type="submit">Save medical record</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Medical records</h2><p>{{ $healthMedicalRecords->count() }} records on file.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Recorded</th><th>Conditions / allergies</th><th>Medications</th></tr></thead><tbody>
        @forelse($healthMedicalRecords as $record)
            <tr>
                <td><strong>{{ $record->student?->full_name }}</strong><small>{{ $record->student?->class_name }} Â· {{ $record->student?->section }}</small></td>
                <td>{{ $record->created_at?->format('d M Y') }}<small>{{ $record->recorder?->name ?: 'â€”' }}</small></td>
                <td>{{ $record->conditions ?: 'â€”' }}<small>Allergies: {{ $record->allergies ?: 'â€”' }}</small></td>
                <td>{{ $record->medications ?: 'â€”' }}<small>{{ $record->emergency_notes ? 'Emergency note on file' : '' }}</small></td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No medical records</strong><span>Record the first restricted profile using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

<section class="module-card operations-form-card" id="health-student-profile-visit-form">
    <div class="module-card__heading"><div><h2>Record clinic visit</h2><p>Visits start as open and are discharged or referred when care ends.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.health.clinic-visits.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($healthStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Visited at</span><input type="datetime-local" name="visited_at" value="{{ old('visited_at', now()->format('Y-m-d\TH:i')) }}" required></label>
            <label class="operations-field"><span>Reason</span><input name="reason" value="{{ old('reason') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Attending staff</span><select name="attending_user_id"><option value="">Recorder</option>@foreach($healthUsers as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Symptoms</span><textarea name="symptoms" rows="2" maxlength="5000">{{ old('symptoms') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Diagnosis</span><textarea name="diagnosis" rows="2" maxlength="5000">{{ old('diagnosis') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Treatment</span><textarea name="treatment" rows="2" maxlength="5000">{{ old('treatment') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Open visits appear in the register below.</span><button class="ui-button ui-button--primary" type="submit">Record visit</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Clinic visits</h2><p>{{ $healthVisits->count() }} visits on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Visit</th><th>Care</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($healthVisits as $visit)
            <tr>
                <td><strong>{{ $visit->student?->full_name }}</strong><small>{{ $visit->reason }}</small></td>
                <td>{{ $visit->visited_at?->format('d M Y H:i') }}<small>{{ $visit->attendingUser?->name ?: ($visit->recorder?->name ?: 'â€”') }}</small></td>
                <td>{{ $visit->diagnosis ?: 'â€”' }}<small>{{ $visit->treatment ?: '' }}</small></td>
                <td>{{ ucfirst($visit->status) }}@if($visit->status === 'referred')<small>To {{ $visit->refer_to }}</small>@endif</td>
                <td>
                    @if($visit->status === 'open')
                        <form method="POST" action="{{ route('school-admin.health.clinic-visits.discharge', ['visit' => $visit->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Discharge</button></form>
                        <details class="operations-record-menu"><summary class="operations-row-button">Refer</summary>
                            <form method="POST" action="{{ route('school-admin.health.clinic-visits.refer', ['visit' => $visit->id]) }}" class="operations-record-edit">@csrf
                                <label>Refer to<input name="refer_to" value="{{ $visit->refer_to }}" maxlength="180" required></label>
                                <button class="ui-button ui-button--primary" type="submit">Refer visit</button>
                            </form>
                        </details>
                        <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                            <form method="POST" action="{{ route('school-admin.health.clinic-visits.update', ['visit' => $visit->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                                <label>Reason<input name="reason" value="{{ $visit->reason }}" maxlength="255" required></label>
                                <label>Diagnosis<textarea name="diagnosis" rows="2" maxlength="5000">{{ $visit->diagnosis }}</textarea></label>
                                <label>Treatment<textarea name="treatment" rows="2" maxlength="5000">{{ $visit->treatment }}</textarea></label>
                                <label>Notes<textarea name="notes" rows="2" maxlength="5000">{{ $visit->notes }}</textarea></label>
                                <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                            </form>
                        </details>
                    @else
                        <span class="operations-row-button">Closed</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No clinic visits</strong><span>Record a visit using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'emergency-contacts')
<section class="module-card operations-form-card" id="health-emergency-contacts-form">
    <div class="module-card__heading"><div><h2>Add emergency contact</h2><p>Marking a contact primary replaces the previous primary for that student.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.health.emergency-contacts.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($healthStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Relationship</span><input name="relationship" value="{{ old('relationship') }}" maxlength="60" placeholder="Parent, guardianâ€¦"></label>
            <label class="operations-field"><span>Phone</span><input name="phone" value="{{ old('phone') }}" maxlength="30" required></label>
            <label class="operations-field"><span>Alternate phone</span><input name="alternate_phone" value="{{ old('alternate_phone') }}" maxlength="30"></label>
            <label class="operations-field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" maxlength="150"></label>
            <label class="operations-field"><span>Primary contact</span><select name="is_primary"><option value="0">No</option><option value="1" @selected(old('is_primary'))>Yes</option></select></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="5000"></label>
        </div>
        <div class="operations-form-footer"><span>Contacts are scoped to the selected student.</span><button class="ui-button ui-button--primary" type="submit">Add contact</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Emergency contacts</h2><p>{{ $healthContacts->count() }} contacts on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Contact</th><th>Phone</th><th>Manage</th></tr></thead><tbody>
        @forelse($healthContacts as $contact)
            <tr>
                <td><strong>{{ $contact->student?->full_name }}</strong><small>{{ $contact->student?->class_name }}</small></td>
                <td><strong>{{ $contact->name }}</strong><small>{{ $contact->relationship ?: 'â€”' }}{{ $contact->is_primary ? ' Â· Primary' : '' }}</small></td>
                <td>{{ $contact->phone }}<small>{{ $contact->alternate_phone ?: ($contact->email ?: '') }}</small></td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.health.emergency-contacts.update', ['contact' => $contact->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $contact->name }}" maxlength="120" required></label>
                            <label>Relationship<input name="relationship" value="{{ $contact->relationship }}" maxlength="60"></label>
                            <label>Phone<input name="phone" value="{{ $contact->phone }}" maxlength="30" required></label>
                            <label>Alternate phone<input name="alternate_phone" value="{{ $contact->alternate_phone }}" maxlength="30"></label>
                            <label>Email<input type="email" name="email" value="{{ $contact->email }}" maxlength="150"></label>
                            <label>Primary contact<select name="is_primary"><option value="0" @selected(! $contact->is_primary)>No</option><option value="1" @selected($contact->is_primary)>Yes</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.health.emergency-contacts.destroy', ['contact' => $contact->id]) }}" data-confirm-title="Delete this contact?" data-confirm="This removes the emergency contact for {{ $contact->student?->full_name }}." data-confirm-action="Delete contact" data-confirm-danger="true" class="operations-inline-form">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No emergency contacts</strong><span>Add the first contact using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'incidents')
<section class="module-card operations-form-card" id="health-incidents-form">
    <div class="module-card__heading"><div><h2>Record incident</h2><p>Choose a student or staff subject; severity drives follow-up priority.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.health.incidents.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Subject type</span><select name="subject_type"><option value="student" @selected(old('subject_type', 'student') === 'student')>Student</option><option value="user" @selected(old('subject_type') === 'user')>Staff member</option></select></label>
            <label class="operations-field"><span>Student</span><select name="student_id"><option value="">Select student</option>@foreach($healthStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Staff member</span><select name="user_id"><option value="">Select staff</option>@foreach($healthUsers as $user)<option value="{{ $user->id }}" @selected((string) old('user_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Incident at</span><input type="datetime-local" name="incident_at" value="{{ old('incident_at', now()->format('Y-m-d\TH:i')) }}" required></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="180"></label>
            <label class="operations-field"><span>Severity</span><select name="severity">@foreach(\App\Models\HealthIncident::SEVERITIES as $severity)<option value="{{ $severity }}" @selected(old('severity', 'low') === $severity)>{{ ucfirst($severity) }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3" maxlength="10000" required>{{ old('description') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Action taken</span><textarea name="action_taken" rows="2" maxlength="5000">{{ old('action_taken') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>New incidents start as open for investigation.</span><button class="ui-button ui-button--primary" type="submit">Record incident</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Incident records</h2><p>{{ $healthIncidents->count() }} incidents on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Subject</th><th>Incident</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($healthIncidents as $incident)
            <tr>
                <td><strong>{{ $incident->student?->full_name ?? $incident->user?->name }}</strong><small>{{ $incident->subject_type === 'user' ? 'Staff' : 'Student' }} Â· {{ ucfirst($incident->severity) }}</small></td>
                <td>{{ $incident->incident_at?->format('d M Y H:i') }}<small>{{ $incident->location ?: 'â€”' }} Â· {{ \Illuminate\Support\Str::limit($incident->description, 80) }}</small></td>
                <td>{{ ucfirst($incident->status) }}@if($incident->resolved_at)<small>Resolved {{ $incident->resolved_at->format('d M Y') }}</small>@endif</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.health.incidents.update', ['incident' => $incident->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Location<input name="location" value="{{ $incident->location }}" maxlength="180"></label>
                            <label>Severity<select name="severity">@foreach(\App\Models\HealthIncident::SEVERITIES as $severity)<option value="{{ $severity }}" @selected($incident->severity === $severity)>{{ ucfirst($severity) }}</option>@endforeach</select></label>
                            <label>Description<textarea name="description" rows="3" maxlength="10000" required>{{ $incident->description }}</textarea></label>
                            <label>Action taken<textarea name="action_taken" rows="2" maxlength="5000">{{ $incident->action_taken }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    @if($incident->status !== 'closed')
                        <details class="operations-record-menu"><summary class="operations-row-button">Status</summary>
                            <form method="POST" action="{{ route('school-admin.health.incidents.status', ['incident' => $incident->id]) }}" class="operations-record-edit">@csrf
                                <label>Move to<select name="status">@foreach(\App\Models\HealthIncident::STATUSES as $status)<option value="{{ $status }}" @disabled($status === $incident->status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                                <label>Resolution notes<textarea name="resolution_notes" rows="2" maxlength="5000">{{ $incident->resolution_notes }}</textarea></label>
                                <button class="ui-button ui-button--primary" type="submit">Update status</button>
                            </form>
                        </details>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No incidents</strong><span>Record the first incident using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'help-desk')
            @php
    $hdTickets = $hdTickets ?? collect();
    $hdReplies = $hdReplies ?? collect();
    $hdAttachments = $hdAttachments ?? collect();
    $hdUsers = $hdUsers ?? collect();
    $hdCategories = ['general', 'admissions', 'fees', 'academics', 'transport', 'hostel', 'it', 'facilities', 'hr'];
@endphp

@if ($screen === 'create-ticket')
<section class="module-card operations-form-card" id="help-desk-create-ticket-form">
    <div class="module-card__heading"><div><h2>Create ticket</h2><p>Tickets are numbered per school and start as open.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.help-desk.tickets.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Category</span><input name="category" value="{{ old('category', 'general') }}" maxlength="60" list="hd-categories"></label>
            <datalist id="hd-categories">@foreach($hdCategories as $category)<option value="{{ $category }}">@endforeach</datalist>
            <label class="operations-field"><span>Priority</span><select name="priority">@foreach(\App\Models\SupportTicket::PRIORITIES as $priority)<option value="{{ $priority }}" @selected(old('priority', 'normal') === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Requester</span><select name="requester_id"><option value="">Me</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) old('requester_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Assignee</span><select name="assignee_id"><option value="">Unassigned</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) old('assignee_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="4" maxlength="10000" required>{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>A ticket number is assigned automatically on creation.</span><button class="ui-button ui-button--primary" type="submit">Create ticket</button></div>
    </form>
</section>
@endif

@if ($screen === 'tickets')
<section class="module-card operations-list-card" id="help-desk-tickets-form">
    <div class="module-card__heading"><div><h2>Ticket list</h2><p>{{ $hdTickets->count() }} tickets on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Ticket</th><th>People</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hdTickets as $ticket)
            <tr>
                <td><strong>{{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }}</strong><small>{{ $ticket->subject }} Â· {{ ucfirst($ticket->category) }}/{{ ucfirst($ticket->priority) }}</small></td>
                <td>Requester: {{ $ticket->requester?->name ?: 'â€”' }}<small>Assignee: {{ $ticket->assignee?->name ?: 'Unassigned' }} Â· {{ $ticket->replies_count }} replies Â· {{ $ticket->attachments_count }} files</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $ticket->status) ) }}<small>{{ $ticket->last_reply_at?->format('d M Y H:i') ?: '' }}</small></td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.update', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Subject<input name="subject" value="{{ $ticket->subject }}" maxlength="180" required></label>
                            <label>Category<input name="category" value="{{ $ticket->category }}" maxlength="60" list="hd-categories"></label>
                            <label>Priority<select name="priority">@foreach(\App\Models\SupportTicket::PRIORITIES as $priority)<option value="{{ $priority }}" @selected($ticket->priority === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select></label>
                            <label>Assignee<select name="assignee_id"><option value="">Unassigned</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) $ticket->assignee_id === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
                            <label>Description<textarea name="description" rows="3" maxlength="10000" required>{{ $ticket->description }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <details class="operations-record-menu"><summary class="operations-row-button">Assign</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.assign', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf
                            <label>Assignee<select name="assignee_id"><option value="">Unassigned</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) $ticket->assignee_id === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
                            <button class="ui-button ui-button--primary" type="submit">Update assignee</button>
                        </form>
                    </details>
                    <details class="operations-record-menu"><summary class="operations-row-button">Status</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.status', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf
                            <label>Move to<select name="status">@foreach(\App\Models\SupportTicket::STATUSES as $status)<option value="{{ $status }}" @disabled($status === $ticket->status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <label>Resolution notes<textarea name="resolution_notes" rows="2" maxlength="5000">{{ $ticket->resolution_notes }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Update status</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.help-desk.tickets.destroy', ['ticket' => $ticket->id]) }}" data-confirm-title="Delete this ticket?" data-confirm="This permanently removes {{ $ticket->ticket_number ?: 'this ticket' }} with its replies and attachments." data-confirm-action="Delete ticket" data-confirm-danger="true" class="operations-inline-form">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No tickets</strong><span>Create the first ticket from the Create ticket screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'replies')
<section class="module-card operations-list-card" id="help-desk-replies-form">
    <div class="module-card__heading"><div><h2>Conversations</h2><p>Reply on any open ticket; replying to a resolved ticket reopens it for follow-up.</p></div></div>
    @forelse($hdTickets->take(20) as $ticket)
        <article class="operations-record-block">
            <h3>{{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }} Â· {{ $ticket->subject }}</h3>
            <p>{{ $ticket->description }}</p>
            @foreach($ticket->replies->sortBy('created_at') as $reply)
                <div class="operations-reply"><strong>{{ $reply->author?->name }}</strong> <span>{{ $reply->created_at?->format('d M Y H:i') }}{{ $reply->is_internal ? ' Â· Internal note' : '' }}</span><p>{{ $reply->body }}</p></div>
            @endforeach
            @if($ticket->status !== 'closed')
                <form method="POST" action="{{ route('school-admin.help-desk.replies.store', ['ticket' => $ticket->id]) }}" class="operations-form">
                    @csrf
                    <div class="operations-field-grid">
                        <label class="operations-field operations-field--wide"><span>Reply</span><textarea name="body" rows="2" maxlength="10000" required></textarea></label>
                        <label class="operations-field"><span>Visibility</span><select name="is_internal"><option value="0">Visible to requester</option><option value="1">Internal note</option></select></label>
                    </div>
                    <div class="operations-form-footer"><span>{{ $ticket->replies_count }} replies so far.</span><button class="ui-button ui-button--primary" type="submit">Add reply</button></div>
                </form>
            @else
                <p>Ticket is closed. Reopen it from the Ticket list before replying.</p>
            @endif
        </article>
    @empty
        <div class="operations-empty"><strong>No tickets</strong><span>Create a ticket first; replies will appear here.</span></div>
    @endforelse
</section>
@endif

@if ($screen === 'attachments')
<section class="module-card operations-list-card" id="help-desk-attachments-form">
    <div class="module-card__heading"><div><h2>Attachments</h2><p>{{ $hdAttachments->count() }} files attached to tickets.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>File</th><th>Ticket</th><th>Uploaded</th><th>Attach to</th></tr></thead><tbody>
        @forelse($hdAttachments as $attachment)
            <tr>
                <td><strong>{{ $attachment->file_name }}</strong><small>{{ $attachment->mime_type ?: 'â€”' }} Â· {{ $attachment->size ? number_format($attachment->size).' bytes' : '' }}</small></td>
                <td>{{ $attachment->ticket?->ticket_number ?: 'Ticket' }}<small>{{ $attachment->ticket?->subject }}</small></td>
                <td>{{ $attachment->created_at?->format('d M Y H:i') }}<small>{{ $attachment->uploader?->name ?: 'â€”' }}</small></td>
                <td>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('school-admin.help-desk.attachments.store', ['ticket' => $attachment->support_ticket_id]) }}" class="operations-inline-form">@csrf<input type="file" name="file" required><button class="operations-row-button" type="submit">Add file</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No attachments</strong><span>Attach files from any ticket below.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @foreach($hdTickets->where('status', '!=', 'closed')->take(20) as $ticket)
        <form method="POST" enctype="multipart/form-data" action="{{ route('school-admin.help-desk.attachments.store', ['ticket' => $ticket->id]) }}" class="operations-form">
            @csrf
            <div class="operations-field-grid">
                <label class="operations-field operations-field--wide"><span>File for {{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }} Â· {{ $ticket->subject }}</span><input type="file" name="file" required></label>
            </div>
            <div class="operations-form-footer"><span>Maximum 10 MB per file.</span><button class="ui-button ui-button--primary" type="submit">Attach file</button></div>
        </form>
    @endforeach
</section>
@endif

@if ($screen === 'resolution')
<section class="module-card operations-list-card" id="help-desk-resolution-form">
    <div class="module-card__heading"><div><h2>Resolution workflow</h2><p>Resolving requires notes; closed tickets can be reopened.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Ticket</th><th>Outcome</th><th>Status</th><th>Resolve</th></tr></thead><tbody>
        @forelse($hdTickets as $ticket)
            <tr>
                <td><strong>{{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }}</strong><small>{{ $ticket->subject }}</small></td>
                <td>{{ $ticket->resolution_notes ?: 'â€”' }}<small>{{ $ticket->resolved_at?->format('d M Y H:i') ? 'Resolved '.$ticket->resolved_at->format('d M Y H:i') : ($ticket->closed_at?->format('d M Y H:i') ? 'Closed '.$ticket->closed_at->format('d M Y H:i') : '') }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Move</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.status', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf
                            <label>Move to<select name="status">@foreach(\App\Models\SupportTicket::STATUSES as $status)<option value="{{ $status }}" @disabled($status === $ticket->status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <label>Resolution notes<textarea name="resolution_notes" rows="2" maxlength="5000">{{ $ticket->resolution_notes }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Update status</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No tickets</strong><span>Resolution tracking starts once tickets exist.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'certificates')
            @php
    $certTemplates = $certTemplates ?? collect();
    $certificates = $certificates ?? collect();
    $certStudents = $certStudents ?? collect();
    $activeTemplates = $certTemplates->where('status', 'active');
    $certificateTypes = ['character', 'bonafide', 'transfer', 'completion', 'achievement'];
@endphp

@if ($screen === 'templates')
<section class="module-card operations-form-card" id="certificates-templates-form">
    <div class="module-card__heading"><div><h2>Template builder</h2><p>Templates are versioned per school and selected when a certificate is generated.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.document-templates.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="80" placeholder="character-cert" required></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="150" required></label>
            <label class="operations-field"><span>Type</span><select name="type">@foreach(['certificate', 'id-card', 'receipt', 'payslip'] as $type)<option value="{{ $type }}" @selected(old('type', 'certificate') === $type)>{{ ucfirst(str_replace('-', ' ', $type)) }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Title</span><input name="content[title]" value="{{ old('content.title') }}" maxlength="180" required></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="content[body]" rows="3" maxlength="10000">{{ old('content.body') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Footer</span><input name="content[footer]" value="{{ old('content.footer') }}" maxlength="500"></label>
        </div>
        <div class="operations-form-footer"><span>New templates start active at version 1.</span><button class="ui-button ui-button--primary" type="submit">Create template</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Templates</h2><p>{{ $certTemplates->count() }} templates on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Template</th><th>Type</th><th>Status</th></tr></thead><tbody>
        @forelse($certTemplates as $template)
            <tr>
                <td><strong>{{ $template->name }}</strong><small>{{ $template->code }} Â· v{{ $template->version }}</small></td>
                <td>{{ ucfirst(str_replace('-', ' ', $template->type)) }}<small>{{ $template->content['title'] ?? '' }}</small></td>
                <td>{{ ucfirst($template->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="3"><div class="operations-empty"><strong>No templates</strong><span>Create the first template using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'student-selection')
<section class="module-card operations-form-card" id="certificates-student-selection-form">
    <div class="module-card__heading"><div><h2>Select student &amp; generate</h2><p>Generation queues a PDF with a school-scoped certificate number and verification code.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.certificates.generate') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($certStudents as $student)<option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Certificate type</span><select name="certificate_type">@foreach($certificateTypes as $type)<option value="{{ $type }}" @selected(old('certificate_type', 'character') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Template</span><select name="template_id"><option value="">Standard layout</option>@foreach($activeTemplates as $template)<option value="{{ $template->id }}" @selected((string) old('template_id') === (string) $template->id)>{{ $template->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Issued on</span><input type="date" name="issued_on" value="{{ old('issued_on', now()->toDateString()) }}"></label>
        </div>
        <div class="operations-form-footer"><span>Numbers are sequential per type and year; resubmitting the same key returns the existing certificate.</span><button class="ui-button ui-button--primary" type="submit">Generate certificate</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Students</h2><p>{{ $certStudents->count() }} students eligible for certificates.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Student</th><th>Admission</th><th>Class</th></tr></thead><tbody>
        @forelse($certStudents as $student)
            <tr><td><strong>{{ $student->full_name }}</strong></td><td>{{ $student->admission_number }}</td><td>{{ $student->class_name }} {{ $student->section }}</td></tr>
        @empty
            <tr><td colspan="3"><div class="operations-empty"><strong>No students</strong><span>Students will appear here once enrolled.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'preview')
<section class="module-card operations-list-card" id="certificates-preview-form">
    <div class="module-card__heading"><div><h2>Certificate preview &amp; verification</h2><p>Issued certificates carry a public verification code; downloads require permission and are logged.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Certificate</th><th>Student</th><th>Status</th><th>Download</th></tr></thead><tbody>
        @forelse($certificates as $certificate)
            <tr>
                <td><strong>{{ $certificate->certificate_number }}</strong><small>{{ ucfirst(str_replace('_', ' ', $certificate->certificate_type)) }} Â· Issued {{ $certificate->issued_on?->format('d M Y') }}</small></td>
                <td>{{ $certificate->student?->full_name ?: 'â€”' }}<small>{{ $certificate->template?->name ?: 'Standard layout' }}</small></td>
                <td>{{ ucfirst($certificate->status) }}<small>{{ $certificate->generated_at?->format('d M Y H:i') ?: '' }}</small></td>
                <td><a class="operations-row-button" href="{{ route('school-admin.certificates.download', ['id' => $certificate->id]) }}">Download PDF</a></td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No certificates</strong><span>Generate a certificate from Student selection first.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'generation')
<section class="module-card operations-form-card" id="certificates-generation-form">
    <div class="module-card__heading"><div><h2>Generate certificate</h2><p>PDF rendering runs in the background; the record appears below immediately as pending.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.certificates.generate') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Student</span><select name="student_id" required><option value="">Select student</option>@foreach($certStudents as $student)<option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->class_name }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Certificate type</span><select name="certificate_type">@foreach($certificateTypes as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Template</span><select name="template_id"><option value="">Standard layout</option>@foreach($activeTemplates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Issued on</span><input type="date" name="issued_on" value="{{ now()->toDateString() }}"></label>
        </div>
        <div class="operations-form-footer"><span>Transfer certificates complete a student transfer; other types are standalone records.</span><button class="ui-button ui-button--primary" type="submit">Queue generation</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Recent generations</h2><p>{{ $certificates->count() }} certificates on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Certificate</th><th>Generated by</th><th>Status</th></tr></thead><tbody>
        @forelse($certificates as $certificate)
            <tr>
                <td><strong>{{ $certificate->certificate_number }}</strong><small>{{ $certificate->student?->full_name ?: 'â€”' }}</small></td>
                <td>{{ $certificate->generator?->name ?: 'â€”' }}<small>{{ $certificate->created_at?->format('d M Y H:i') }}</small></td>
                <td>{{ ucfirst($certificate->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="3"><div class="operations-empty"><strong>No generations yet</strong><span>Queue the first certificate using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

        @elseif ($module === 'id-cards')
            @php
    $certTemplates = $certTemplates ?? collect();
    $certStudents = $certStudents ?? collect();
    $idCardTemplates = $certTemplates->where('type', 'id-card');
@endphp

@if ($screen === 'templates')
<section class="module-card operations-form-card" id="id-cards-templates-form">
    <div class="module-card__heading"><div><h2>ID card template builder</h2><p>ID card templates share the document template store with type â€œid-cardâ€.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.document-templates.store') }}">
        @csrf
        <input type="hidden" name="type" value="id-card">
        <div class="operations-field-grid">
            <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code') }}" maxlength="80" placeholder="student-id-card" required></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="150" required></label>
            <label class="operations-field operations-field--wide"><span>Title</span><input name="content[title]" value="{{ old('content.title', 'Student ID Card') }}" maxlength="180" required></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="content[body]" rows="3" maxlength="10000">{{ old('content.body') }}</textarea></label>
            <label class="operations-field operations-field--wide"><span>Footer</span><input name="content[footer]" value="{{ old('content.footer') }}" maxlength="500"></label>
        </div>
        <div class="operations-form-footer"><span>Cards render the student name, admission number and class on the school layout.</span><button class="ui-button ui-button--primary" type="submit">Create template</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>ID card templates</h2><p>{{ $idCardTemplates->count() }} templates on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Template</th><th>Status</th></tr></thead><tbody>
        @forelse($idCardTemplates as $template)
            <tr>
                <td><strong>{{ $template->name }}</strong><small>{{ $template->code }} Â· v{{ $template->version }}</small></td>
                <td>{{ ucfirst($template->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="2"><div class="operations-empty"><strong>No ID card templates</strong><span>Create one with the builder above; cards also render with the standard layout.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'bulk-generation')
<section class="module-card operations-form-card" id="id-cards-bulk-generation-form">
    <div class="module-card__heading"><div><h2>Bulk generation</h2><p>Select up to 200 students; a printable PDF preview opens when generation completes.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.id-cards.preview') }}">
        @csrf
        <div class="operations-field-grid">
            @foreach($certStudents as $student)
                <label class="operations-field"><span><input type="checkbox" name="student_ids[]" value="{{ $student->id }}"> {{ $student->full_name }}</span><small>{{ $student->admission_number }} Â· {{ $student->class_name }} {{ $student->section }}</small></label>
            @endforeach
        </div>
        <div class="operations-form-footer"><span>{{ $certStudents->count() }} students available.</span><button class="ui-button ui-button--primary" type="submit">Generate ID cards</button></div>
    </form>
</section>
@endif

@if ($screen === 'printing')
<section class="module-card operations-form-card" id="id-cards-printing-form">
    <div class="module-card__heading"><div><h2>Printing</h2><p>Generate a fresh PDF preview for the selected students, then print from the preview.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.id-cards.preview') }}">
        @csrf
        <div class="operations-field-grid">
            @foreach($certStudents as $student)
                <label class="operations-field"><span><input type="checkbox" name="student_ids[]" value="{{ $student->id }}"> {{ $student->full_name }}</span><small>{{ $student->admission_number }} Â· {{ $student->class_name }} {{ $student->section }}</small></label>
            @endforeach
        </div>
        <div class="operations-form-footer"><span>Previews are access-logged and expire with the generated file.</span><button class="ui-button ui-button--primary" type="submit">Open print preview</button></div>
    </form>
</section>
@endif

        @elseif ($genericCrud)
            <section class="module-card operations-form-card" id="create-workspace-record">
    <div class="module-card__heading">
        <div>
            <span class="operations-eyebrow">Live school data</span>
            <h2>Add {{ strtolower($screenConfig['title']) }}</h2>
            <p>Save a school-scoped record here. It will be available to permitted staff across this workspace.</p>
        </div>
    </div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.workspace.records.store', ['module' => $module, 'screen' => $screen]) }}" data-operations-form data-unsaved-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name or title</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Reference or detail</span><input name="detail" value="{{ old('detail') }}" maxlength="255"></label>
            <label class="operations-field"><span>Owner or audience</span><input name="owner" value="{{ old('owner') }}" maxlength="180"></label>
            <label class="operations-field"><span>Effective date</span><input name="effective_date" type="date" value="{{ old('effective_date') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status" required>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(old('status', 'draft') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><textarea name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Records are stored against {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Save record</button></div>
    </form>
</section>

<section class="module-card operations-list-card" data-operations-list data-operations-import-url="{{ route('school-admin.workspace.records.import', ['module' => $module, 'screen' => $screen]) }}">
    <div class="operations-toolbar">
        <label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label>
        <div class="operations-toolbar-actions">
            <select data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
            <button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button>
            <button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button>
            <label class="ui-button ui-button--outline operations-upload"><svg class="icon icon-sm"><use href="#icon-upload"/></svg>Import CSV<input type="file" accept=".csv,.txt" data-operations-import></label>
            <button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button>
        </div>
    </div>
    <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Search, filters, export and bulk actions use this schoolâ€™s saved data.</span><span data-operations-selection>0 selected</span><button class="operations-text-button" type="button" data-operations-bulk disabled>Bulk actions</button></div>
    <form class="operations-bulk-form" method="POST" action="{{ route('school-admin.workspace.records.bulk', ['module' => $module, 'screen' => $screen]) }}" data-operations-bulk-form hidden>
        @csrf
        <label>Status action<select name="action" data-operations-bulk-action><option value="status">Set status</option><option value="delete">Delete selected</option></select></label>
        <label data-operations-bulk-status>New status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected($value === 'active')>{{ $label }}</option>@endforeach</select></label>
        <div data-operations-bulk-ids></div>
        <button class="ui-button ui-button--primary" type="submit">Apply</button>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th><th data-operations-column="name">Record</th><th data-operations-column="detail">Details</th><th data-operations-column="owner">Owner</th><th data-operations-column="effective_date">Effective date</th><th data-operations-column="updated">Updated</th><th data-operations-column="status">Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ strtolower(implode(' ', array_map(fn ($value) => (string) $value, $row))) }}" data-status="{{ $row['raw_status'] ?? strtolower(str_replace(' ', '_', $row['status'] ?? '')) }}">
                <td><input type="checkbox" value="{{ $row['id'] }}" data-operations-select aria-label="Select {{ $row['name'] }}"></td>
                <td data-operations-column="name"><strong>{{ $row['name'] }}</strong>@if(!empty($row['notes']))<small>{{ $row['notes'] }}</small>@endif</td>
                <td data-operations-column="detail">{{ $row['detail'] ?? 'â€”' }}</td>
                <td data-operations-column="owner">{{ $row['owner'] ?? 'â€”' }}</td>
                <td data-operations-column="effective_date">{{ $row['effective_date'] ?: 'â€”' }}</td>
                <td data-operations-column="updated">{{ $row['updated'] }}</td>
                <td data-operations-column="status"><x-ui.badge :status="$row['raw_status'] ?? 'draft'">{{ $row['status'] }}</x-ui.badge></td>
                <td><button class="operations-row-button" type="button" data-operations-view>View</button> <details class="operations-record-menu"><summary class="operations-row-button">Manage</summary><form method="POST" action="{{ route('school-admin.workspace.records.update', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" class="operations-record-edit">@csrf @method('PATCH')<label>Name<input name="name" value="{{ $row['name'] }}" required maxlength="180"></label><label>Detail<input name="detail" value="{{ $row['detail'] === 'â€”' ? '' : $row['detail'] }}" maxlength="255"></label><label>Owner<input name="owner" value="{{ $row['owner'] === 'â€”' ? '' : $row['owner'] }}" maxlength="180"></label><label>Date<input name="effective_date" type="date" value="{{ $row['effective_date'] }}"></label><label>Status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(($row['raw_status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label><label>Notes<textarea name="notes" rows="3" maxlength="5000">{{ $row['notes'] }}</textarea></label><button class="ui-button ui-button--primary" type="submit">Save changes</button></form><form method="POST" action="{{ route('school-admin.workspace.records.destroy', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" data-confirm="Delete {{ $row['name'] }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete record</button></form></details></td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No {{ strtolower($screenConfig['title']) }} yet</strong><span>Create a record above or import a CSV to start using this workspace.</span></div></td></tr>
        @endforelse
    </tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records match these filters</strong><span>Try a different search or reset the filters.</span></div></div>
    <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ count($rows) }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">â€¹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">â€º</button></div></div>
</section>

        @elseif ($screenKind === 'form')
            <section class="module-card operations-form-card" id="create-workspace-record">
    <div class="module-card__heading">
        <div>
            <span class="operations-eyebrow">Live school data</span>
            <h2>Add {{ strtolower($screenConfig['title']) }}</h2>
            <p>Save a school-scoped record here. It will be available to permitted staff across this workspace.</p>
        </div>
    </div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.workspace.records.store', ['module' => $module, 'screen' => $screen]) }}" data-operations-form data-unsaved-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name or title</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Reference or detail</span><input name="detail" value="{{ old('detail') }}" maxlength="255"></label>
            <label class="operations-field"><span>Owner or audience</span><input name="owner" value="{{ old('owner') }}" maxlength="180"></label>
            <label class="operations-field"><span>Effective date</span><input name="effective_date" type="date" value="{{ old('effective_date') }}"></label>
            <label class="operations-field"><span>Status</span><select name="status" required>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(old('status', 'draft') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Notes</span><textarea name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Records are stored against {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Save record</button></div>
    </form>
</section>

<section class="module-card operations-list-card" data-operations-list data-operations-import-url="{{ route('school-admin.workspace.records.import', ['module' => $module, 'screen' => $screen]) }}">
    <div class="operations-toolbar">
        <label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label>
        <div class="operations-toolbar-actions">
            <select data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($recordStatuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
            <button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button>
            <button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button>
            <label class="ui-button ui-button--outline operations-upload"><svg class="icon icon-sm"><use href="#icon-upload"/></svg>Import CSV<input type="file" accept=".csv,.txt" data-operations-import></label>
            <button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button>
        </div>
    </div>
    <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Search, filters, export and bulk actions use this schoolâ€™s saved data.</span><span data-operations-selection>0 selected</span><button class="operations-text-button" type="button" data-operations-bulk disabled>Bulk actions</button></div>
    <form class="operations-bulk-form" method="POST" action="{{ route('school-admin.workspace.records.bulk', ['module' => $module, 'screen' => $screen]) }}" data-operations-bulk-form hidden>
        @csrf
        <label>Status action<select name="action" data-operations-bulk-action><option value="status">Set status</option><option value="delete">Delete selected</option></select></label>
        <label data-operations-bulk-status>New status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected($value === 'active')>{{ $label }}</option>@endforeach</select></label>
        <div data-operations-bulk-ids></div>
        <button class="ui-button ui-button--primary" type="submit">Apply</button>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th><th data-operations-column="name">Record</th><th data-operations-column="detail">Details</th><th data-operations-column="owner">Owner</th><th data-operations-column="effective_date">Effective date</th><th data-operations-column="updated">Updated</th><th data-operations-column="status">Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ strtolower(implode(' ', array_map(fn ($value) => (string) $value, $row))) }}" data-status="{{ $row['raw_status'] ?? strtolower(str_replace(' ', '_', $row['status'] ?? '')) }}">
                <td><input type="checkbox" value="{{ $row['id'] }}" data-operations-select aria-label="Select {{ $row['name'] }}"></td>
                <td data-operations-column="name"><strong>{{ $row['name'] }}</strong>@if(!empty($row['notes']))<small>{{ $row['notes'] }}</small>@endif</td>
                <td data-operations-column="detail">{{ $row['detail'] ?? 'â€”' }}</td>
                <td data-operations-column="owner">{{ $row['owner'] ?? 'â€”' }}</td>
                <td data-operations-column="effective_date">{{ $row['effective_date'] ?: 'â€”' }}</td>
                <td data-operations-column="updated">{{ $row['updated'] }}</td>
                <td data-operations-column="status"><x-ui.badge :status="$row['raw_status'] ?? 'draft'">{{ $row['status'] }}</x-ui.badge></td>
                <td><button class="operations-row-button" type="button" data-operations-view>View</button> <details class="operations-record-menu"><summary class="operations-row-button">Manage</summary><form method="POST" action="{{ route('school-admin.workspace.records.update', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" class="operations-record-edit">@csrf @method('PATCH')<label>Name<input name="name" value="{{ $row['name'] }}" required maxlength="180"></label><label>Detail<input name="detail" value="{{ $row['detail'] === 'â€”' ? '' : $row['detail'] }}" maxlength="255"></label><label>Owner<input name="owner" value="{{ $row['owner'] === 'â€”' ? '' : $row['owner'] }}" maxlength="180"></label><label>Date<input name="effective_date" type="date" value="{{ $row['effective_date'] }}"></label><label>Status<select name="status">@foreach($recordStatuses as $value => $label)<option value="{{ $value }}" @selected(($row['raw_status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label><label>Notes<textarea name="notes" rows="3" maxlength="5000">{{ $row['notes'] }}</textarea></label><button class="ui-button ui-button--primary" type="submit">Save changes</button></form><form method="POST" action="{{ route('school-admin.workspace.records.destroy', ['module' => $module, 'screen' => $screen, 'record' => $row['id']]) }}" data-confirm="Delete {{ $row['name'] }}?">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete record</button></form></details></td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No {{ strtolower($screenConfig['title']) }} yet</strong><span>Create a record above or import a CSV to start using this workspace.</span></div></td></tr>
        @endforelse
    </tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records match these filters</strong><span>Try a different search or reset the filters.</span></div></div>
    <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ count($rows) }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">â€¹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">â€º</button></div></div>
</section>

        @elseif ($screenKind === 'detail')
            <section class="operations-detail-layout"><article class="module-card operations-detail-card"><div class="operations-profile-header"><span class="operations-profile-avatar">{{ strtoupper(substr($screenConfig['title'], 0, 2)) }}</span><div><span class="operations-eyebrow">{{ $moduleConfig['label'] }} record</span><h2>{{ $detailBlocks[0]['value'] }}</h2><p>Permission-aware profile and activity overview.</p></div></div><div class="operations-detail-grid">@foreach ($detailBlocks as $block)<div><span>{{ $block['label'] }}</span><strong>{{ $block['value'] }}</strong></div>@endforeach</div></article><article class="module-card operations-activity-card"><div class="module-card__heading"><h2>Activity history</h2></div><div class="operations-empty"><strong>No activity records</strong><span>Authorized changes will appear here.</span></div></article></section>
        @elseif ($screenKind === 'workflow' || $screenKind === 'calendar')
            <section class="module-card operations-workflow-card"><div class="module-card__heading"><div><h2>{{ $screenConfig['title'] }} workflow</h2><p>Workflow and calendar records are loaded from the school database.</p></div></div><div class="operations-empty"><strong>No records available</strong><span>There is no live data for this screen yet.</span></div></section>
        @elseif ($module === 'settings' && $screen === 'users')
            <section class="module-card operations-form-card" id="create-school-user">
    <div class="module-card__heading"><div><h2>Create staff login</h2><p>Each staff member gets an individual login scoped to {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.users.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Full name</span><input name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Email address</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Role</span><select name="role" required><option value="">Select a role</option>@foreach($staffRoles as $role => $label)<option value="{{ $role }}" @selected(old('role') === $role)>{{ $label }}</option>@endforeach</select>@error('role')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Initial password</span><input type="password" name="password" required autocomplete="new-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Confirm password</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        </div>
        <div class="operations-form-footer"><span>Use at least 10 characters with letters and numbers. Share the password securely.</span><button class="ui-button ui-button--primary" type="submit">Create login</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>School accounts</h2><p>Only accounts belonging to {{ $school->name }} are shown here.</p></div><span class="operations-report-count">{{ $rowsTotal }} users</span></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last sign-in</th><th>Status</th><th>Access</th></tr></thead><tbody>
        @forelse($rows as $row)
            <tr><td>{{ $row['name'] }}</td><td>{{ $row['detail'] }}</td><td>{{ $row['owner'] }}</td><td>{{ $row['updated'] }}</td><td>{{ $row['status'] }}</td><td>
                @if($row['can_disable'])
                    <form method="POST" action="{{ route('school-admin.users.status', ['user' => $row['id']]) }}" class="operations-row-actions">
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $row['status'] === 'Disabled' ? 1 : 0 }}">
                        <button class="operations-row-button" type="submit">{{ $row['status'] === 'Disabled' ? 'Enable login' : 'Disable login' }}</button>
                    </form>
                @else
                    <span>Current account</span>
                @endif
                @if(($canAssignRoles ?? false) && isset($roles) && $roles->isNotEmpty())
                    <form method="POST" action="{{ route('school-admin.users.roles', ['user' => $row['id']]) }}" class="operations-row-actions">
                        @csrf @method('PUT')
                        <select name="roles[]" aria-label="Role for {{ $row['name'] }}">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected(in_array((int) $role->id, $row['role_ids'] ?? [], true) || $role->slug === ($row['role_slug'] ?? null))>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <button class="operations-row-button" type="submit">Save role</button>
                    </form>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No staff logins yet</strong><span>Create individual accounts above. They can sign in with their own email and password.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="operations-pagination">{{ $rows->links() }}</div>
    @endif
</section>

        @else
            <section class="module-card operations-list-card" data-operations-list>
                <div class="operations-toolbar"><label class="operations-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input type="search" placeholder="Search {{ strtolower($screenConfig['title']) }}" data-operations-search aria-label="Search {{ $screenConfig['title'] }}"><kbd>/</kbd></label><div class="operations-toolbar-actions"><select data-operations-status aria-label="Filter by status"><option value="">All statuses</option>@foreach($rowStatusOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select><button class="ui-button ui-button--outline" type="button" data-operations-filter aria-expanded="false">Filters</button><button class="ui-button ui-button--quiet" type="button" data-operations-reset hidden>Clear</button><button class="ui-button ui-button--outline" type="button" data-operations-export><svg class="icon icon-sm"><use href="#icon-download"/></svg>Export</button><button class="ui-button ui-button--outline" type="button" data-operations-columns aria-expanded="false"><svg class="icon icon-sm"><use href="#icon-settings"/></svg>Columns</button></div></div>
                <div class="operations-list-meta"><strong><span data-operations-count>{{ count($rows) }}</span> records</strong><span>Live school data Â· filters and exports respect this view</span><span data-operations-selection>0 selected</span></div>
                <div class="operations-table-wrap"><table class="data-table operations-table" data-operations-table><thead><tr><th><input type="checkbox" data-operations-select-all aria-label="Select all records"></th>@foreach ($columns as $column)<th data-operations-column="{{ $column['key'] }}">{{ $column['label'] }}</th>@endforeach<th>Actions</th></tr></thead><tbody>@forelse ($rows as $row)<tr data-operations-row data-record-detail="{{ \Illuminate\Support\Js::from($row) }}" data-search="{{ strtolower(implode(' ', array_map(fn ($value) => (string) $value, $row))) }}" data-status="{{ strtolower($row['status'] ?? '') }}"><td><input type="checkbox" data-operations-select aria-label="Select record"></td>@foreach ($columns as $column)<td data-operations-column="{{ $column['key'] }}">{{ $row[$column['key']] ?? 'â€”' }}</td>@endforeach<td>@if($module === 'hr' && $screen === 'employee-list' && !empty($row['id']))@if($row['can_disable'] ?? false)<form method="POST" action="{{ route('school-admin.users.status', ['user' => $row['id']]) }}" class="operations-row-actions">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $row['status'] === 'Disabled' ? 1 : 0 }}"><button class="operations-row-button" type="submit">{{ $row['status'] === 'Disabled' ? 'Enable login' : 'Disable login' }}</button></form>@else<span class="operations-row-button">Current account</span>@endif @else<div class="operations-row-actions"><button class="operations-row-button" type="button" data-operations-view>View</button></div>@endif</td></tr> @empty <tr><td colspan="{{ count($columns) + 2 }}">No records found.</td></tr> @endforelse</tbody></table><div class="operations-empty" data-operations-empty @if(count($rows)) hidden @endif><strong>No records found</strong><span>Live records will appear here after data is added.</span></div></div>
                <div class="operations-list-footer"><span>Showing <strong data-operations-footer-count>{{ count($rows) }}</strong> of {{ count($rows) }} records</span><div><label class="operations-page-size">Rows <select data-operations-page-size aria-label="Rows per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label><button class="operations-page-button" type="button" data-operations-prev disabled aria-label="Previous page">â€¹</button><button class="operations-page-button is-current" type="button" data-operations-page>1</button><button class="operations-page-button" type="button" data-operations-next disabled aria-label="Next page">â€º</button></div></div>
            </section>
        @endif
    </div>
</div>
@endswitch
                   <div>
                        <span class="rd-dialog__eyebrow" data-record-eyebrow>Record</span>
                        <h2 id="operations-record-dialog-title" data-record-title>Record details</h2>
                    </div>
                    <button type="button" class="rd-dialog__close" data-record-close aria-label="Close record details"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
                </div>
                <dl class="rd-detail-rows" data-record-rows></dl>
                <div class="rd-dialog__actions">
                    <button type="button" class="ui-button ui-button--outline" data-record-close>Close</button>
                </div>
            </div>
        </dialog>
        
<script>
    (() => {
        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        document.querySelectorAll('[data-operations-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.operationsToast)));
        document.querySelector('[data-operations-print]')?.addEventListener('click', () => window.print());

        const recordForm = document.querySelector('[data-operations-form]');
        document.querySelector('[data-operations-scroll-form]')?.addEventListener('click', () => {
            recordForm?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            recordForm?.querySelector('input, select, textarea')?.focus();
        });
        document.querySelectorAll('[data-operations-action]').forEach((button) => button.addEventListener('click', () => {
            const form = document.querySelector('[data-operations-form]');
            if (form) {
                form.scrollIntoView({ behavior: 'smooth', block: 'center' });
                form.querySelector('input, select, textarea')?.focus();
                return;
            }
            const list = document.querySelector('[data-operations-list]');
            list?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            (document.querySelector('[data-operations-search]') || list)?.focus?.();
        }));

        document.querySelectorAll('[data-operations-draft]').forEach((button) => button.addEventListener('click', () => {
            if (!recordForm?.reportValidity()) return;
            const key = `edunexa-operation-draft:${window.location.pathname}`;
            try {
                sessionStorage.setItem(key, JSON.stringify(Object.fromEntries(new FormData(recordForm))));
                toast('Draft saved in this browser.');
            } catch {
                toast('Draft could not be saved in this browser.');
            }
        }));

        const list = document.querySelector('[data-operations-list]');
        const rows = [...document.querySelectorAll('[data-operations-row]')];
        const search = document.querySelector('[data-operations-search]');
        const status = document.querySelector('[data-operations-status]');
        const count = document.querySelector('[data-operations-count]');
        const footerCount = document.querySelector('[data-operations-footer-count]');
        const empty = document.querySelector('[data-operations-empty]');
        const selection = document.querySelector('[data-operations-selection]');
        const bulk = document.querySelector('[data-operations-bulk]');
        const selectAll = document.querySelector('[data-operations-select-all]');
        const rowChecks = [...document.querySelectorAll('[data-operations-select]')];
        const pageSize = document.querySelector('[data-operations-page-size]');
        const previousPage = document.querySelector('[data-operations-prev]');
        const nextPage = document.querySelector('[data-operations-next]');
        const pageButton = document.querySelector('[data-operations-page]');
        const reset = document.querySelector('[data-operations-reset]');
        const bulkForm = document.querySelector('[data-operations-bulk-form]');
        const bulkIds = document.querySelector('[data-operations-bulk-ids]');
        const bulkAction = document.querySelector('[data-operations-bulk-action]');
        const bulkStatus = document.querySelector('[data-operations-bulk-status]');
        let currentPage = 1;
        let filteredRows = rows;

        if (status) {
            const knownStatuses = new Set([...status.options].map((option) => option.value));
            [...new Set(rows.map((row) => row.dataset.status).filter(Boolean))].forEach((value) => {
                if (knownStatuses.has(value)) return;
                const option = document.createElement('option');
                option.value = value;
                option.textContent = value.replaceAll('-', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
                status.append(option);
            });
        }

        const updateSelection = () => {
            const selected = rowChecks.filter((checkbox) => checkbox.checked).length;
            if (selection) selection.textContent = `${selected} selected`;
            if (bulk) bulk.disabled = selected === 0;
            const visibleChecks = rowChecks.filter((checkbox) => !checkbox.closest('[data-operations-row]')?.hidden);
            if (selectAll) selectAll.checked = visibleChecks.length > 0 && visibleChecks.every((checkbox) => checkbox.checked);
        };

        const renderPage = () => {
            const limit = Number(pageSize?.value || 10);
            const totalPages = Math.max(1, Math.ceil(filteredRows.length / limit));
            currentPage = Math.min(currentPage, totalPages);
            const first = (currentPage - 1) * limit;
            const pageRows = new Set(filteredRows.slice(first, first + limit));
            rows.forEach((row) => { row.hidden = !pageRows.has(row); });
            if (count) count.textContent = filteredRows.length;
            if (footerCount) footerCount.textContent = pageRows.size;
            if (empty) empty.hidden = filteredRows.length !== 0;
            if (previousPage) previousPage.disabled = currentPage === 1;
            if (nextPage) nextPage.disabled = currentPage >= totalPages;
            if (pageButton) pageButton.textContent = currentPage;
            updateSelection();
        };

        const filterRows = () => {
            const query = search?.value.toLowerCase().trim() || '';
            const selectedStatus = status?.value.toLowerCase().trim() || '';
            filteredRows = rows.filter((row) => (!query || row.dataset.search.includes(query)) && (!selectedStatus || row.dataset.status === selectedStatus));
            currentPage = 1;
            if (reset) reset.hidden = !query && !selectedStatus;
            renderPage();
        };
        search?.addEventListener('input', filterRows);
        status?.addEventListener('change', filterRows);
        pageSize?.addEventListener('change', () => { currentPage = 1; renderPage(); });
        previousPage?.addEventListener('click', () => { currentPage -= 1; renderPage(); });
        nextPage?.addEventListener('click', () => { currentPage += 1; renderPage(); });
        reset?.addEventListener('click', () => { if (search) search.value = ''; if (status) status.value = ''; filterRows(); });
        selectAll?.addEventListener('change', () => {
            rowChecks.filter((checkbox) => !checkbox.closest('[data-operations-row]')?.hidden).forEach((checkbox) => { checkbox.checked = selectAll.checked; });
            updateSelection();
        });
        rowChecks.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
        bulk?.addEventListener('click', () => {
            if (!bulkForm) {
                toast(`${rowChecks.filter((checkbox) => checkbox.checked).length} records selected.`);
                return;
            }
            bulkForm.hidden = !bulkForm.hidden;
            if (!bulkForm.hidden) bulkForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
        bulkAction?.addEventListener('change', () => { if (bulkStatus) bulkStatus.hidden = bulkAction.value === 'delete'; });
        bulkForm?.addEventListener('submit', async (event) => {
            const selected = rowChecks.filter((checkbox) => checkbox.checked).map((checkbox) => checkbox.value);
            if (!selected.length) {
                event.preventDefault();
                toast('Select at least one record first.');
                return;
            }
            if (bulkIds) {
                bulkIds.replaceChildren(...selected.map((id) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = id;
                    return input;
                }));
            }
            if (bulkAction?.value === 'delete' && bulkForm.dataset.confirmed !== 'true') {
                event.preventDefault();
                const confirmed = await window.EdunexaUI.confirm({ heading: `Delete ${selected.length} selected records?`, message: 'This action cannot be undone.', action: 'Delete records', danger: true });
                if (confirmed) {
                    bulkForm.dataset.confirmed = 'true';
                    bulkForm.requestSubmit();
                }
            }
        });
        list?.querySelector('[data-operations-filter]')?.addEventListener('click', (event) => {
            const button = event.currentTarget;
            const expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', String(!expanded));
            status?.focus();
        });
        list?.querySelector('[data-operations-import]')?.addEventListener('change', (event) => {
            const file = event.target.files?.[0];
            if (!file) return;
            const formData = new FormData();
            formData.append('file', file);
            fetch(list.dataset.operationsImportUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '', Accept: 'application/json' },
                body: formData,
            }).then(async (response) => {
                if (response.ok) {
                    window.location.reload();
                    return;
                }
                const result = await response.json().catch(() => ({}));
                throw new Error(Object.values(result.errors ?? {}).flat().join(' ') || result.message || 'Import failed.');
            }).catch((error) => toast(error.message, 'error')).finally(() => { event.target.value = ''; });
        });
        document.querySelector('[data-operations-export]')?.addEventListener('click', () => {
            if (!filteredRows.length) { toast('There are no records to export.'); return; }
            const headers = [...list.querySelectorAll('thead th[data-operations-column]')].map((cell) => cell.textContent.trim());
            const values = filteredRows.map((row) => [...row.querySelectorAll('td[data-operations-column]')].map((cell) => cell.textContent.trim()));
            const csv = [headers, ...values].map((line) => line.map((value) => `"${value.replaceAll('"', '""')}"`).join(',')).join('\n');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
            link.download = 'school-records.csv';
            link.click();
            URL.revokeObjectURL(link.href);
        });
        list?.querySelector('[data-operations-columns]')?.addEventListener('click', (event) => {
            const button = event.currentTarget;
            const hidden = list.querySelector('[data-operations-column]')?.classList.toggle('is-column-hidden');
            list.querySelectorAll('[data-operations-column]').forEach((cell) => cell.classList.toggle('is-column-hidden', hidden));
            button.setAttribute('aria-expanded', String(!hidden));
        });
        const recordDialog = document.getElementById('operations-record-dialog');
        const openRecord = (row) => {
            if (!row) return;
            let record = {};
            try { record = JSON.parse(row.dataset.recordDetail || '{}'); } catch { record = {}; }
            const headers = [...(row.closest('table')?.querySelectorAll('thead th[data-operations-column]') || [])]
                .map((cell) => ({ key: cell.dataset.operationsColumn, label: cell.textContent.trim() }))
                .filter((column) => column.key in record);
            const extraKeys = Object.keys(record).filter((key) => !headers.some((column) => column.key === key) && !['id', 'raw_status', 'can_disable', 'role_ids', 'role_slug'].includes(key));
            const rows = [
                ...headers.map((column) => ({ label: column.label, value: String(record[column.key] ?? 'â€”') })),
                ...extraKeys.map((key) => ({ label: key.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()), value: String(record[key] ?? 'â€”') })),
            ].filter((entry) => entry.value && entry.value !== 'â€”' || entry.label === 'Status');
            if (recordDialog) {
                recordDialog.querySelector('[data-record-title]').textContent = record.name || 'Record details';
                recordDialog.querySelector('[data-record-eyebrow]').textContent = record.status || 'Record';
                recordDialog.querySelector('[data-record-rows]').replaceChildren(...rows.map((entry) => {
                    const wrap = document.createElement('div');
                    const dt = document.createElement('dt');
                    const dd = document.createElement('dd');
                    dt.textContent = entry.label;
                    dd.textContent = entry.value;
                    wrap.append(dt, dd);
                    return wrap;
                }));
                if (typeof recordDialog.showModal === 'function' && !recordDialog.open) recordDialog.showModal();
                recordDialog.querySelector('[data-record-close]')?.focus();
            } else {
                toast(rows.map((entry) => `${entry.label}: ${entry.value}`).join(' Â· ') || 'No record details available.');
            }
        };
        document.querySelectorAll('[data-operations-view]').forEach((button) => button.addEventListener('click', () => openRecord(button.closest('[data-operations-row]'))));
        document.querySelectorAll('[data-operations-more]').forEach((button) => button.addEventListener('click', () => openRecord(button.closest('[data-operations-row]'))));
        recordDialog?.querySelectorAll('[data-record-close]').forEach((button) => button.addEventListener('click', () => recordDialog.open && recordDialog.close()));
        recordDialog?.addEventListener('click', (event) => { if (event.target === recordDialog) recordDialog.close(); });
        renderPage();

        let dirty = false;
        document.querySelectorAll('[data-unsaved-form] input, [data-unsaved-form] select, [data-unsaved-form] textarea').forEach((field) => field.addEventListener('input', () => { dirty = true; }));
        window.addEventListener('beforeunload', (event) => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
        recordForm?.addEventListener('submit', (event) => {
            if (recordForm.getAttribute('action')) {
                dirty = false;
                return;
            }
            event.preventDefault();
            if (recordForm.reportValidity()) toast('This screen has no persistence endpoint configured yet.');
        });
    })();
</script>

<script>
    (() => {
        const reportRoot = document.querySelector('[data-report-center]');
        const settingsRoot = document.querySelector('[data-settings-center]');
        if (!reportRoot && !settingsRoot) return;

        const toast = (message, type = 'info') => window.EdunexaUI?.toast(message, type);

        const setBusy = (button, busy, label) => {
            if (!button) return;
            if (busy) {
                button.dataset.originalLabel = button.innerHTML;
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.textContent = label;
            } else {
                button.disabled = false;
                button.removeAttribute('aria-busy');
                if (button.dataset.originalLabel) button.innerHTML = button.dataset.originalLabel;
            }
        };

        if (reportRoot) {
            const modal = reportRoot.querySelector('[data-report-modal]');
            const openPreview = () => { if (modal) { modal.hidden = false; document.body.classList.add('is-modal-open'); modal.querySelector('[data-report-close]')?.focus(); } };
            const closePreview = () => { if (modal) { modal.hidden = true; document.body.classList.remove('is-modal-open'); } };
            reportRoot.querySelectorAll('[data-report-preview]').forEach((button) => button.addEventListener('click', openPreview));
            reportRoot.querySelectorAll('[data-report-close]').forEach((button) => button.addEventListener('click', closePreview));
            reportRoot.querySelector('[data-report-print]')?.addEventListener('click', () => window.print());
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && modal && !modal.hidden) closePreview(); });

            reportRoot.querySelectorAll('[data-report-export]').forEach((button) => button.addEventListener('click', () => {
                const format = (button.dataset.reportExport || 'CSV').toUpperCase();
                if (format === 'PDF') {
                    openPreview();
                    window.setTimeout(() => window.print(), 150);
                    return;
                }
                const lines = [...reportRoot.querySelectorAll('table tbody tr')].filter((row) => !row.hidden && row.cells.length > 1).map((row) => [...row.cells].map((cell) => `"${cell.textContent.trim().replaceAll('"', '""')}"`).join(','));
                if (!lines.length) { toast('There are no report rows to export.'); return; }
                const headers = [...reportRoot.querySelectorAll('table thead th')].map((cell) => `"${cell.textContent.trim().replaceAll('"', '""')}"`).join(',');
                const link = document.createElement('a');
                link.href = URL.createObjectURL(new Blob([[headers, ...lines].join('\n')], { type: 'text/csv' }));
                link.download = 'school-report.csv';
                link.click();
                URL.revokeObjectURL(link.href);
            }));

            const filterForm = reportRoot.querySelector('[data-report-filters]');
            const filterCount = reportRoot.querySelector('[data-filter-count]');
            const reportRows = [...reportRoot.querySelectorAll('[data-report-row]')];
            const reportRowCount = reportRoot.querySelector('[data-report-row-count]');
            const reportFooterCount = reportRoot.querySelector('[data-report-footer-count]');
            const reportEmpty = reportRoot.querySelector('[data-report-empty]');
            const updateFilterCount = () => {
                const selected = [...reportRoot.querySelectorAll('[data-report-filter]')].filter((field) => field.value).length;
                if (filterCount) filterCount.textContent = `${selected} filters`;
            };
            filterForm?.addEventListener('submit', (event) => {
                event.preventDefault();
                if (!filterForm.reportValidity()) return;
                updateFilterCount();
                const from = reportRoot.querySelector('[data-report-filter="date_from"]')?.value;
                const to = reportRoot.querySelector('[data-report-filter="date_to"]')?.value;
                const fromTime = from ? new Date(`${from}T00:00:00`).getTime() : null;
                const toTime = to ? new Date(`${to}T23:59:59`).getTime() : null;
                let visible = 0;
                reportRoot.querySelectorAll('table tbody tr').forEach((row) => {
                    if (row.cells.length <= 1) { row.hidden = false; return; }
                    const runTime = Date.parse(row.cells[3]?.textContent.trim().replace(/^(\d{2}) ([A-Za-z]{3}) (\d{4})$/, '$2 $1, $3') || '');
                    const matches = Number.isNaN(runTime) || ((fromTime === null || runTime >= fromTime) && (toTime === null || runTime <= toTime));
                    row.hidden = !matches;
                    if (matches) visible += 1;
                });
                const matchNote = filterForm.closest('section')?.parentElement?.querySelector('.operations-report-table-card .module-card__heading p');
                if (matchNote) matchNote.textContent = `${visible} reports match the current scope.`;
                toast(`Report filtered â€” ${visible} row${visible === 1 ? '' : 's'} shown`);
            });
            reportRoot.querySelectorAll('[data-report-reset]').forEach((button) => button.addEventListener('click', () => {
                filterForm?.reset();
                updateFilterCount();
                reportRows.forEach((row) => { row.hidden = false; });
                if (reportRowCount) reportRowCount.textContent = reportRows.length;
                if (reportFooterCount) reportFooterCount.textContent = reportRows.length;
                if (reportEmpty) reportEmpty.hidden = true;
                toast('Report filters reset');
            }));
            reportRoot.querySelectorAll('[data-report-filter]').forEach((field) => field.addEventListener('change', updateFilterCount));
        }

        if (settingsRoot) {
            let dirty = false;
            const settingsForm = settingsRoot.querySelector('[data-settings-form]');
            const screenFormSelectors = {
                profile: '#school-profile-form',
                branding: 'form[action*="/settings/branding"]',
                branches: 'form[action*="/settings/branches"]',
                academic: 'form[action*="/settings/academic"]',
                general: 'form[action*="/settings/general"]',
                notifications: 'form[action*="/settings/notifications"]',
                security: 'form[action*="/settings/security"]',
            };
            const saveForm = screenFormSelectors[settingsRoot.dataset.settingsScreen]
                ? settingsRoot.querySelector(screenFormSelectors[settingsRoot.dataset.settingsScreen])
                : null;
            const markDirty = () => { dirty = true; };
            settingsRoot.querySelectorAll('[data-unsaved-field], [data-settings-toggle]').forEach((field) => field.addEventListener('change', markDirty));
            settingsRoot.querySelectorAll('[data-unsaved-field]').forEach((field) => field.addEventListener('input', markDirty));
            window.addEventListener('beforeunload', (event) => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
            settingsRoot.querySelector('[data-settings-save]')?.addEventListener('click', (event) => {
                const target = saveForm?.getAttribute('action')
                    ? saveForm
                    : settingsRoot.querySelector('form[method="POST"][action]');
                if (target) {
                    target.requestSubmit();
                    return;
                }
                toast('Nothing to save on this screen.');
            });
            settingsRoot.querySelectorAll('[data-settings-toast]').forEach((button) => button.addEventListener('click', () => toast(button.dataset.settingsToast)));
        }
    })();
</script>
@endsection

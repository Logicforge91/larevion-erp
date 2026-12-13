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
        <tr><td>{{ ucfirst(str_replace('_', ' ', $hrSelectedEmployee->role)) }}</td><td>{{ $hrSelectedEmployee->department?->name ?: '—' }}</td><td>{{ $hrSelectedEmployee->designation?->name ?: $hrSelectedEmployee->teacherProfile?->designation ?: '—' }}</td><td>{{ $hrSelectedEmployee->is_active ? 'Active' : 'Disabled' }}</td><td>{{ $hrSelectedEmployee->certifications->count() }}</td><td>{{ $hrSelectedEmployee->leaveApplications->count() }}</td></tr>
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
                <td>{{ $certification->issuer ?: '—' }}</td>
                <td>{{ $certification->issued_on?->format('d M Y') ?: '—' }}</td>
                <td>{{ $certification->expires_on?->format('d M Y') ?: 'No expiry' }}</td>
                <td>{{ $certification->credential_id ?: '—' }}</td>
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
            <label class="operations-field"><span>Job application</span><select name="job_application_id"><option value="">None</option>@foreach($hrJobApplications as $application)<option value="{{ $application->id }}" @selected((string) old('job_application_id') === (string) $application->id)>{{ $application->candidate_name }} — {{ $application->jobOpening?->title }}</option>@endforeach</select></label>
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
                <td><strong>{{ $onboarding->user?->name ?: 'Employee' }}</strong><small>Starts {{ $onboarding->start_date?->format('d M Y') ?: '—' }}</small></td>
                <td>{{ $onboarding->mentor?->name ?: '—' }}</td>
                <td>{{ $onboarding->completedRequiredTasks() }}/{{ $onboarding->requiredTasksTotal() }} required done · {{ $onboarding->tasks->count() }} tasks</td>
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
                <td><strong>{{ $opening->title }}</strong><small>{{ ucfirst(str_replace('_', ' ', $opening->employment_type)) }}{{ $opening->department ? ' · '.$opening->department->name : '' }}</small></td>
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
                <td>{{ $application->jobOpening?->title ?: '—' }}</td>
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
                <td><strong>{{ $leave->employee?->name ?: 'Employee' }}</strong><small>{{ $leave->employee?->department?->name ?: '—' }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $leave->leave_type)) }}<small>{{ $leave->reason }}</small></td>
                <td>{{ $leave->starts_on?->format('d M Y') }} – {{ $leave->ends_on?->format('d M Y') }}</td>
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

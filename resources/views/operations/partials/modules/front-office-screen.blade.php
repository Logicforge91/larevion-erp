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
                <td>{{ $enquiry->guardian_name ?: '—' }}</td>
                <td>{{ $enquiry->class_name ?: '—' }}</td>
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
                <td><strong>{{ $pass->visitor_name }}</strong><small>{{ $pass->pass_number }}{{ $pass->purpose ? ' · '.$pass->purpose : '' }}</small></td>
                <td>{{ $pass->host?->name ?: ($pass->student?->full_name ?? '—') }}</td>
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
                <td><strong>{{ $appointment->title }}</strong><small>{{ $appointment->requester_name }}{{ $appointment->student ? ' · '.$appointment->student->full_name : '' }}</small></td>
                <td>{{ $appointment->host?->name ?: '—' }}</td>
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
                <td><strong>{{ $complaint->subject }}</strong><small>{{ $complaint->complaint_number }} · {{ $complaint->complainant_name }}</small></td>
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
                <td><strong>{{ $record->subject }}</strong><small>{{ $record->reference_number }} · {{ ucfirst($record->direction) }} · {{ ucfirst($record->channel) }}</small></td>
                <td>{{ $record->correspondent_name }}</td>
                <td>{{ $record->correspondent_date?->format('d M Y') ?: '—' }}</td>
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
                <td>{{ $request->authorized_person_name }}{{ $request->relationship ? ' · '.$request->relationship : '' }}</td>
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

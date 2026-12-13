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
                <td><strong>{{ $record->student?->full_name }}</strong><small>{{ $record->student?->class_name }} · {{ $record->student?->section }}</small></td>
                <td>{{ $record->created_at?->format('d M Y') }}<small>{{ $record->recorder?->name ?: '—' }}</small></td>
                <td>{{ $record->conditions ?: '—' }}<small>Allergies: {{ $record->allergies ?: '—' }}</small></td>
                <td>{{ $record->medications ?: '—' }}<small>{{ $record->emergency_notes ? 'Emergency note on file' : '' }}</small></td>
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
                <td>{{ $visit->visited_at?->format('d M Y H:i') }}<small>{{ $visit->attendingUser?->name ?: ($visit->recorder?->name ?: '—') }}</small></td>
                <td>{{ $visit->diagnosis ?: '—' }}<small>{{ $visit->treatment ?: '' }}</small></td>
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
            <label class="operations-field"><span>Relationship</span><input name="relationship" value="{{ old('relationship') }}" maxlength="60" placeholder="Parent, guardian…"></label>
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
                <td><strong>{{ $contact->name }}</strong><small>{{ $contact->relationship ?: '—' }}{{ $contact->is_primary ? ' · Primary' : '' }}</small></td>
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
                <td><strong>{{ $incident->student?->full_name ?? $incident->user?->name }}</strong><small>{{ $incident->subject_type === 'user' ? 'Staff' : 'Student' }} · {{ ucfirst($incident->severity) }}</small></td>
                <td>{{ $incident->incident_at?->format('d M Y H:i') }}<small>{{ $incident->location ?: '—' }} · {{ \Illuminate\Support\Str::limit($incident->description, 80) }}</small></td>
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

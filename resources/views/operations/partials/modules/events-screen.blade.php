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
                <td>{{ $holiday->starts_on?->format('d M Y') }} – {{ $holiday->ends_on?->format('d M Y') }}</td>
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
                <td>{{ $event->location ?: '—' }}</td>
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
                <td><strong>{{ $event->title }}</strong><small>{{ ucfirst($event->category) }}{{ $event->location ? ' · '.$event->location : '' }}</small></td>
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
                <td>{{ $participant->event?->title ?: '—' }}</td>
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
                <td>{{ $participant->event?->title ?: '—' }}</td>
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

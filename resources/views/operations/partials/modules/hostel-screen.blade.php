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
                <td><strong>{{ $hostel->name }}</strong><small>{{ ucfirst($hostel->type) }}{{ $hostel->location ? ' · '.$hostel->location : '' }}</small></td>
                <td>{{ $hostel->warden?->name ?: '—' }}</td>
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
            <label class="operations-field"><span>Room type</span><input name="room_type" value="{{ old('room_type') }}" maxlength="40" placeholder="Single, double, dormitory…"></label>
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
                <td><strong>{{ $room->hostel?->name }} · {{ $room->room_number }}</strong><small>{{ trim(($room->floor ? 'Floor '.$room->floor : '').($room->room_type ? ' · '.ucfirst($room->room_type) : '')) }}</small></td>
                <td>{{ $room->capacity }} beds<small>{{ $room->active_allocations_count ?? 0 }} occupied · {{ max(0, $room->capacity - ($room->active_allocations_count ?? 0)) }} available</small></td>
                <td>{{ $activeAllocations->where('hostel_room_id', $room->id)->map(fn ($a) => trim(($a->student?->full_name ?: 'Student').($a->bed_label ? ' (Bed '.$a->bed_label.')' : '')))->implode(', ') ?: '—' }}</td>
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
    <div class="module-card__heading"><div><h2>Bed availability</h2><p>Live occupancy per room for {{ $school->name }}. Capacity {{ $hostelRooms->sum('capacity') }} beds · {{ $activeAllocations->count() }} occupied · {{ max(0, $hostelRooms->sum('capacity') - $activeAllocations->count()) }} available.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Room</th><th>Capacity</th><th>Occupied</th><th>Available</th><th>Occupancy</th><th>Status</th></tr></thead><tbody>
        @forelse($hostelRooms as $room)
            @php($occupied = $room->active_allocations_count ?? $activeAllocations->where('hostel_room_id', $room->id)->count())
            <tr>
                <td><strong>{{ $room->hostel?->name }} · {{ $room->room_number }}</strong></td>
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
            <label class="operations-field"><span>Room</span><select name="hostel_room_id" required><option value="">Select room</option>@foreach($hostelRooms->where('status', 'active') as $room)<option value="{{ $room->id }}" @selected((string) old('hostel_room_id') === (string) $room->id)>{{ $room->hostel?->name }} · Room {{ $room->room_number }} ({{ max(0, $room->capacity - ($room->active_allocations_count ?? 0)) }} beds free)</option>@endforeach</select></label>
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
                <td><strong>{{ $allocation->student?->full_name ?: '—' }}</strong><small>{{ $allocation->student?->admission_number }}</small></td>
                <td>{{ $allocation->hostel?->name }} · Room {{ $allocation->room?->room_number }}{{ $allocation->bed_label ? ' · Bed '.$allocation->bed_label : '' }}</td>
                <td>{{ $allocation->allocated_on?->format('d M Y') }}{{ $allocation->checked_out_on ? ' → '.$allocation->checked_out_on->format('d M Y') : '' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $allocation->status)) }}</td>
                <td>
                    @if($allocation->status === \App\Models\HostelAllocation::STATUS_ACTIVE)
                        <form method="POST" action="{{ route('school-admin.hostel.allocations.transfer', ['allocation' => $allocation->id]) }}" class="operations-row-actions">@csrf
                            <select name="hostel_room_id" required><option value="">Transfer to…</option>@foreach($hostelRooms->where('status', 'active') as $room)<option value="{{ $room->id }}">{{ $room->hostel?->name }} · Room {{ $room->room_number }}</option>@endforeach</select>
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
                <td><strong>{{ $leaveRequest->student?->full_name ?: '—' }}</strong></td>
                <td>{{ ucfirst($leaveRequest->request_type) }}<small>{{ $leaveRequest->starts_on?->format('d M Y') }} → {{ $leaveRequest->ends_on?->format('d M Y') }}</small></td>
                <td>{{ $leaveRequest->reason }}<small>{{ trim(($leaveRequest->guardian_name ?: '').($leaveRequest->guardian_contact ? ' · '.$leaveRequest->guardian_contact : '')) }}</small></td>
                <td>{{ ucfirst($leaveRequest->status) }}{{ $leaveRequest->review_notes ? ' · '.$leaveRequest->review_notes : '' }}</td>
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
            <label class="operations-field"><span>Resident</span><select name="hostel_allocation_id" required><option value="">Select resident</option>@foreach($activeAllocations as $allocation)<option value="{{ $allocation->id }}">{{ $allocation->student?->full_name }} — {{ $allocation->hostel?->name }} Room {{ $allocation->room?->room_number }}</option>@endforeach</select></label>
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
                <td><strong>{{ $record->student?->full_name ?: '—' }}</strong></td>
                <td>{{ $record->hostel?->name ?: '—' }}</td>
                <td>{{ $record->attendance_date?->format('d M Y') }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $record->status)) }}</td>
                <td>{{ trim(($record->in_time ?: '—').' / '.($record->out_time ?: '—')) }}</td>
                <td>{{ $record->marker?->name ?: '—' }}</td>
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
                <td><strong>{{ $menu->menu_date?->format('d M Y') }}</strong><small>{{ ucfirst($menu->meal_type) }}{{ $menu->title ? ' · '.$menu->title : '' }}</small></td>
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
                <td><strong>{{ $complaint->title }}</strong><small>{{ ucfirst($complaint->category) }} · {{ $complaint->hostel?->name ?: 'Hostel' }}{{ $complaint->student?->full_name ? ' · '.$complaint->student->full_name : '' }} · {{ \Illuminate\Support\Str::limit($complaint->description, 80) }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $complaint->status)) }}</td>
                <td>{{ $complaint->resolution ?: '—' }}<small>{{ $complaint->resolved_at?->format('d M Y') }} {{ $complaint->resolver?->name }}</small></td>
                <td>
                    @if(in_array($complaint->status, ['open', 'in_progress'], true))
                        <form method="POST" action="{{ route('school-admin.hostel.complaints.resolve', ['complaint' => $complaint->id]) }}" class="operations-row-actions">@csrf<textarea name="resolution" rows="1" maxlength="5000" placeholder="Resolution…" required></textarea><button class="operations-row-button" type="submit">Resolve</button></form>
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

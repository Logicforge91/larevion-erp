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
                <td>{{ ucfirst($vehicle->type) }}</td><td>{{ $vehicle->capacity ?: '—' }}</td>
                <td>{{ $vehicle->insurance_expiry?->format('d M Y') ?: '—' }}{{ $vehicle->insuranceExpiringSoon() ? ' (expiring)' : '' }}</td>
                <td>{{ $vehicle->fitness_expiry?->format('d M Y') ?: '—' }}{{ $vehicle->fitnessExpiringSoon() ? ' (expiring)' : '' }}</td>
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
                <td><strong>{{ $driver->name }}</strong></td><td>{{ $driver->phone ?: '—' }}</td><td>{{ $driver->license_number ?: '—' }}</td>
                <td>{{ $driver->license_expiry?->format('d M Y') ?: '—' }}{{ $driver->licenseExpired() ? ' (expired)' : ($driver->licenseExpiringSoon() ? ' (expiring)' : '') }}</td>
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
                <td><strong>{{ $route->name }}</strong><small>{{ $route->code }} · {{ $route->start_point }} → {{ $route->end_point }}</small></td>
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
                <td>{{ $stop->sequence }}</td><td><strong>{{ $stop->name }}</strong></td><td>{{ $stop->transportRoute?->name ?: '—' }}</td>
                <td>{{ $stop->pickup_time ?: '—' }}</td><td>{{ $stop->drop_time ?: '—' }}</td>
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
            <label class="operations-field"><span>Stop (optional)</span><select name="route_stop_id"><option value="">No specific stop</option>@foreach($transportStops as $stop)<option value="{{ $stop->id }}" @selected((string) old('route_stop_id') === (string) $stop->id)>{{ $stop->transportRoute?->name }} — {{ $stop->name }}</option>@endforeach</select></label>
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
                <td><strong>{{ $allocation->student?->full_name ?: '—' }}</strong><small>{{ $allocation->student?->class_name }}</small></td>
                <td>{{ $allocation->transportRoute?->name ?: '—' }}</td><td>{{ $allocation->routeStop?->name ?: '—' }}</td>
                <td>{{ ucfirst($allocation->status) }}</td><td>{{ $allocation->starts_on?->format('d M Y') ?: '—' }}</td>
                <td>
                    @if($allocation->status === \App\Models\StudentTransportAllocation::STATUS_ACTIVE)
                        <form method="POST" action="{{ route('school-admin.transport.allocations.cancel', ['allocation' => $allocation->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @else
                        <span>—</span>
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
                <td>{{ $record->vehicle?->registration_number ?: '—' }}</td><td>{{ ucfirst($record->type) }}</td>
                <td>{{ $record->serviced_on?->format('d M Y') ?: '—' }}</td><td>{{ $record->next_due_on?->format('d M Y') ?: '—' }}</td>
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

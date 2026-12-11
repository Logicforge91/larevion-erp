<section class="module-card operations-form-card" id="create-school-user">
    <div class="module-card__heading"><div><h2>Create staff login</h2><p>Each staff member gets an individual login scoped to {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.users.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Full name</span><input name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Email address</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Role</span><select name="role" required><option value="">Select a role</option>@foreach(['teacher' => 'Teacher', 'principal' => 'Principal', 'accountant' => 'Accountant', 'hr' => 'HR'] as $role => $label)<option value="{{ $role }}" @selected(old('role') === $role)>{{ $label }}</option>@endforeach</select>@error('role')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Initial password</span><input type="password" name="password" required autocomplete="new-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="operations-field"><span>Confirm password</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        </div>
        <div class="operations-form-footer"><span>Use at least 10 characters with letters and numbers. Share the password securely.</span><button class="ui-button ui-button--primary" type="submit">Create login</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>School accounts</h2><p>Only accounts belonging to {{ $school->name }} are shown here.</p></div><span class="operations-report-count">{{ count($rows) }} users</span></div>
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
</section>

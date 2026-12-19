@extends('layouts.edunexa')

@section('title')
{{ $user->name }} · Users
@endsection

@section('module-class')
erp-2026 school-admin-portal operations-module operations-module--settings
@endsection

@section('content')
<div id="main-content" class="content operations-content operations-content--settings">
    <div class="operations-page operations-settings-center">
        <div class="operations-breadcrumbs">
            <a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">School Admin</a>
            <span>/</span>
            <a href="{{ route('school-admin.users.index') }}">Settings · Users</a>
            <span>/</span>
            <strong>{{ $user->name }}</strong>
        </div>

        @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<x-ui.error-summary class="vendor-error-notice" />@endif

        <section class="operations-page-heading">
            <div>
                <span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-users" /></svg>User record</span>
                <h1>{{ $user->name }}</h1>
                <p>View and manage this account within {{ $school->name }}.</p>
            </div>
            <div class="heading-actions">
                <a class="ui-button ui-button--outline" href="{{ route('school-admin.users.index') }}">Back to users</a>
            </div>
        </section>

        <section class="operations-detail-layout">
            <article class="module-card operations-detail-card">
                <div class="operations-profile-header">
                    <span class="operations-profile-avatar">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                    <div>
                        <span class="operations-eyebrow">{{ $user->is_active ? 'Active account' : 'Disabled account' }}</span>
                        <h2>{{ $user->name }}</h2>
                        <p>{{ $user->email }}</p>
                    </div>
                </div>
                <div class="operations-detail-grid">
                    <div><span>Email</span><strong>{{ $user->email }}</strong></div>
                    <div><span>Role</span><strong>{{ ucfirst(str_replace('_', ' ', $user->role)) }}</strong></div>
                    <div><span>Status</span><strong>{{ $user->is_active ? 'Active' : 'Disabled' }}</strong></div>
                    <div><span>Department</span><strong>{{ $user->department?->name ?: '—' }}</strong></div>
                    <div><span>Designation</span><strong>{{ $user->designation?->name ?: '—' }}</strong></div>
                    <div><span>Last sign-in</span><strong>{{ $user->last_login_at?->format('d M Y H:i') ?: 'Never' }}</strong></div>
                    <div><span>Created</span><strong>{{ $user->created_at?->format('d M Y') ?: '—' }}</strong></div>
                </div>
            </article>

            <article class="module-card operations-form-card">
                <div class="module-card__heading">
                    <div>
                        <span class="operations-eyebrow">Account access</span>
                        <h2>Manage user</h2>
                        <p>Changes apply only to this school workspace.</p>
                    </div>
                </div>
                @if ($canManageStatus)
                    <form method="POST" action="{{ route('school-admin.users.status', ['user' => $user->id]) }}" class="operations-form">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                        <div class="operations-form-footer">
                            <span>{{ $user->is_active ? 'Disable this login until it is re-enabled.' : 'Allow this user to sign in again.' }}</span>
                            <button class="operations-row-button{{ $user->is_active ? ' operations-row-button--danger' : '' }}" type="submit">{{ $user->is_active ? 'Disable login' : 'Enable login' }}</button>
                        </div>
                    </form>
                @endif
                @if ($canAssignRoles && $roles->isNotEmpty())
                    <form method="POST" action="{{ route('school-admin.users.roles', ['user' => $user->id]) }}" class="operations-form">
                        @csrf
                        @method('PUT')
                        <label class="operations-field"><span>Workspace role</span><select name="roles[]" required>@foreach($roles as $role)<option value="{{ $role->id }}" @selected($role->slug === $user->role)>{{ $role->name }}</option>@endforeach</select></label>
                        <div class="operations-form-footer"><span>Assign the role that controls this account's access.</span><button class="ui-button ui-button--primary" type="submit">Save role</button></div>
                    </form>
                @endif
                @if (! $canManageStatus && ! $canAssignRoles)
                    <div class="operations-empty"><strong>View-only access</strong><span>You can view this account, but you do not have permission to change it.</span></div>
                @endif
            </article>
        </section>
    </div>
</div>
@endsection

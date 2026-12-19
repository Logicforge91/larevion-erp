@extends('layouts.edunexa')

@section('title')
{{ $branch->name }} · Branches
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
            <a href="{{ route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'branches']) }}">Settings</a>
            <span>/</span>
            <strong>{{ $branch->name }}</strong>
        </div>

        @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<x-ui.error-summary class="vendor-error-notice" />@endif

        <section class="operations-page-heading">
            <div>
                <span class="operations-eyebrow"><svg class="icon icon-sm"><use href="#icon-branch" /></svg>Branch record</span>
                <h1>{{ $branch->name }}</h1>
                <p>View and update this branch within {{ $school->name }}.</p>
            </div>
            <div class="heading-actions">
                <a class="ui-button ui-button--outline" href="{{ route('school-admin.operations.screen', ['module' => 'settings', 'screen' => 'branches']) }}">Back to branches</a>
            </div>
        </section>

        <section class="operations-detail-layout">
            <article class="module-card operations-detail-card">
                <div class="operations-profile-header">
                    <span class="operations-profile-avatar">{{ strtoupper(substr($branch->name, 0, 2)) }}</span>
                    <div>
                        <span class="operations-eyebrow">{{ $branch->is_active ? 'Active branch' : 'Inactive branch' }}</span>
                        <h2>{{ $branch->name }}</h2>
                        <p>{{ $branch->code }}</p>
                    </div>
                </div>
                <div class="operations-detail-grid">
                    <div><span>Code</span><strong>{{ $branch->code }}</strong></div>
                    <div><span>Status</span><strong>{{ $branch->is_active ? 'Active' : 'Inactive' }}</strong></div>
                    <div><span>Students</span><strong>{{ number_format($branch->students_count) }}</strong></div>
                    <div><span>Phone</span><strong>{{ $branch->phone ?: '—' }}</strong></div>
                    <div><span>Address</span><strong>{{ $branch->address ?: '—' }}</strong></div>
                    <div><span>Created</span><strong>{{ $branch->created_at?->format('d M Y') ?: '—' }}</strong></div>
                </div>
            </article>

            <article class="module-card operations-form-card">
                <div class="module-card__heading">
                    <div>
                        <span class="operations-eyebrow">Branch settings</span>
                        <h2>Edit branch</h2>
                        <p>Changes apply only to this school workspace.</p>
                    </div>
                </div>
                <form class="operations-form" method="POST" action="{{ route('school-admin.branches.update', ['branch' => $branch->id]) }}">
                    @csrf
                    @method('PATCH')
                    <div class="operations-field-grid">
                        <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name', $branch->name) }}" maxlength="150" required>@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
                        <label class="operations-field"><span>Code</span><input name="code" value="{{ old('code', $branch->code) }}" maxlength="30" required>@error('code')<small class="field-error">{{ $message }}</small>@enderror</label>
                        <label class="operations-field"><span>Phone</span><input name="phone" value="{{ old('phone', $branch->phone) }}" maxlength="40">@error('phone')<small class="field-error">{{ $message }}</small>@enderror</label>
                        <label class="operations-field"><span>Status</span><select name="is_active" required><option value="1" @selected((string) old('is_active', $branch->is_active ? '1' : '0') === '1')>Active</option><option value="0" @selected((string) old('is_active', $branch->is_active ? '1' : '0') === '0')>Inactive</option></select>@error('is_active')<small class="field-error">{{ $message }}</small>@enderror</label>
                        <label class="operations-field operations-field--wide"><span>Address</span><textarea name="address" rows="3" maxlength="2000">{{ old('address', $branch->address) }}</textarea>@error('address')<small class="field-error">{{ $message }}</small>@enderror</label>
                    </div>
                    <div class="operations-form-footer">
                        <span>Branch code is stored in uppercase.</span>
                        <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('school-admin.branches.destroy', ['branch' => $branch->id]) }}" data-confirm="Delete {{ $branch->name }}? This cannot be undone.">
                    @csrf
                    @method('DELETE')
                    <button class="operations-row-button operations-row-button--danger" type="submit">Delete branch</button>
                </form>
            </article>
        </section>
    </div>
</div>
@endsection

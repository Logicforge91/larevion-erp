<main id="main-content" class="content operations-content operations-content--hr">
    <div class="operations-page">
        <div class="operations-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><a href="{{ route('school-admin.operations.index', ['module' => 'hr']) }}">HR</a><span>/</span><strong>Create employee</strong></div>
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
</main>

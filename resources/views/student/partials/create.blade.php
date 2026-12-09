<main class="content school-admin-content student-content" id="main-content" tabindex="-1">
    <div class="student-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><a href="{{ route('school-admin.students.index') }}">Students</a><span>/</span><strong>Add Student</strong></div>
    <section class="page-heading student-page-heading"><div><div class="eyebrow"><i></i> Student management</div><h1>Add Student</h1><p>Create a learner profile and connect the academic, guardian and account details.</p></div></section>

    @if ($errors->any())
        <div class="vendor-error-notice" role="alert">Please correct the highlighted fields and try again.</div>
    @endif

    <form class="module-card student-create-card" method="POST" action="{{ route('school-admin.students.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="student-create-heading"><div><h2>Student registration</h2><p>Required fields are marked with <strong>*</strong>. Admission numbers are assigned automatically.</p></div><span class="student-config-note"><svg class="icon icon-sm"><use href="#icon-settings"/></svg> School fields</span></div>
        <div class="student-create-grid">
            <label class="student-field"><span>First name <sup>*</sup></span><input name="first_name" type="text" value="{{ old('first_name') }}" placeholder="Enter first name" required @error('first_name') aria-invalid="true" @enderror>@error('first_name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field"><span>Last name <sup>*</sup></span><input name="last_name" type="text" value="{{ old('last_name') }}" placeholder="Enter last name" required @error('last_name') aria-invalid="true" @enderror>@error('last_name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field"><span>Admission number</span><input type="text" value="Assigned after registration" readonly></label>
            <label class="student-field"><span>Date of birth <sup>*</sup></span><input name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" max="{{ today()->toDateString() }}" required @error('date_of_birth') aria-invalid="true" @enderror>@error('date_of_birth')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field"><span>Class</span><select name="class_name"><option value="">No class yet</option>@foreach ($classOptions as $class)<option value="{{ $class }}" @selected(old('class_name') === $class)>{{ $class }}</option>@endforeach</select></label>
            <label class="student-field"><span>Section</span><select name="section"><option value="">No section</option>@foreach ($sectionOptions as $section)<option value="{{ $section }}" @selected(old('section') === $section)>{{ $section }}</option>@endforeach</select></label>
            <label class="student-field"><span>Guardian name <sup>*</sup></span><input name="guardian_name" type="text" value="{{ old('guardian_name') }}" placeholder="Enter guardian name" required @error('guardian_name') aria-invalid="true" @enderror>@error('guardian_name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field"><span>Guardian phone <sup>*</sup></span><input name="guardian_phone" type="tel" value="{{ old('guardian_phone') }}" placeholder="+94 77 123 4567" required @error('guardian_phone') aria-invalid="true" @enderror>@error('guardian_phone')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field"><span>Guardian email</span><input name="guardian_email" type="email" value="{{ old('guardian_email') }}" placeholder="guardian@example.com" @error('guardian_email') aria-invalid="true" @enderror>@error('guardian_email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="student-field student-field--wide"><span>Student photo</span><span class="student-upload"><input name="photo" type="file" accept="image/png,image/jpeg,image/webp"> <svg class="icon"><use href="#icon-upload"/></svg><strong>Upload photo</strong><small>JPG, PNG or WebP · 2 MB max</small></span>@error('photo')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
        <div class="module-form-actions"><span>Student profile · All data is school-scoped</span><a class="ui-button ui-button--quiet" href="{{ route('school-admin.students.index') }}">Cancel</a><button class="ui-button ui-button--primary" type="submit">Save student</button></div>
    </form>
</main>

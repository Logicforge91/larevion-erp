<main class="content school-admin-content examination-content" id="main-content" tabindex="-1" data-examination-workspace data-after-create-url="{{ route('school-admin.examinations.index') }}">
    <div class="exam-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><a href="{{ route('school-admin.examinations.index') }}">Examinations</a><span>/</span><strong>Create examination</strong></div>
    <section class="page-heading examination-page-heading">
        <div><div class="eyebrow"><i></i> Examination setup</div><h1>Create examination</h1><p>Configure the assessment scope, dates and marking workflow.</p></div>
        <div class="heading-actions"><a class="btn btn-quiet" href="{{ route('school-admin.examinations.index') }}">Cancel</a><button class="btn btn-primary" type="submit" form="examination-create-form">Save examination</button></div>
    </section>
    <section class="exam-form-layout">
        <article class="module-card exam-form-card">
            <div class="module-card__heading"><div><h2>Assessment details</h2><p>These values are stored for the current academic workspace.</p></div></div>
            <form class="exam-form" id="examination-create-form" data-examination-form>
                <div class="exam-field exam-field--wide"><label for="exam-name">Exam name <span>*</span></label><input id="exam-name" name="name" type="text" placeholder="Enter examination name" maxlength="150" required></div>
                <div class="exam-field"><label for="exam-year">Academic year <span>*</span></label><select id="exam-year" name="academic_year_id" required><option value="">Select academic year</option>@foreach($academicYearRecords as $year)<option value="{{ $year['id'] }}" @selected($year['is_current'])>{{ $year['name'] }}@if($year['is_current']) (Current)@endif</option>@endforeach</select></div>
                <div class="exam-field"><label for="exam-start">Start date <span>*</span></label><input id="exam-start" name="starts_on" type="date" required></div>
                <div class="exam-field"><label for="exam-end">End date <span>*</span></label><input id="exam-end" name="ends_on" type="date" required></div>
                <div class="exam-field exam-field--wide"><label for="exam-classes">Classes <span>*</span></label><select id="exam-classes" name="academic_class_ids[]" multiple size="4" required>@forelse($classRecords as $class)<option value="{{ $class['id'] }}">{{ $class['name'] }}</option>@empty<option disabled>No active classes configured</option>@endforelse</select><small>Select every class that will sit this examination.</small></div>
                <div class="exam-field exam-field--wide"><label for="exam-subjects">Subjects <span>*</span></label><select id="exam-subjects" name="subject_ids[]" multiple size="6" required>@forelse($subjectRecords as $subject)<option value="{{ $subject['id'] }}" data-maximum-marks="{{ $subject['maximum_marks'] }}">{{ $subject['name'] }} ({{ $subject['maximum_marks'] }} marks)</option>@empty<option disabled>No active subjects configured</option>@endforelse</select><small>Each selected subject uses its configured maximum mark.</small></div>
                <div class="exam-form-actions"><button class="btn btn-quiet" type="submit" data-exam-submit-form>Save draft</button><button class="btn btn-primary" type="submit" data-exam-submit-form>Save and continue</button></div>
            </form>
        </article>
    </section>
</main>

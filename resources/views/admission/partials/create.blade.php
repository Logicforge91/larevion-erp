<main class="content school-admin-content admission-content" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><a href="{{ route('school-admin.admissions.index') }}">Admission</a><span>/</span><strong>New application</strong></div>
    <section class="page-heading admission-page-heading"><div><div class="eyebrow"><i></i> Admission registration</div><h1>Create application</h1><p>Complete the application in five steps. You can save a draft and return to it later.</p></div><div class="heading-actions"><span class="admission-config-note"><svg class="icon icon-sm"><use href="#icon-settings"/></svg> School-configured form</span></div></section>

    <form class="module-card admission-form-card" method="POST" action="{{ route('school-admin.admissions.applications.store') }}" enctype="multipart/form-data" data-admission-wizard novalidate>
        @csrf
        @if ($errors->any())
            <div class="vendor-error-notice" role="alert">Please correct the application fields and try again.</div>
        @endif
        <div class="admission-form-card__top"><div><h2>Student personal information</h2><p>Fields marked with <strong>*</strong> are required. Your school can show, hide and require fields from Settings.</p></div><span class="admission-draft-status" data-draft-status>Draft not saved</span></div>
        <div class="admission-stepper" role="tablist" aria-label="Application steps">
            @foreach ($formSections as $index => $section)
                <button class="admission-step {{ $index === 0 ? 'is-current' : '' }}" type="button" role="tab" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" data-admission-step="{{ $index }}"><span>{{ $index + 1 }}</span><strong>{{ $section['label'] }}</strong><small>{{ $section['description'] }}</small></button>
            @endforeach
        </div>

        @foreach ($formSections as $index => $section)
            <section class="admission-form-step {{ $index === 0 ? 'is-active' : '' }}" data-admission-step-panel="{{ $index }}" role="tabpanel" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                <div class="admission-form-heading"><p class="eyebrow">Step {{ $index + 1 }} of {{ count($formSections) }}</p><h2>{{ $section['label'] }} information</h2><p>{{ $section['description'] }}</p></div>
                @if ($section['key'] === 'review')
                    <div class="admission-review-banner"><span class="admission-review-banner__icon"><svg class="icon"><use href="#icon-check"/></svg></span><div><strong>Ready to review</strong><p>Check the details below. You can go back to any step before saving the application.</p></div></div>
                    <div class="admission-review-grid"><div><span>Applicant</span><strong data-review-value="first_name,last_name">Not provided</strong></div><div><span>Preferred class</span><strong data-review-value="class">Not provided</strong></div><div><span>Date of birth</span><strong data-review-value="date_of_birth">Not provided</strong></div><div><span>Guardian</span><strong data-review-value="guardian_name">Not provided</strong></div><div><span>Guardian phone</span><strong data-review-value="guardian_phone">Not provided</strong></div><div><span>Documents</span><strong data-review-files>0 files attached</strong></div></div><label class="admission-consent"><input type="checkbox" required><span>I confirm that the information provided is accurate and the school may verify the submitted documents.</span></label>
                @else
                    <div class="admission-field-grid">
                        @foreach ($section['fields'] as $field)
                            @if ($field['visible'])
                                <label class="admission-field {{ ($field['wide'] ?? false) ? 'admission-field--wide' : '' }} {{ $field['type'] === 'file' ? 'admission-field--file' : '' }}">
                                    <span class="admission-field__label">{{ $field['label'] }} @if ($field['required'])<sup>*</sup>@elseif ($field['optional'] ?? false)<em>(optional)</em>@endif</span>
                                    @if ($field['type'] === 'select')
                                        <select class="admission-field__input" name="{{ $field['name'] }}" {{ $field['required'] ? 'required' : '' }} data-admission-value="{{ $field['name'] }}"><option value="">{{ $field['placeholder'] }}</option>@foreach ($field['options'] as $option)<option>{{ $option }}</option>@endforeach</select>
                                    @elseif ($field['type'] === 'textarea')
                                        <textarea class="admission-field__input" name="{{ $field['name'] }}" rows="4" placeholder="{{ $field['placeholder'] }}" {{ $field['required'] ? 'required' : '' }} data-admission-value="{{ $field['name'] }}"></textarea>
                                    @elseif ($field['type'] === 'file')
                                        <span class="admission-file-drop" data-file-drop><input type="file" name="{{ $field['name'] }}" accept="{{ $field['accept'] }}" {{ $field['required'] ? 'required' : '' }} data-admission-file><span class="admission-file-drop__icon"><svg class="icon"><use href="#icon-upload"/></svg></span><strong>Upload {{ strtolower($field['label']) }}</strong><small>{{ $field['accept'] }} · 5 MB max</small><em data-file-name>Choose file or drag and drop</em></span>
                                    @else
                                        <input class="admission-field__input" type="{{ $field['type'] }}" name="{{ $field['name'] }}" placeholder="{{ $field['placeholder'] ?? '' }}" {{ $field['required'] ? 'required' : '' }} data-admission-value="{{ $field['name'] }}">
                                    @endif
                                </label>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach

        <div class="module-form-actions admission-form-actions"><span data-step-status>Step 1 of {{ count($formSections) }} · Personal information</span><a class="ui-button ui-button--quiet" href="{{ route('school-admin.admissions.index') }}">Cancel</a><button class="ui-button ui-button--outline" type="button" data-step-back disabled>Back</button><button class="ui-button ui-button--outline" type="submit" name="_action" value="draft" data-save-draft>Save draft</button><button class="ui-button ui-button--primary" type="button" data-step-next>Save &amp; continue</button></div>
    </form>
</main>

@php
    $isCreate = session('open_parent_application_create') || $errors->any() || request()->boolean('create');
    $defaultValues = $data['defaults'] ?? [];
    $builtInFields = ['first_name', 'last_name', 'date_of_birth', 'gender', 'blood_group', 'admission_date', 'class', 'class_name', 'guardian_name', 'guardian_phone', 'guardian_email'];
@endphp

<section>
    <div class="portal-breadcrumb"><a href="{{ \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser() }}">Parent Portal</a><i>/</i><strong>Applications</strong></div>
    @if (session('status'))
        <div class="vendor-success-notice" role="status">{{ session('status') }}</div>
    @endif
    <section class="portal-screen-heading">
        <div><span class="portal-eyebrow">{{ $data['school'] }}</span><h1>Class applications</h1><p>{{ $parentScreen['description'] }}</p></div>
        @if (! $isCreate)
            <a class="portal-primary-button" href="{{ route('parent.screen', ['screen' => 'applications', 'create' => 1, 'student_id' => $data['selectedStudentId']]) }}"><svg class="icon icon-sm"><use href="#icon-plus"/></svg>New application</a>
        @endif
    </section>

    @if ($isCreate)
        <section class="portal-panel parent-application-intro">
            <div class="portal-panel-heading"><div><span class="portal-eyebrow">{{ $data['academicYear'] }}</span><h2>Apply for a school place</h2><p>Complete the school-configured form. The admissions team will review your application and every update will appear below.</p></div><a class="portal-outline-button" href="{{ route('parent.screen', ['screen' => 'applications', 'student_id' => $data['selectedStudentId']]) }}">Back to applications</a></div>
            @if (($data['selectedStudent']['name'] ?? 'â€”') !== 'â€”')
                <div class="parent-application-context"><span class="portal-avatar portal-avatar--purple">{{ $data['selectedStudent']['name'] !== 'â€”' ? collect(explode(' ', $data['selectedStudent']['name']))->filter()->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') : 'â€”' }}</span><span><small>Application context</small><strong>{{ $data['selectedStudent']['name'] }}</strong><em>Current record Â· {{ $data['selectedStudent']['class'] }}</em></span></div>
            @endif
        </section>

        <form class="portal-panel portal-form parent-application-form" method="POST" action="{{ route('parent.applications.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="student_id" value="{{ $data['selectedStudentId'] }}">
            @if ($errors->any())
                <div class="vendor-error-notice" role="alert">Please correct the highlighted fields before submitting.</div>
            @endif
            @foreach ($data['formSections'] as $section)
                @if ($section['key'] !== 'review')
                    <fieldset class="parent-application-section">
                        <legend><span class="portal-eyebrow">{{ $section['label'] }}</span><strong>{{ $section['description'] }}</strong></legend>
                        <div class="parent-application-grid">
                            @foreach ($section['fields'] as $field)
                                @if ($field['visible'])
                                    @php
                                        $fieldName = $field['name'];
                                        $errorKey = in_array($fieldName, $builtInFields, true) || $fieldName === 'class' ? ($fieldName === 'class' ? 'class_name' : $fieldName) : 'form_data.'.$fieldName;
                                        $fieldValue = old($fieldName, $defaultValues[$fieldName] ?? '');
                                    @endphp
                                    <label class="parent-application-field {{ ($field['wide'] ?? false) ? 'parent-application-field--wide' : '' }}">
                                        <span>{{ $field['label'] }} @if ($field['required'])<sup>*</sup>@elseif ($field['optional'] ?? false)<em>(optional)</em>@endif</span>
                                        @if ($field['type'] === 'select')
                                            <select name="{{ $fieldName }}" @required($field['required'])>
                                                <option value="">{{ $field['placeholder'] ?? 'Select an option' }}</option>
                                                @foreach ($field['options'] ?? [] as $option)
                                                    <option value="{{ $option }}" @selected((string) $fieldValue === (string) $option)>{{ $option }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($field['type'] === 'textarea')
                                            <textarea name="{{ $fieldName }}" rows="4" placeholder="{{ $field['placeholder'] ?? '' }}" @required($field['required'])>{{ $fieldValue }}</textarea>
                                        @elseif ($field['type'] === 'file')
                                            <input type="file" name="{{ $fieldName }}" accept=".pdf,.jpg,.jpeg,.png" @required($field['required'])>
                                            <small class="parent-application-help">PDF, JPG or PNG Â· 10 MB maximum</small>
                                        @else
                                            <input type="{{ $field['type'] }}" name="{{ $fieldName }}" value="{{ $fieldValue }}" placeholder="{{ $field['placeholder'] ?? '' }}" @required($field['required'])>
                                        @endif
                                        @error($errorKey)<small class="parent-application-error">{{ $message }}</small>@enderror
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    </fieldset>
                @endif
            @endforeach
            <div class="parent-application-actions"><a class="portal-outline-button" href="{{ route('parent.screen', ['screen' => 'applications', 'student_id' => $data['selectedStudentId']]) }}">Cancel</a><button class="portal-primary-button" type="submit">Submit application <svg class="icon icon-sm"><use href="#icon-arrow"/></svg></button></div>
        </form>
    @else
        <section class="portal-panel">
            <div class="portal-panel-heading"><div><span class="portal-eyebrow">Review status</span><h2>Your applications</h2><p>Applications submitted for this parent account and linked student records are shown here.</p></div><span class="portal-count-label">{{ count($data['applications']) }} total</span></div>
            @forelse ($data['applications'] as $application)
                <article class="parent-application-card">
                    <div class="parent-application-card__heading"><span><small>{{ $application['number'] }}</small><strong>{{ $application['name'] }}</strong><em>{{ $application['class'] }} Â· Section {{ $application['section'] }} Â· {{ $application['submittedAt'] }}</em></span><em class="portal-status portal-status--{{ $application['tone'] }}">{{ $application['status'] }}</em></div>
                    <div class="parent-application-timeline">
                        @forelse ($application['timeline'] as $event)
                            <div><span class="parent-application-timeline__marker"><svg class="icon icon-sm"><use href="#icon-check"/></svg></span><span><strong>{{ $event['title'] }}</strong><small>{{ $event['date'] }}</small><p>{{ $event['copy'] }}</p></span></div>
                        @empty
                            <div class="portal-empty-state"><strong>No timeline events</strong><span>Application activity will appear after submission.</span></div>
                        @endforelse
                    </div>
                </article>
            @empty
                <div class="portal-empty-state"><strong>No applications yet</strong><span>Start a new class application to begin the school review process.</span><a class="portal-primary-button" href="{{ route('parent.screen', ['screen' => 'applications', 'create' => 1, 'student_id' => $data['selectedStudentId']]) }}">Start application</a></div>
            @endforelse
        </section>
    @endif
</section>
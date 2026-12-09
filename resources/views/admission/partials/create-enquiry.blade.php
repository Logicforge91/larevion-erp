<main class="content school-admin-content admission-content" id="main-content" tabindex="-1">
    <div class="admission-breadcrumbs"><a href="{{ route('school-admin.dashboard') }}">School Admin</a><span>/</span><a href="{{ route('school-admin.admissions.index') }}">Admission</a><span>/</span><a href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}">Enquiries</a><span>/</span><strong>Create enquiry</strong></div>
    <section class="page-heading admission-page-heading"><div><div class="eyebrow"><i></i> Admission management</div><h1>Create enquiry</h1><p>Capture the family’s first conversation and schedule the next follow-up.</p></div></section>
    <form class="module-card admission-form-card admission-enquiry-form" method="POST" action="{{ route('school-admin.admissions.enquiries.store') }}">
        @csrf
        @if ($errors->any())
            <div class="vendor-error-notice" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="admission-form-heading"><h2>Enquiry details</h2><p>Keep contact details clear so the admissions team can follow up quickly.</p></div>
        <div class="admission-field-grid">
            <label class="admission-field"><span class="admission-field__label">Student first name <sup>*</sup></span><input class="admission-field__input" type="text" name="first_name" value="{{ old('first_name') }}" placeholder="Enter first name" required></label>
            <label class="admission-field"><span class="admission-field__label">Student last name</span><input class="admission-field__input" type="text" name="last_name" value="{{ old('last_name') }}" placeholder="Enter last name"></label>
            <label class="admission-field"><span class="admission-field__label">Guardian contact <sup>*</sup></span><input class="admission-field__input" type="text" name="guardian_contact" value="{{ old('guardian_contact') }}" placeholder="Phone or email" required></label>
            <label class="admission-field"><span class="admission-field__label">Preferred class <sup>*</sup></span><input class="admission-field__input" type="text" name="class_name" value="{{ old('class_name') }}" list="admission-class-options" placeholder="Select or enter class" required><datalist id="admission-class-options">@foreach ($classOptions as $class)<option value="{{ $class }}">@endforeach</datalist></label>
            <label class="admission-field"><span class="admission-field__label">Enquiry source <sup>*</sup></span><select class="admission-field__input" name="source" required><option value="">Select source</option><option value="Website" @selected(old('source') === 'Website')>Website</option><option value="Referral" @selected(old('source') === 'Referral')>Referral</option><option value="Open day" @selected(old('source') === 'Open day')>Open day</option><option value="Marketplace" @selected(old('source') === 'Marketplace')>Marketplace</option><option value="Phone call" @selected(old('source') === 'Phone call')>Phone call</option></select></label>
            <label class="admission-field"><span class="admission-field__label">Follow-up date</span><input class="admission-field__input" type="date" name="follow_up_at" value="{{ old('follow_up_at') }}"></label>
            <label class="admission-field admission-field--wide"><span class="admission-field__label">Notes</span><textarea class="admission-field__input" name="notes" rows="5" placeholder="Add context from the conversation">{{ old('notes') }}</textarea></label>
        </div>
        <div class="module-form-actions"><span>New enquiry · All required fields marked *</span><a class="ui-button ui-button--quiet" href="{{ route('school-admin.admissions.screen', ['screen' => 'enquiries']) }}">Cancel</a><button class="ui-button ui-button--primary" type="submit">Save enquiry</button></div>
    </form>
</main>

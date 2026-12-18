@extends('account.layout')

@section('title', 'Preferences')

@section('account-content')
    <h2>Preferences</h2>
    <p>Choose how EduNexa looks and communicates with you.</p>

    @if (session('status'))
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>{{ session('status') }}</span>
        </div>
    @endif
    @if ($errors->any())
        <x-ui.error-summary class="en-alert" />
    @endif

    <form method="POST" action="{{ route('account.preferences.update', [], false) }}" data-en-form>
        @csrf
        @method('PATCH')
        <div class="en-field">
            <label class="en-field__label" for="theme">Theme</label>
            <div class="en-input-wrap">
                <select id="theme" class="en-input" name="theme">
                    <option value="light" @selected($preferences['theme'] === 'light')>Light</option>
                    <option value="dark" @selected($preferences['theme'] === 'dark')>Dark</option>
                </select>
            </div>
            @error('theme')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="locale">Language</label>
            <div class="en-input-wrap">
                <select id="locale" class="en-input" name="locale">
                    <option value="en" @selected($preferences['locale'] === 'en')>English</option>
                    <option value="hi" @selected($preferences['locale'] === 'hi')>हिन्दी (Hindi)</option>
                </select>
            </div>
            @error('locale')<small class="en-field__error">{{ $message }}</small>@enderror
        </div>
        <div class="en-field">
            <label class="en-field__label" for="email_notifications">
                <input id="email_notifications" type="checkbox" name="email_notifications" value="1" @checked($preferences['email_notifications'])>
                Email notifications
            </label>
        </div>
        <fieldset class="en-field">
            <legend class="en-field__label">Notification channels</legend>
            <p class="en-field__hint">Choose which channels may be used for each type of update. SMS and WhatsApp require a mobile number in your profile.</p>
            <div class="account-preference-grid">
                @php
                    $channelLabels = ['in_app' => 'In-app', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'];
                    $categoryLabels = ['general' => 'General', 'communication' => 'Communication', 'approval' => 'Approvals', 'security' => 'Security', 'billing' => 'Billing', 'academic' => 'Academic', 'attendance' => 'Attendance'];
                @endphp
                <div class="account-preference-grid__row">
                    <span>Category</span>
                    @foreach ($notificationChannels as $channel)<span>{{ $channelLabels[$channel] ?? ucfirst($channel) }}</span>@endforeach
                </div>
                @foreach ($notificationCategories as $category)
                    <div class="account-preference-grid__row">
                        <strong>{{ $categoryLabels[$category] ?? ucfirst($category) }}</strong>
                        @foreach ($notificationChannels as $channel)
                            @php($field = "notification_preferences[{$category}][{$channel}]")
                            @php($oldField = "notification_preferences.{$category}.{$channel}")
                            <label>
                                <input type="hidden" name="{{ $field }}" value="0">
                                <input type="checkbox" name="{{ $field }}" value="1" @checked(old($oldField, $notificationPreferences[$category][$channel] ?? false))>
                                <span class="sr-only">{{ $categoryLabels[$category] ?? ucfirst($category) }} {{ $channelLabels[$channel] ?? ucfirst($channel) }}</span>
                            </label>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </fieldset>
        <button class="en-submit" type="submit"><span data-en-submit-label>Save preferences</span></button>
    </form>

    <p class="en-foot"><a class="en-link" href="{{ route('account.profile', [], false) }}">Back to profile</a></p>
@endsection

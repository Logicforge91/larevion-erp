@extends('layouts.auth')

@section('title', 'Preferences')

@section('content')
    <h2>Preferences</h2>
    <p>Choose how EduNexa looks and communicates with you.</p>

    @if (session('status'))
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>{{ session('status') }}</span>
        </div>
    @endif
    @if ($errors->any())
        <div class="en-alert" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#icon-warning"/></svg><span>{{ $errors->first() }}</span>
        </div>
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
        <button class="en-submit" type="submit"><span data-en-submit-label>Save preferences</span></button>
    </form>

    <p class="en-foot"><a class="en-link" href="{{ route('account.profile', [], false) }}">Back to profile</a></p>
@endsection

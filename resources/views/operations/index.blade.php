<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0F172A">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $screenConfig['title'] }} — {{ $school->name }} · {{ config('app.name', 'Larevion') }}</title>
        @include('partials.workspace-head', ['preferSystemTheme' => true])
    </head>
    <body class="erp-2026 school-admin-portal operations-module operations-module--{{ $module }}">
        <a class="skip-link" href="#main-content">Skip to main content</a>
        @include('school-admin.partials.icons')
        <div class="app-shell">
            @if(auth()->user()?->role === 'hr')
                @include('operations.partials.hr-sidebar')
            @else
                @include('school-admin.partials.sidebar')
            @endif
            <div class="overlay" id="schoolAdminOverlay"></div>
            <div class="main-panel">
                @include('school-admin.partials.header')
                @include('operations.partials.modules.' . $module)
            </div>
        </div>
        <dialog class="rd-dialog" id="operations-record-dialog" aria-labelledby="operations-record-dialog-title">
            <div class="rd-dialog__panel">
                <div class="rd-dialog__head">
                    <div>
                        <span class="rd-dialog__eyebrow" data-record-eyebrow>Record</span>
                        <h2 id="operations-record-dialog-title" data-record-title>Record details</h2>
                    </div>
                    <button type="button" class="rd-dialog__close" data-record-close aria-label="Close record details"><svg class="icon icon-sm"><use href="#icon-close" /></svg></button>
                </div>
                <dl class="rd-detail-rows" data-record-rows></dl>
                <div class="rd-dialog__actions">
                    <button type="button" class="ui-button ui-button--outline" data-record-close>Close</button>
                </div>
            </div>
        </dialog>
        @include('school-admin.partials.scripts')
        @include('operations.partials.scripts')
        @include('partials.workspace-toast-flash')
    </body>
</html>

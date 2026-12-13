@extends('layouts.edunexa')

@section('title')
{{ $screenConfig['title'] }}
@endsection
@section('module-class')
erp-2026 school-admin-portal operations-module operations-module--{{ $module }}
@endsection

@section('content')
@include('operations.partials.modules.' . $module)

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
        @include('operations.partials.scripts')
@endsection

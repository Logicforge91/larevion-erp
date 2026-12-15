@extends('layouts.edunexa')

@section('title', $screenConfig['title'].' — '.$vendor['name'])

@section('module-class', 'erp-2026 vendor-portal vendor-portal--'.$module)

@section('topbar')
    @include('vendor.partials.header')
@endsection

@section('content')
    <div class="main-panel" id="vendor-main-content">
        @include('vendor.partials.modules.' . $module)
    </div>
@endsection

@push('scripts')
    @include('vendor.partials.scripts')
@endpush

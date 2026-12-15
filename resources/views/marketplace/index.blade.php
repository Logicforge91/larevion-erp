@extends('layouts.edunexa')

@section('title', $screenConfig['title'].' — '.($school->name ?: 'School').' Marketplace')

@section('module-class', 'erp-2026 marketplace-portal marketplace-portal--'.$screenConfig['kind'])

@section('topbar')
    @include('marketplace.partials.header')
@endsection

@section('content')
    <div class="marketplace-main-panel" id="marketplace-main-content">
        @include('marketplace.partials.screen')
    </div>
@endsection

@push('scripts')
    @include('marketplace.partials.scripts')
@endpush

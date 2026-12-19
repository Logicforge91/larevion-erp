@extends('layouts.edunexa')

@section('title', $workspace['label'].' · '.str($screen)->headline())

@section('content')
    @include('dashboard.partials.'.$role.'-'.$screen, ['data' => $screenData])
@endsection

@push('scripts')
    @vite('resources/js/dashboard.js')
@endpush

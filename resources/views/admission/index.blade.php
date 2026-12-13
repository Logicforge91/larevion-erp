@extends('layouts.edunexa')

@section('title')
Admissions
@endsection
@section('module-class')
erp-2026 school-admin-portal admission-module
@endsection

@section('content')
@include('admission.partials.' . $screen)

        @include('admission.partials.scripts')
@endsection

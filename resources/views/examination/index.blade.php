@extends('layouts.edunexa')

@section('title')
Examinations
@endsection
@section('module-class')
erp-2026 school-admin-portal examination-module
@endsection

@section('content')
@include('examination.partials.' . $screen)

        @include('examination.partials.scripts')
@endsection

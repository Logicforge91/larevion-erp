@extends('layouts.edunexa')

@section('title')
Class Timetable
@endsection
@section('module-class')
erp-2026 school-admin-portal timetable-module
@endsection

@section('content')
@include('timetable.partials.class')

        @include('timetable.partials.scripts')
@endsection

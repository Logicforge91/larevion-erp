@extends('layouts.edunexa')

@section('title')
Student Attendance
@endsection
@section('module-class')
erp-2026 school-admin-portal attendance-module
@endsection

@section('content')
@include('attendance.partials.' . $screen)

        @include('attendance.partials.scripts')
@endsection

@extends('layouts.edunexa')

@section('title')
{{ $screen === 'guardians' ? 'Guardians' : 'Students' }}
@endsection
@section('module-class')
erp-2026 school-admin-portal student-module
@endsection

@section('content')
@include('student.partials.' . $screen)

        @include('student.partials.scripts')
@endsection

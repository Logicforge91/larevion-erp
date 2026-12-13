@extends('layouts.edunexa')

@section('title')
Fees &amp; Finance
@endsection
@section('module-class')
erp-2026 school-admin-portal finance-module
@endsection

@section('content')
@include('finance.partials.' . $screen)

        @include('finance.partials.scripts')
@endsection

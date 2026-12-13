@extends('layouts.edunexa')

@section('title')
Academics
@endsection
@section('module-class')
erp-2026 school-admin-portal academic-module
@endsection

@section('content')
@include('academic.partials.' . $screen)

        <script>
            window.schoolAdminAcademicData = {{ Js::from([
                'screen' => $screen,
                'classes' => $classes,
                'sections' => $sections,
                'subjects' => $subjects,
                'allocations' => $allocations,
                'calendarEvents' => $calendarEvents,
            ]) }};
        </script>
        @include('academic.partials.scripts')
@endsection

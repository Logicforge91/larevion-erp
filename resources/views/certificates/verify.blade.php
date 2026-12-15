@extends('layouts.auth')

@section('title', 'Verify certificate')

@section('content')
    <h2>Certificate verification</h2>

    @if ($valid && $certificate)
        <div class="en-alert en-alert--success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#icon-check"/></svg><span>This certificate is valid.</span>
        </div>
        <p>
            Certificate number: {{ $certificate->certificate_number }}<br>
            Type: {{ $certificate->certificate_type }}<br>
            School: {{ $certificate->getAttribute('verification_school_name') }}<br>
            @if ($certificate->payload['student_name'] ?? null)
                Student: {{ $certificate->payload['student_name'] }}<br>
            @endif
            Issued on: {{ $certificate->issued_on?->toDateString() }}
        </p>
    @else
        <div class="en-alert" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#icon-warning"/></svg><span>We could not verify a certificate with this code. Check the code on the certificate and try again, or contact the issuing school.</span>
        </div>
    @endif

    <p class="en-foot"><a class="en-link" href="{{ route('login', [], false) }}">Sign in to your workspace</a></p>
@endsection

<?php

namespace App\Http\Controllers;

use App\Services\CertificateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CertificateVerificationController extends Controller
{
    public function __invoke(Request $request, string $code, CertificateService $certificates): JsonResponse
    {
        $certificate = $certificates->verify($code);
        if (! $certificate) {
            return response()->json(['data' => ['valid' => false]], 404);
        }

        return response()->json(['data' => [
            'valid' => true,
            'certificate_number' => $certificate->certificate_number,
            'certificate_type' => $certificate->certificate_type,
            'school_name' => $certificate->getAttribute('verification_school_name'),
            'student_name' => $certificate->payload['student_name'] ?? null,
            'issued_on' => $certificate->issued_on->toDateString(),
        ]]);
    }
}

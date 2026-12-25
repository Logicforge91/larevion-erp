<?php

namespace App\Services;

use App\Jobs\PdfGenerationJob;
use App\Models\Certificate;
use App\Models\CertificateSequence;
use App\Models\DocumentTemplate;
use App\Models\FileAccessLog;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CertificateService
{
    /** @var list<string> */
    public const TYPES = ['character', 'transfer', 'completion'];

    public function generate(School $school, Student $student, User $actor, array $attributes): Certificate
    {
        $verificationCode = Str::random(64);
        $issuedOn = $attributes['issued_on'] ?? now()->toDateString();
        $year = (int) substr($issuedOn, 0, 4);
        $idempotencyKey = $attributes['idempotency_key'] ?? 'certificate-'.Str::uuid();
        $student = $school->students()->findOrFail($student->id);

        $certificate = DB::transaction(function () use ($school, $student, $actor, $attributes, $verificationCode, $issuedOn, $year, $idempotencyKey): Certificate {
            School::query()->whereKey($school->id)->lockForUpdate()->firstOrFail();
            $existing = Certificate::query()->where('school_id', $school->id)->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }

            $sequence = CertificateSequence::query()->firstOrCreate(
                ['school_id' => $school->id, 'certificate_type' => $attributes['certificate_type'], 'sequence_year' => $year],
                ['next_number' => 1],
            );
            $sequence = CertificateSequence::query()->whereKey($sequence->id)->lockForUpdate()->firstOrFail();
            $number = $sequence->next_number;
            $sequence->increment('next_number');

            $template = isset($attributes['template_id']) ? DocumentTemplate::query()->where('school_id', $school->id)->where('status', 'active')->findOrFail($attributes['template_id']) : null;
            $payload = [
                'school_name' => $school->name,
                'student_name' => $student->full_name,
                'admission_number' => $student->admission_number,
                'class_name' => trim(($student->class_name ?? '').' '.($student->section ?? '')),
                'certificate_type' => $attributes['certificate_type'],
                'issued_on' => $issuedOn,
                'template' => $template?->content ?? [],
            ];

            return Certificate::query()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->id,
                'student_id' => $student->id,
                'document_template_id' => $template?->id,
                'generated_by' => $actor->id,
                'certificate_type' => $attributes['certificate_type'],
                'certificate_number' => strtoupper($attributes['certificate_type']).'-'.$year.'-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT),
                'idempotency_key' => $idempotencyKey,
                'verification_hash' => hash('sha256', $verificationCode),
                'payload' => $payload + ['metadata' => $attributes['metadata'] ?? []],
                'status' => 'pending',
                'issued_on' => $issuedOn,
            ]);
        });

        if ($certificate->wasRecentlyCreated) {
            $task = app(BackgroundTaskService::class)->create('certificate_pdf', $actor, $school->tenant_id, $school->getKey(), 1);
            PdfGenerationJob::dispatch($certificate->id, $school->tenant_id, $task->getKey())->afterCommit();
            $certificate->setAttribute('verification_code', $verificationCode);
        }

        return $certificate;
    }

    public function verify(string $code): ?Certificate
    {
        if (strlen($code) < 32 || strlen($code) > 128) {
            return null;
        }

        $certificate = Certificate::query()->withoutGlobalScope(TenantScope::class)->where('verification_hash', hash('sha256', $code))->where('status', 'issued')->first();
        if ($certificate) {
            FileAccessLog::query()->create(['tenant_id' => $certificate->tenant_id, 'school_id' => $certificate->school_id, 'certificate_id' => $certificate->id, 'action' => 'public_verify', 'created_at' => now()]);
            $certificate->setAttribute('verification_school_name', School::query()->withoutGlobalScope(TenantScope::class)->whereKey($certificate->school_id)->value('name'));
        }

        return $certificate;
    }
}

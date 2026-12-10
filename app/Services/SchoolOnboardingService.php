<?php

namespace App\Services;

use App\Events\SchoolRegistered;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SchoolOnboardingService
{
    /** @param array{name: string, slug?: string, address?: string|null, phone?: string|null, email?: string|null, timezone?: string, currency?: string, owner_name: string, owner_email: string, owner_phone?: string|null, documents: array<int, array{type: string, file: UploadedFile}>} $data */
    public function register(array $data): School
    {
        $school = DB::transaction(function () use ($data): School {
            $slugBase = Str::slug($data['slug'] ?? $data['name']);
            $slug = $slugBase;
            for ($suffix = 2; School::withoutGlobalScope(TenantScope::class)->where('slug', $slug)->exists(); $suffix++) {
                $slug = $slugBase.'-'.$suffix;
            }

            $school = School::query()->create([
                'name' => $data['name'],
                'slug' => $slug,
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? $data['owner_phone'] ?? null,
                'email' => $data['email'] ?? $data['owner_email'],
                'timezone' => $data['timezone'] ?? 'Asia/Kolkata',
                'currency' => $data['currency'] ?? 'INR',
                'status' => 'pending',
            ]);
            $school->contacts()->create([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'phone' => $data['owner_phone'] ?? null,
                'title' => 'School owner',
                'contact_type' => 'owner',
                'is_primary' => true,
            ]);

            foreach ($data['documents'] as $document) {
                $path = $document['file']->store('school-applications/'.$school->id, 'local');
                $school->documents()->create([
                    'document_type' => $document['type'],
                    'disk' => 'local',
                    'path' => $path,
                    'original_name' => $document['file']->getClientOriginalName(),
                    'mime_type' => $document['file']->getMimeType() ?: 'application/octet-stream',
                    'size' => $document['file']->getSize(),
                    'status' => 'pending',
                ]);
            }
            $school->approvals()->create(['status' => 'submitted']);

            return $school->load([
                'contacts' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'documents' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            ]);
        });

        event(new SchoolRegistered($school));

        return $school;
    }
}

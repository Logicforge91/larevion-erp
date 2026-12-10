<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class FileStorageService
{
    public function __construct(private readonly TenantService $tenantFiles, private readonly MalwareScanner $scanner) {}

    public function store(School $school, UploadedFile $file, array $attributes, User $actor): Document
    {
        $documentType = isset($attributes['document_type_id']) ? DocumentType::query()->findOrFail($attributes['document_type_id']) : null;
        $this->validateFile($file, $documentType);

        $directory = $this->tenantFiles->storagePathForSchool($school, 'documents');
        $fileName = Str::uuid().'.'.$file->guessExtension();
        $path = $file->storeAs($directory, $fileName, 'local');
        if (! $path) {
            throw new RuntimeException('The document could not be stored.');
        }

        try {
            $this->scanner->scan(Storage::disk('local')->path($path));
            $checksum = hash_file('sha256', Storage::disk('local')->path($path));
            if (! $checksum) {
                throw new RuntimeException('The document could not be verified after storage.');
            }

            return DB::transaction(function () use ($school, $file, $attributes, $actor, $documentType, $path, $checksum): Document {
                $document = Document::query()->create([
                    'tenant_id' => $school->tenant_id,
                    'school_id' => $school->id,
                    'branch_id' => $attributes['branch_id'] ?? null,
                    'student_id' => $attributes['student_id'] ?? null,
                    'user_id' => $attributes['user_id'] ?? null,
                    'document_type_id' => $documentType?->id,
                    'uploaded_by' => $actor->id,
                    'title' => $attributes['title'] ?? $file->getClientOriginalName(),
                    'type' => $attributes['type'],
                    'original_name' => $this->safeOriginalName($file),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => (int) $file->getSize(),
                    'checksum' => $checksum,
                    'disk' => 'local',
                    'path' => $path,
                    'status' => 'pending',
                    'expires_on' => $attributes['expires_on'] ?? null,
                ]);

                $document->versions()->create([
                    'version' => 1,
                    'uploaded_by' => $actor->id,
                    'original_name' => $document->original_name,
                    'mime_type' => $document->mime_type,
                    'size' => $document->size,
                    'checksum' => $checksum,
                    'disk' => 'local',
                    'path' => $path,
                ]);

                return $document;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    public function storeLegacyStudentDocument(School $school, Student $student, UploadedFile $file, array $attributes, User $actor): StudentDocument
    {
        $document = $this->store($school, $file, [
            'student_id' => $student->id,
            'type' => $attributes['type'],
            'expires_on' => $attributes['expires_on'] ?? null,
            'title' => $file->getClientOriginalName(),
        ], $actor);

        try {
            $legacy = DB::transaction(function () use ($school, $student, $attributes, $actor, $document): StudentDocument {
                $legacy = $student->documents()->create([
                    'school_id' => $school->id,
                    'uploaded_by' => $actor->id,
                    'type' => $attributes['type'],
                    'disk' => $document->disk,
                    'path' => $document->path,
                    'original_name' => $document->original_name,
                    'mime_type' => $document->mime_type,
                    'size' => $document->size,
                    'expires_on' => $attributes['expires_on'] ?? null,
                ]);
                $document->update(['legacy_student_document_id' => $legacy->id]);

                return $legacy;
            });

            return $legacy;
        } catch (Throwable $exception) {
            Storage::disk($document->disk)->delete($document->path);
            $document->delete();
            throw $exception;
        }
    }

    public function addVersion(Document $document, UploadedFile $file, User $actor): Document
    {
        $type = $document->documentType;
        $this->validateFile($file, $type);
        $directory = dirname($document->path);
        $path = $file->storeAs($directory, Str::uuid().'.'.$file->guessExtension(), $document->disk);
        if (! $path) {
            throw new RuntimeException('The document version could not be stored.');
        }

        try {
            $this->scanner->scan(Storage::disk($document->disk)->path($path));
            $checksum = hash_file('sha256', Storage::disk($document->disk)->path($path));
            if (! $checksum) {
                throw new RuntimeException('The document could not be verified after storage.');
            }
            DB::transaction(function () use ($document, $file, $actor, $path, $checksum): void {
                $lockedDocument = Document::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();
                $nextVersion = $lockedDocument->current_version + 1;
                $lockedDocument->versions()->create([
                    'version' => $nextVersion,
                    'uploaded_by' => $actor->id,
                    'original_name' => $this->safeOriginalName($file),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => (int) $file->getSize(),
                    'checksum' => $checksum,
                    'disk' => $lockedDocument->disk,
                    'path' => $path,
                ]);
                $lockedDocument->forceFill([
                    'original_name' => $this->safeOriginalName($file),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => (int) $file->getSize(),
                    'checksum' => $checksum,
                    'path' => $path,
                    'current_version' => $nextVersion,
                    'status' => 'pending',
                    'verified_by' => null,
                    'verified_at' => null,
                    'review_note' => null,
                ])->save();
            });

            return $document->refresh();
        } catch (Throwable $exception) {
            Storage::disk($document->disk)->delete($path);
            throw $exception;
        }
    }

    private function validateFile(UploadedFile $file, ?DocumentType $documentType): void
    {
        $mime = $file->getMimeType();
        $allowedMimes = config('documents.allowed_mimes', []);
        if (! is_string($mime) || ! in_array($mime, $allowedMimes, true)) {
            abort(422, 'This file type is not allowed.');
        }
        $extension = strtolower((string) $file->guessExtension());
        if ($documentType && ! in_array($extension, $documentType->allowed_mimes, true)) {
            abort(422, 'This file type is not allowed for the selected document category.');
        }

        $maxSize = min((int) config('documents.max_size_kb', 10240), $documentType?->max_size_kb ?? PHP_INT_MAX);
        abort_if($file->getSize() > $maxSize * 1024, 422, 'The uploaded file exceeds the document type size limit.');
    }

    private function safeOriginalName(UploadedFile $file): string
    {
        return mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255);
    }
}

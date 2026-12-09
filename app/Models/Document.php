<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'branch_id', 'student_id', 'user_id', 'document_type_id', 'uploaded_by',
        'legacy_student_document_id', 'title', 'type', 'original_name', 'mime_type', 'size', 'checksum', 'disk',
        'path', 'status', 'current_version', 'expires_on', 'verified_by', 'verified_at', 'review_note', 'metadata',
    ];

    protected $hidden = ['disk', 'path', 'checksum'];

    protected function casts(): array
    {
        return ['size' => 'integer', 'current_version' => 'integer', 'expires_on' => 'date', 'verified_at' => 'datetime', 'metadata' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('version');
    }
}

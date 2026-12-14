<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\CertificateFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class Certificate extends Model
{
    /** @use HasFactory<CertificateFactory> */
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'school_id', 'student_id', 'document_template_id', 'generated_by', 'certificate_type',
        'certificate_number', 'idempotency_key', 'verification_hash', 'payload', 'status', 'disk', 'path', 'issued_on', 'generated_at',
    ];

    protected $hidden = ['verification_hash', 'idempotency_key', 'disk', 'path', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'issued_on' => 'date', 'generated_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'document_template_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}

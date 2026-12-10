<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\CertificateSequenceFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([TenantScope::class])]
class CertificateSequence extends Model
{
    /** @use HasFactory<CertificateSequenceFactory> */
    use HasFactory;

    protected $fillable = ['school_id', 'certificate_type', 'sequence_year', 'next_number'];

    protected function casts(): array
    {
        return ['sequence_year' => 'integer', 'next_number' => 'integer'];
    }
}

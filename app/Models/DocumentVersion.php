<?php

namespace App\Models;

use Database\Factories\DocumentVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentVersion extends Model
{
    /** @use HasFactory<DocumentVersionFactory> */
    use HasFactory;

    protected $fillable = ['document_id', 'version', 'uploaded_by', 'original_name', 'mime_type', 'size', 'checksum', 'disk', 'path'];

    protected $hidden = ['disk', 'path', 'checksum'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'size' => 'integer'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}

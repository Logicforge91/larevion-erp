<?php

namespace App\Models;

use Database\Factories\DocumentTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentType extends Model
{
    /** @use HasFactory<DocumentTypeFactory> */
    use HasFactory;

    protected $fillable = ['code', 'name', 'allowed_mimes', 'max_size_kb', 'requires_expiry', 'is_restricted', 'is_active'];

    protected function casts(): array
    {
        return ['allowed_mimes' => 'array', 'max_size_kb' => 'integer', 'requires_expiry' => 'boolean', 'is_restricted' => 'boolean', 'is_active' => 'boolean'];
    }
}

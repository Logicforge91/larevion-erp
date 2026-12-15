<?php

namespace App\Models;

use Database\Factories\SiteContentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteContent extends Model
{
    /** @use HasFactory<SiteContentFactory> */
    use HasFactory;

    protected $fillable = ['key', 'value', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['value' => 'array', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}

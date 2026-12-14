<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class WorkspaceRecord extends Model
{
    use HasFactory;

    /** @var array<string, string> Status values accepted by workspace panels (value => label). */
    public const STATUSES = [
        'draft' => 'Draft',
        'active' => 'Active',
        'pending' => 'Pending',
        'approved' => 'Approved',
        'completed' => 'Completed',
        'closed' => 'Closed',
        'archived' => 'Archived',
    ];

    protected $fillable = [
        'school_id',
        'created_by',
        'module',
        'screen',
        'name',
        'detail',
        'owner',
        'effective_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return ['effective_date' => 'date'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

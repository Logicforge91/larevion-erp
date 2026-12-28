<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\AssignmentAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $original_name
 * @property int|string|null $size
 * @property string|null $processing_status
 */
#[ScopedBy([TenantScope::class])]
class AssignmentAttachment extends Model
{
    /** @use HasFactory<AssignmentAttachmentFactory> */
    use HasFactory;

    protected $hidden = ['disk', 'path'];

    protected $fillable = [
        'tenant_id', 'school_id', 'assignment_id', 'submission_id', 'uploaded_by', 'disk', 'path', 'original_name',
        'mime_type', 'size', 'processing_status', 'metadata',
    ];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmission::class, 'submission_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

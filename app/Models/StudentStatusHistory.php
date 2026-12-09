<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class StudentStatusHistory extends Model
{
    protected $fillable = ['school_id', 'student_id', 'changed_by', 'from_status', 'to_status', 'reason'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}

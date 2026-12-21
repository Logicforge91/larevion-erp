<?php

namespace App\Models\Concerns;

use App\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Shared school relationship and explicit school query scope.
 *
 * TenantScope remains the global isolation boundary. This trait gives
 * school-owned models a consistent relationship and makes repository queries
 * explicit when a school must be selected deliberately.
 */
trait BelongsToSchool
{
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function scopeForSchool(Builder $query, School|int $school): Builder
    {
        $schoolId = $school instanceof School ? $school->getKey() : $school;

        return $query->where($this->qualifyColumn('school_id'), $schoolId);
    }
}

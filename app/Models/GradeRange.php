<?php

namespace App\Models;

use Database\Factories\GradeRangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeRange extends Model
{
    /** @use HasFactory<GradeRangeFactory> */
    use HasFactory;

    protected $fillable = [
        'grading_system_id', 'minimum_percentage', 'maximum_percentage', 'grade', 'grade_point',
        'result_status', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'minimum_percentage' => 'decimal:2', 'maximum_percentage' => 'decimal:2',
            'grade_point' => 'decimal:2',
        ];
    }

    public function gradingSystem(): BelongsTo
    {
        return $this->belongsTo(GradingSystem::class);
    }
}

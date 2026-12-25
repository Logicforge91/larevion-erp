<?php

namespace App\Models;

use Database\Factories\PerformanceMetricFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformanceMetric extends Model
{
    /** @use HasFactory<PerformanceMetricFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'occurred_at',
        'environment',
        'route',
        'method',
        'status',
        'duration_ms',
        'db_time_ms',
        'db_query_count',
        'duplicate_query_count',
        'memory_peak_mb',
        'request_id',
        'query_signatures',
        'slow_queries',
        'is_slow',
        'is_error',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'duration_ms' => 'float',
            'db_time_ms' => 'float',
            'memory_peak_mb' => 'float',
            'db_query_count' => 'integer',
            'duplicate_query_count' => 'integer',
            'status' => 'integer',
            'query_signatures' => 'array',
            'slow_queries' => 'array',
            'is_slow' => 'boolean',
            'is_error' => 'boolean',
        ];
    }
}

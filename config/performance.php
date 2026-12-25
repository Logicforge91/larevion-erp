<?php

return [
    'enabled' => (bool) env('PERFORMANCE_TELEMETRY_ENABLED', true),
    'sample_rate' => (float) env('PERFORMANCE_TELEMETRY_SAMPLE_RATE', 1.0),
    'retention_days' => (int) env('PERFORMANCE_TELEMETRY_RETENTION_DAYS', 14),
    'dashboard_max_samples' => (int) env('PERFORMANCE_DASHBOARD_MAX_SAMPLES', 100000),
    'request_threshold_ms' => (int) env('PERFORMANCE_REQUEST_THRESHOLD_MS', 500),
    'dashboard_enabled' => (bool) env('PERFORMANCE_DASHBOARD_ENABLED', true),
    'alerts' => [
        'enabled' => (bool) env('PERFORMANCE_ALERTS_ENABLED', true),
        'slow_requests' => (int) env('PERFORMANCE_ALERT_SLOW_REQUESTS', 10),
        'error_rate_percent' => (float) env('PERFORMANCE_ALERT_ERROR_RATE_PERCENT', 5),
        'duplicate_queries' => (int) env('PERFORMANCE_ALERT_DUPLICATE_QUERIES', 25),
    ],
];

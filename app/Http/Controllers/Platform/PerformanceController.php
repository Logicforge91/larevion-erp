<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\PerformanceTelemetryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PerformanceController extends Controller
{
    public function index(Request $request, PerformanceTelemetryService $telemetry): View
    {
        abort_unless(config('performance.dashboard_enabled', true), 404);

        $hours = max(1, min(168, (int) $request->input('hours', 24)));

        return view('platform.performance', [
            'dashboard' => $telemetry->dashboard($hours),
            'retentionDays' => (int) config('performance.retention_days', 14),
        ]);
    }
}

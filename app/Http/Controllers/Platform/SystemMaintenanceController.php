<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\PlatformAuditService;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class SystemMaintenanceController extends Controller
{
    public function clearCache(Request $request, Kernel $kernel, PlatformAuditService $audit): RedirectResponse
    {
        try {
            $status = $kernel->call('app:cache-clear');
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['cache' => 'The application cache could not be cleared. Check the application logs.']);
        }

        if ($status !== Command::SUCCESS) {
            return back()->withErrors(['cache' => 'The application cache command failed. Check the application logs.']);
        }

        $audit->record($request, 'platform.cache.cleared', null, ['mode' => 'manual']);

        return back()->with('status', 'Application caches cleared successfully.');
    }
}

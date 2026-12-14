<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 step 5 (telemetry review): summarises legacy-route usage from
 * the audit trail so an operator can confirm a release cycle was clean
 * before deleting the flag-gated compatibility redirects.
 */
#[Signature('legacy:telemetry-report {--days= : Only count hits from the last N days}')]
#[Description('Report deprecated legacy-route hits recorded in the audit log.')]
class LegacyTelemetryReport extends Command
{
    public function handle(): int
    {
        if (! Schema::hasTable('audit_logs')) {
            $this->warn('audit_logs table does not exist yet; no telemetry recorded.');

            return self::SUCCESS;
        }

        $query = DB::table('audit_logs')->where('action', 'auth.compatibility_redirect');

        if ($days = $this->option('days')) {
            $query->where('created_at', '>=', now()->subDays((int) $days));
        }

        $total = (clone $query)->count();
        $this->info("Legacy-route hits recorded: {$total}");

        if ($total === 0) {
            $this->line('No deprecated route names appear in the audit trail for the requested window.');

            return self::SUCCESS;
        }

        $rows = (clone $query)
            ->orderByDesc('created_at')
            ->limit(5000)
            ->pluck('metadata')
            ->map(fn ($metadata) => is_string($metadata) ? (json_decode($metadata, true) ?: []) : [])
            ->groupBy(fn (array $metadata): string => ($metadata['legacy_route'] ?? $metadata['legacy_uri'] ?? 'unknown').' ['.($metadata['method'] ?? '?').']')
            ->map(fn ($group) => $group->count())
            ->sortDesc();

        $this->table(['Deprecated route / URI', 'Hits'], $rows->map(fn ($count, $route) => [$route, $count])->values()->all());
        $this->warn('Legacy routes are still in use; keep LEGACY_COMPATIBILITY_REDIRECTS=true for another cycle.');

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

#[Signature('deployment:validate {--skip-queue : Skip the runtime queue-worker heartbeat check}')]
#[Description('Validate deployment prerequisites and runtime health checks.')]
class ValidateDeployment extends Command
{
    /**
     * Run deployment checks without changing application state.
     */
    public function handle(Migrator $migrator): int
    {
        /** @var list<array{check: string, status: string, details: string}> $checks */
        $checks = [
            $this->checkRequiredEnvironment(),
            $this->checkProductionCors(),
            $this->checkMigrations($migrator),
            $this->checkCaches(),
            $this->checkQueueWorker(),
            $this->checkStorageLinks(),
        ];

        $this->table(
            ['Check', 'Status', 'Details'],
            array_map(
                fn (array $check): array => [$check['check'], $check['status'], $check['details']],
                $checks,
            ),
        );

        $failures = array_filter($checks, fn (array $check): bool => $check['status'] === 'FAIL');

        if ($failures !== []) {
            $this->error(sprintf('%d deployment check(s) failed.', count($failures)));

            return self::FAILURE;
        }

        $this->info('Deployment validation passed.');

        return self::SUCCESS;
    }

    /**
     * @return array{check: string, status: string, details: string}
     */
    private function checkRequiredEnvironment(): array
    {
        /** @var array<string, mixed> $requiredEnvironment */
        $requiredEnvironment = config('deployment.required_env', []);
        $missing = [];

        foreach ($requiredEnvironment as $name => $value) {
            if ($value === null || trim((string) $value) === '') {
                $missing[] = $name;
            }
        }

        if ($missing !== []) {
            return $this->result(
                'Required environment',
                'FAIL',
                'Missing: '.implode(', ', $missing),
            );
        }

        if (app()->environment('production') && (bool) config('app.debug')) {
            return $this->result('Required environment', 'FAIL', 'APP_DEBUG must be false in production.');
        }

        if (! filter_var(config('app.url'), FILTER_VALIDATE_URL)) {
            return $this->result('Required environment', 'FAIL', 'APP_URL must be a valid URL.');
        }

        return $this->result('Required environment', 'PASS', 'All required deployment values are present.');
    }

    /**
     * @return array{check: string, status: string, details: string}
     */
    private function checkMigrations(Migrator $migrator): array
    {
        try {
            if (! $migrator->repositoryExists()) {
                return $this->result('Migrations', 'FAIL', 'The migrations repository does not exist.');
            }

            $migrationFiles = $migrator->getMigrationFiles(database_path('migrations'));
            $ranMigrations = $migrator->getRepository()->getRan();
            $pendingMigrations = array_values(array_diff(array_keys($migrationFiles), $ranMigrations));
            $orphanedMigrations = array_values(array_diff($ranMigrations, array_keys($migrationFiles)));

            if ($pendingMigrations !== []) {
                return $this->result(
                    'Migrations',
                    'FAIL',
                    count($pendingMigrations).' pending migration(s): '.implode(', ', $pendingMigrations),
                );
            }

            if ($orphanedMigrations !== []) {
                return $this->result(
                    'Migrations',
                    'FAIL',
                    'Database contains migration(s) missing from the release: '.implode(', ', $orphanedMigrations),
                );
            }

            return $this->result('Migrations', 'PASS', count($ranMigrations).' migration(s) applied.');
        } catch (Throwable $exception) {
            return $this->result('Migrations', 'FAIL', $this->exceptionDetails($exception));
        }
    }

    /**
     * @return array{check: string, status: string, details: string}
     */
    private function checkProductionCors(): array
    {
        if (! app()->environment('production')) {
            return $this->result('Production CORS', 'PASS', 'Production-only allowlist check is not required.');
        }

        /** @var list<string> $allowedOrigins */
        $allowedOrigins = config('cors.allowed_origins', []);

        if ($allowedOrigins === [] || in_array('*', $allowedOrigins, true)) {
            return $this->result(
                'Production CORS',
                'FAIL',
                'CORS_ALLOWED_ORIGINS must contain one or more explicit origins.',
            );
        }

        return $this->result(
            'Production CORS',
            'PASS',
            count($allowedOrigins).' explicit origin(s) configured.',
        );
    }

    /**
     * @return array{check: string, status: string, details: string}
     */
    private function checkCaches(): array
    {
        $missing = [];

        if (! app()->configurationIsCached()) {
            $missing[] = 'configuration';
        }

        if (! app()->routesAreCached()) {
            $missing[] = 'routes';
        }

        $compiledViewPath = (string) config('view.compiled');
        $compiledViews = is_dir($compiledViewPath)
            ? glob($compiledViewPath.'/*.php')
            : false;

        if ($compiledViews === false || $compiledViews === []) {
            $missing[] = 'views';
        }

        if ($missing !== []) {
            return $this->result('Application caches', 'FAIL', 'Missing: '.implode(', ', $missing));
        }

        return $this->result('Application caches', 'PASS', 'Configuration, routes, and compiled views are cached.');
    }

    /**
     * @return array{check: string, status: string, details: string}
     */
    private function checkQueueWorker(): array
    {
        if ((bool) $this->option('skip-queue')) {
            return $this->result('Queue worker', 'SKIP', 'Skipped by --skip-queue.');
        }

        $connectionName = (string) config('queue.default');
        $nonWorkerConnections = ['deferred', 'null', 'sync'];

        if (in_array($connectionName, $nonWorkerConnections, true)) {
            if (app()->environment('production')) {
                return $this->result('Queue worker', 'FAIL', "{$connectionName} is not a production worker connection.");
            }

            return $this->result('Queue worker', 'PASS', "{$connectionName} does not require a daemon in this environment.");
        }

        try {
            $queue = app('queue')->connection($connectionName);
            $queueName = (string) config("queue.connections.{$connectionName}.queue", 'default');

            if (method_exists($queue, 'size')) {
                $queue->size($queueName);
            }

            $heartbeat = Cache::get((string) config('deployment.queue_heartbeat_key'));
            $ttl = max(1, (int) config('deployment.queue_heartbeat_ttl_seconds', 120));
            $age = is_numeric($heartbeat) ? now()->timestamp - (int) $heartbeat : null;

            if ($age === null || $age > $ttl) {
                return $this->result(
                    'Queue worker',
                    'FAIL',
                    "No queue worker heartbeat received within {$ttl} seconds.",
                );
            }

            return $this->result('Queue worker', 'PASS', "{$connectionName}/{$queueName} is reachable; heartbeat age {$age}s.");
        } catch (Throwable $exception) {
            return $this->result('Queue worker', 'FAIL', $this->exceptionDetails($exception));
        }
    }

    /**
     * @return array{check: string, status: string, details: string}
     */
    private function checkStorageLinks(): array
    {
        /** @var array<string, string> $links */
        $links = config('filesystems.links', []);
        $broken = [];

        foreach ($links as $link => $target) {
            if (! is_link($link) || realpath($link) !== realpath($target)) {
                $broken[] = $link;
            }
        }

        if ($broken !== []) {
            return $this->result('Storage links', 'FAIL', 'Broken or missing: '.implode(', ', $broken));
        }

        return $this->result('Storage links', 'PASS', count($links).' configured link(s) are valid.');
    }

    /**
     * @return array{check: string, status: string, details: string}
     */
    private function result(string $check, string $status, string $details): array
    {
        return compact('check', 'status', 'details');
    }

    private function exceptionDetails(Throwable $exception): string
    {
        return Str::limit($exception::class.': '.$exception->getMessage(), 180);
    }
}

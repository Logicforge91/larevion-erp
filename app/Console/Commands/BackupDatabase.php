<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PharData;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Dependency-free database backup (scheduled daily from
 * routes/console.php as `db:backup --include-files`).
 *
 * Dumps the default connection - SQLite via VACUUM INTO (a consistent
 * snapshot without needing the sqlite3 CLI), PostgreSQL via pg_dump,
 * MySQL/MariaDB via mysqldump - streams it through gzip, stores it on
 * the configured disk (config/backup.php) next to a `.sha256` sidecar,
 * optionally archives storage/app/public, and prunes backups older
 * than the retention window. Restore procedures per driver are in
 * docs/infrastructure.md; rehearse them, an untested backup is a hope,
 * not a backup.
 */
#[Signature('db:backup {--disk= : Disk name (default: config backup.disk)} {--keep-days= : Retention in days (default: config backup.retention_days)} {--include-files : Also archive storage/app/public}')]
#[Description('Dump the database (and optionally public files), gzip it, store it on the backup disk with a SHA-256 checksum, and prune expired backups.')]
class BackupDatabase extends Command
{
    /** @var array<int, string> */
    private array $tempPaths = [];

    public function handle(): int
    {
        $diskName = $this->option('disk') ?: (string) config('backup.disk', 'local');
        $keepDays = max(1, (int) ($this->option('keep-days') ?: config('backup.retention_days', 14)));
        $prefix = trim((string) config('backup.path', 'backups'), '/');
        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver");
        $stamp = now()->format('Ymd-His');

        try {
            $disk = Storage::disk($diskName);
            $stored = [];

            [$dumpPath, $dumpName] = $this->dumpDatabase($connection, $driver, $stamp);
            $stored[] = $this->storeWithChecksum($disk, $prefix, $dumpPath, $dumpName);

            if ($this->option('include-files')) {
                $archive = $this->archivePublicFiles($stamp);
                if ($archive !== null) {
                    $stored[] = $this->storeWithChecksum($disk, $prefix, $archive[0], $archive[1]);
                }
            }

            $pruned = $this->pruneExpired($disk, $prefix, $keepDays);

            foreach ($stored as $path) {
                $this->info("Backup stored: {$path} ({$this->formatBytes((int) $disk->size($path))}).");
            }
            if ($pruned > 0) {
                $this->info("Pruned {$pruned} expired backup file(s) (retention: {$keepDays} days).");
            }

            Log::info('db.backup_completed', [
                'connection' => $connection,
                'driver' => $driver,
                'disk' => $diskName,
                'files' => $stored,
                'pruned' => $pruned,
                'retention_days' => $keepDays,
            ]);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Database backup failed: '.$exception->getMessage());
            Log::error('db.backup_failed', [
                'connection' => $connection,
                'driver' => $driver,
                'disk' => $diskName,
                'exception' => $exception->getMessage(),
            ]);

            return self::FAILURE;
        } finally {
            $this->cleanupTempPaths();
        }
    }

    /**
     * @return array{0: string, 1: string} [temp path, archive file name]
     */
    private function dumpDatabase(string $connection, string $driver, string $stamp): array
    {
        $config = (array) config("database.connections.{$connection}", []);
        $params = $this->connectionParams($config);
        $suffix = bin2hex(random_bytes(4));

        if ($driver === 'sqlite') {
            $database = (string) ($params['database'] ?? '');
            if ($database === '' || $database === ':memory:') {
                throw new RuntimeException('SQLite backup needs a file-backed database (DB_DATABASE); :memory: cannot be backed up.');
            }

            $raw = $this->tempPath("backup-{$stamp}-{$suffix}.sqlite");
            // VACUUM INTO writes a transactionally consistent snapshot
            // and fails if the target exists, hence the unique name.
            DB::connection($connection)->statement("VACUUM INTO '".str_replace("'", "''", $raw)."'");

            $gz = $this->tempPath("backup-{$stamp}-{$suffix}.sqlite.gz");
            $this->gzipFile($raw, $gz);

            return [$gz, "{$connection}-{$stamp}.sqlite.gz"];
        }

        if ($driver === 'pgsql') {
            $binary = $this->findBinary((string) config('backup.binaries.pg_dump', 'pg_dump'), 'pg_dump');
            $gz = $this->tempPath("backup-{$stamp}-{$suffix}.sql.gz");

            $env = array_filter([
                'PGHOST' => $params['host'] ?? null,
                'PGPORT' => isset($params['port']) ? (string) $params['port'] : null,
                'PGDATABASE' => $params['database'] ?? null,
                'PGUSER' => $params['username'] ?? null,
                'PGPASSWORD' => $params['password'] ?? null,
                'PGSSLMODE' => $config['sslmode'] ?? null,
            ], fn ($value): bool => $value !== null && $value !== '');

            $this->runDumpToGzip(
                [$binary, '--no-owner', '--no-privileges'],
                $env,
                $gz,
            );

            return [$gz, "{$connection}-{$stamp}.sql.gz"];
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $binary = $this->findBinary((string) config('backup.binaries.mysqldump', 'mysqldump'), 'mysqldump');
            $gz = $this->tempPath("backup-{$stamp}-{$suffix}.sql.gz");

            $env = array_filter([
                'MYSQL_PWD' => $params['password'] ?? null,
            ], fn ($value): bool => $value !== null && $value !== '');

            $command = array_filter([
                $binary,
                '--single-transaction',
                '--quick',
                '--no-tablespaces',
                isset($params['host']) ? '--host='.$params['host'] : null,
                isset($params['port']) ? '--port='.$params['port'] : null,
                isset($params['username']) ? '--user='.$params['username'] : null,
                $params['database'] ?? null,
            ], fn ($value): bool => $value !== null && $value !== '');

            $this->runDumpToGzip($command, $env, $gz);

            return [$gz, "{$connection}-{$stamp}.sql.gz"];
        }

        throw new RuntimeException("Unsupported database driver [{$driver}] for backups; supported: sqlite, pgsql, mysql, mariadb.");
    }

    /**
     * Merge explicit connection settings with any DB_URL components.
     * Hosted databases (Render, RDS, ...) commonly inject only the URL.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function connectionParams(array $config): array
    {
        $params = [
            'host' => $config['host'] ?? null,
            'port' => $config['port'] ?? null,
            'database' => $config['database'] ?? null,
            'username' => $config['username'] ?? null,
            'password' => $config['password'] ?? null,
        ];

        if (! empty($config['url']) && is_string($config['url'])) {
            $parts = parse_url($config['url']);
            if (is_array($parts)) {
                $params['host'] = $parts['host'] ?? $params['host'];
                $params['port'] = $parts['port'] ?? $params['port'];
                $params['database'] = isset($parts['path']) ? ltrim($parts['path'], '/') : $params['database'];
                $params['username'] = isset($parts['user']) ? rawurldecode($parts['user']) : $params['username'];
                $params['password'] = isset($parts['pass']) ? rawurldecode($parts['pass']) : $params['password'];
            }
        }

        return $params;
    }

    /**
     * @param  array<int, string>  $command
     * @param  array<string, string>  $env
     */
    private function runDumpToGzip(array $command, array $env, string $destination): void
    {
        $process = new Process($command, null, $env);
        $process->setTimeout(null);

        $handle = gzopen($destination, 'wb9');
        if ($handle === false) {
            throw new RuntimeException("Cannot open temporary file [{$destination}] for writing.");
        }

        $stderr = '';
        try {
            $process->run(function (string $type, string $data) use ($handle, &$stderr): void {
                if ($type === Process::ERR) {
                    $stderr = substr($stderr.$data, -2048);
                } else {
                    gzwrite($handle, $data);
                }
            });
        } finally {
            gzclose($handle);
        }

        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($stderr) !== '' ? trim($stderr) : 'Dump command failed without output.');
        }
    }

    /**
     * @return array{0: string, 1: string}|null [temp path, archive name], null when there is nothing to archive
     */
    private function archivePublicFiles(string $stamp): ?array
    {
        $directory = storage_path('app/public');
        if (! is_dir($directory)) {
            $this->warn('storage/app/public does not exist; skipping file archive.');

            return null;
        }

        $suffix = bin2hex(random_bytes(4));
        $tar = $this->tempPath("backup-{$stamp}-{$suffix}-public.tar");
        $phar = new PharData($tar);
        $phar->buildFromDirectory($directory);
        unset($phar);

        $gz = $this->tempPath("backup-{$stamp}-{$suffix}-public.tar.gz");
        $this->gzipFile($tar, $gz);

        return [$gz, "public-{$stamp}.tar.gz"];
    }

    private function storeWithChecksum(Filesystem $disk, string $prefix, string $localPath, string $fileName): string
    {
        $hash = hash_file('sha256', $localPath);
        if ($hash === false) {
            throw new RuntimeException("Cannot checksum backup file [{$localPath}].");
        }

        $disk->putFileAs($prefix, $localPath, $fileName);
        $disk->put("{$prefix}/{$fileName}.sha256", "{$hash}  {$fileName}\n");

        return "{$prefix}/{$fileName}";
    }

    private function pruneExpired(Filesystem $disk, string $prefix, int $keepDays): int
    {
        $cutoff = now()->subDays($keepDays)->getTimestamp();
        $pruned = 0;

        foreach ($disk->files($prefix) as $file) {
            // Only ever delete files this command (or a sibling with the
            // same naming scheme) created: <name>-YYYYMMDD-HHMMSS.*
            if (! preg_match('/\d{8}-\d{6}/', basename($file))) {
                continue;
            }

            if ($disk->lastModified($file) < $cutoff) {
                $disk->delete($file);
                $pruned++;
            }
        }

        return $pruned;
    }

    private function findBinary(string $binary, string $label): string
    {
        if (str_contains($binary, '/') || str_contains($binary, '\\')) {
            if (is_executable($binary)) {
                return $binary;
            }
        } elseif ((new ExecutableFinder)->find($binary) !== null) {
            return $binary;
        }

        throw new RuntimeException("Backup binary [{$label}] not found (looked for [{$binary}]); install the database client tools or set its path in config/backup.php.");
    }

    private function gzipFile(string $source, string $destination): void
    {
        $in = fopen($source, 'rb');
        $out = $in !== false ? gzopen($destination, 'wb9') : false;
        if ($in === false || $out === false) {
            throw new RuntimeException("Cannot gzip [{$source}] into [{$destination}].");
        }

        try {
            while (! feof($in)) {
                $chunk = fread($in, 1024 * 1024);
                if ($chunk === false) {
                    throw new RuntimeException("Failed reading [{$source}] during backup.");
                }
                gzwrite($out, $chunk);
            }
        } finally {
            fclose($in);
            gzclose($out);
        }
    }

    private function tempPath(string $fileName): string
    {
        $path = sys_get_temp_dir().'/'.$fileName;
        $this->tempPaths[] = $path;

        return $path;
    }

    private function cleanupTempPaths(): void
    {
        foreach ($this->tempPaths as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->tempPaths = [];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / 1024 / 1024, 1).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}

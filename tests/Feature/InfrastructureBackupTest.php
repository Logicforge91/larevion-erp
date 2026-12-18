<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use PharData;
use Tests\TestCase;

class InfrastructureBackupTest extends TestCase
{
    private string $sqlitePath;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('SQLite-specific backup coverage requires the pdo_sqlite extension; the application test suite uses MySQL.');
        }

        Storage::fake('local');
        config([
            'backup.disk' => 'local',
            'backup.path' => 'backups',
            'backup.retention_days' => 14,
        ]);

        // A real file-backed SQLite database: :memory: cannot be backed
        // up (by design), so the happy path needs a file on disk.
        $this->sqlitePath = sys_get_temp_dir().'/larevion-backup-test-'.bin2hex(random_bytes(6)).'.sqlite';
        $pdo = new PDO('sqlite:'.$this->sqlitePath);
        $pdo->exec('CREATE TABLE notes (id INTEGER PRIMARY KEY, body TEXT NOT NULL)');
        $pdo->exec("INSERT INTO notes (body) VALUES ('backup me')");
        unset($pdo);

        config(['database.connections.sqlite.database' => $this->sqlitePath]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
    }

    protected function tearDown(): void
    {
        if (isset($this->sqlitePath)) {
            DB::purge('sqlite');

            foreach ([$this->sqlitePath, $this->sqlitePath.'-wal', $this->sqlitePath.'-shm'] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }

        parent::tearDown();
    }

    public function test_db_backup_creates_gzipped_dump_with_matching_checksum(): void
    {
        $this->artisan('db:backup')->assertExitCode(0);

        $files = Storage::disk('local')->files('backups');
        $this->assertCount(2, $files, 'Expected the dump and its .sha256 sidecar.');

        $dump = collect($files)->first(fn (string $file): bool => str_ends_with($file, '.sqlite.gz'));
        $this->assertNotNull($dump);
        $this->assertStringStartsWith('backups/sqlite-', $dump);

        $contents = gzdecode((string) file_get_contents(Storage::disk('local')->path($dump)));
        $this->assertStringStartsWith('SQLite format 3', $contents);

        $checksumFile = Storage::disk('local')->get($dump.'.sha256');
        [$expectedHash, $expectedName] = preg_split('/\s+/', trim($checksumFile));
        $this->assertSame(hash_file('sha256', Storage::disk('local')->path($dump)), $expectedHash);
        $this->assertSame(basename($dump), $expectedName);
    }

    public function test_db_backup_fails_cleanly_for_memory_sqlite(): void
    {
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->artisan('db:backup')->assertExitCode(1);

        $this->assertSame([], Storage::disk('local')->files('backups'));
    }

    public function test_db_backup_fails_cleanly_for_unsupported_driver(): void
    {
        config(['database.default' => 'sqlsrv']);

        $this->artisan('db:backup')->assertExitCode(1);

        $this->assertSame([], Storage::disk('local')->files('backups'));
    }

    public function test_db_backup_prunes_only_expired_files_it_created(): void
    {
        $disk = Storage::disk('local');

        $expired = 'backups/pgsql-20200101-020000.sql.gz';
        $fresh = 'backups/pgsql-'.now()->format('Ymd-His').'.sql.gz';
        $unrelated = 'backups/README.txt';
        $disk->put($expired, 'old');
        $disk->put($fresh, 'fresh');
        $disk->put($unrelated, 'keep me regardless of age');

        $past = time() - (30 * 86400);
        touch($disk->path($expired), $past);
        touch($disk->path($unrelated), $past);

        $this->artisan('db:backup --keep-days=14')->assertExitCode(0);

        $this->assertFalse($disk->exists($expired));
        $this->assertTrue($disk->exists($fresh));
        $this->assertTrue($disk->exists($unrelated));
    }

    public function test_db_backup_include_files_archives_public_directory(): void
    {
        Storage::disk('public')->put('probe.txt', 'public payload');

        try {
            $this->artisan('db:backup --include-files')->assertExitCode(0);

            $archive = collect(Storage::disk('local')->files('backups'))
                ->first(fn (string $file): bool => str_ends_with($file, '.tar.gz') && str_contains(basename($file), 'public-'));
            $this->assertNotNull($archive);

            $phar = new PharData(Storage::disk('local')->path($archive));
            $entries = [];
            foreach ($phar as $entry) {
                $entries[] = $entry->getFilename();
            }
            $this->assertContains('probe.txt', $entries);
        } finally {
            Storage::disk('public')->delete('probe.txt');
        }
    }

    public function test_backup_is_scheduled_with_single_server_and_overlap_guards(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains((string) ($event->command ?? ''), 'db:backup'));

        $this->assertNotNull($event, 'db:backup must be scheduled daily from routes/console.php.');
        $this->assertTrue($event->onOneServer);
        $this->assertTrue($event->withoutOverlapping);
    }

    public function test_database_connections_expose_read_write_split_and_cdn_asset_url(): void
    {
        foreach (['pgsql', 'mysql'] as $driver) {
            $connection = config("database.connections.{$driver}");
            $this->assertSame($connection['host'], $connection['read']['host'], "{$driver} read host must default to DB_HOST.");
            $this->assertSame($connection['host'], $connection['write']['host'], "{$driver} write host must default to DB_HOST.");
            $this->assertTrue($connection['sticky'], "{$driver} must keep read-your-writes within a request.");
        }

        // CDN integration points exist and default to same-origin.
        $this->assertArrayHasKey('asset_url', config('app'));
        $this->assertStringEndsWith('/storage', config('filesystems.disks.public.url'));
    }
}

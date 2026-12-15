<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Backup Disk and Retention
    |--------------------------------------------------------------------------
    |
    | `db:backup` (scheduled daily, see routes/console.php) writes a
    | gzipped dump plus a SHA-256 checksum file to this disk. Point
    | BACKUP_DISK at `s3` (with AWS_* configured and
    | league/flysystem-aws-s3-v3 installed) to keep backups off the app
    | server; a backup on the same disk as the database it protects is
    | only a convenience copy, not a disaster-recovery copy.
    |
    */

    'disk' => env('BACKUP_DISK', 'local'),

    'path' => env('BACKUP_PATH', 'backups'),

    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 14),

    /*
    |--------------------------------------------------------------------------
    | Dump Binaries
    |--------------------------------------------------------------------------
    |
    | Client tools used for non-SQLite drivers. Both Dockerfiles install
    | postgresql-client and default-mysql-client; override only when the
    | tools live somewhere unusual. Passwords are passed via environment
    | (PGPASSWORD / MYSQL_PWD), never argv.
    |
    */

    'binaries' => [
        'pg_dump' => env('PG_DUMP_BINARY', 'pg_dump'),
        'mysqldump' => env('MYSQLDUMP_BINARY', 'mysqldump'),
    ],

];

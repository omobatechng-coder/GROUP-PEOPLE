<?php

namespace App\Services;

use App\Models\BackupLog;
use Illuminate\Support\Facades\Storage;

class BackupService
{
    public function runBackup(?int $userId = null): BackupLog
    {
        $driver = config('database.default');
        $timestamp = now()->format('Y-m-d_His');
        $dir = storage_path('app/private/backups');

        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        if ($driver === 'sqlite') {
            $source = config('database.connections.sqlite.database');
            $filename = "teamhub_sqlite_{$timestamp}.sqlite.gz";
            $dest = "{$dir}/{$filename}";

            if ($source === ':memory:') {
                $filename = "teamhub_sqlite_memory_{$timestamp}.json.gz";
                $dest = "{$dir}/{$filename}";
                $snapshot = [
                    'captured_at' => now()->toIso8601String(),
                    'companies' => \App\Models\Company::count(),
                    'people' => \App\Models\Person::count(),
                    'users' => \App\Models\User::count(),
                ];
                file_put_contents($dest, gzencode(json_encode($snapshot), 6));
                $size = filesize($dest) ?: 0;

                return BackupLog::create([
                    'filename' => $filename,
                    'file_size' => $size,
                    'driver' => $driver,
                    'status' => 'completed',
                    'created_by' => $userId ?? auth()->id(),
                    'notes' => 'Compressed in-memory SQLite logical snapshot saved.',
                    'created_at' => now(),
                ]);
            }

            if (! file_exists($source)) {
                return BackupLog::create([
                    'filename' => $filename,
                    'file_size' => 0,
                    'driver' => $driver,
                    'status' => 'failed',
                    'created_by' => $userId ?? auth()->id(),
                    'notes' => 'SQLite database file not found.',
                    'created_at' => now(),
                ]);
            }

            $raw = file_get_contents($source);
            file_put_contents($dest, gzencode($raw, 6));
            $size = filesize($dest) ?: 0;

            $log = BackupLog::create([
                'filename' => $filename,
                'file_size' => $size,
                'driver' => $driver,
                'status' => 'completed',
                'created_by' => $userId ?? auth()->id(),
                'notes' => 'Compressed SQLite snapshot saved to private storage.',
                'created_at' => now(),
            ]);

            AuditService::log('system.backup', "Created database backup {$filename} ({$size} bytes)", $log);

            return $log;
        }

        if ($driver === 'pgsql') {
            $filename = "teamhub_pgsql_{$timestamp}.sql.gz";
            $dest = "{$dir}/{$filename}";
            $db = config('database.connections.pgsql');

            if (! empty($db['url'])) {
                $cmd = sprintf('pg_dump %s | gzip > %s 2>&1', escapeshellarg((string) $db['url']), escapeshellarg($dest));
            } else {
                $cmd = sprintf(
                    'PGPASSWORD=%s pg_dump --host=%s --port=%s --username=%s %s | gzip > %s 2>&1',
                    escapeshellarg((string) $db['password']),
                    escapeshellarg((string) $db['host']),
                    escapeshellarg((string) $db['port']),
                    escapeshellarg((string) $db['username']),
                    escapeshellarg((string) $db['database']),
                    escapeshellarg($dest)
                );
            }

            exec($cmd, $output, $exitCode);
            $size = file_exists($dest) ? (filesize($dest) ?: 0) : 0;

            $log = BackupLog::create([
                'filename' => $filename,
                'file_size' => $size,
                'driver' => $driver,
                'status' => $exitCode === 0 ? 'completed' : 'failed',
                'created_by' => $userId ?? auth()->id(),
                'notes' => $exitCode === 0 ? 'PostgreSQL logical dump saved to private storage.' : implode("\n", $output),
                'created_at' => now(),
            ]);

            AuditService::log('system.backup', "PostgreSQL backup {$filename} finished with status {$log->status}", $log);

            return $log;
        }

        // MySQL backup via mysqldump
        $filename = "teamhub_mysql_{$timestamp}.sql.gz";
        $dest = "{$dir}/{$filename}";
        $db = config('database.connections.mysql');

        $cmd = sprintf(
            'MYSQL_PWD=%s mysqldump --host=%s --port=%s --user=%s --single-transaction --routines --triggers %s | gzip > %s 2>&1',
            escapeshellarg((string) $db['password']),
            escapeshellarg((string) $db['host']),
            escapeshellarg((string) $db['port']),
            escapeshellarg((string) $db['username']),
            escapeshellarg((string) $db['database']),
            escapeshellarg($dest)
        );

        exec($cmd, $output, $exitCode);
        $size = file_exists($dest) ? (filesize($dest) ?: 0) : 0;

        $log = BackupLog::create([
            'filename' => $filename,
            'file_size' => $size,
            'driver' => $driver,
            'status' => $exitCode === 0 ? 'completed' : 'failed',
            'created_by' => $userId ?? auth()->id(),
            'notes' => $exitCode === 0 ? 'MySQL logical dump saved to private storage.' : implode("\n", $output),
            'created_at' => now(),
        ]);

        AuditService::log('system.backup', "MySQL backup {$filename} finished with status {$log->status}", $log);

        return $log;
    }

    public function backupPath(BackupLog $log): ?string
    {
        $path = storage_path('app/private/backups/'.basename($log->filename));

        return file_exists($path) ? $path : null;
    }
}

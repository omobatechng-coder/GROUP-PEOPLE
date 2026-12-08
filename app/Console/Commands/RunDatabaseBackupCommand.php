<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class RunDatabaseBackupCommand extends Command
{
    protected $signature = 'teamhub:backup';

    protected $description = 'Create an encrypted/private compressed database backup and log the result';

    public function handle(BackupService $service): int
    {
        $log = $service->runBackup(null);
        $this->info("Backup {$log->filename} finished with status: {$log->status} ({$log->file_size} bytes)");

        return $log->status === 'completed' ? self::SUCCESS : self::FAILURE;
    }
}

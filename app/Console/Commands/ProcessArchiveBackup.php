<?php

namespace App\Console\Commands;

use App\Services\ArchiveBackup;
use Illuminate\Console\Command;

class ProcessArchiveBackup extends Command
{
    protected $signature = 'archive:backup-pending';

    protected $description = 'Process the approved archive backup request';

    public function handle(ArchiveBackup $backup): int
    {
        $backup->run();

        return $backup->state()['status'] === 'failed' ? self::FAILURE : self::SUCCESS;
    }
}

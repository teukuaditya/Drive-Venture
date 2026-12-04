<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class RunBackup extends Command
{
    protected $signature = 'backup:run {--dir=./backups : Output directory}';

    protected $description = 'Run database and storage backup script';

    public function handle(): int
    {
        $script = base_path('scripts/backup.sh');
        if (! is_file($script)) {
            $this->error('Backup script not found.');

            return self::FAILURE;
        }
        $dir = (string) $this->option('dir');
        $result = Process::path(base_path())->run(['bash', $script, $dir]);
        $this->output->write($result->output());
        if ($result->failed()) {
            $this->error($result->errorOutput());

            return self::FAILURE;
        }
        $this->info('Backup selesai.');

        return self::SUCCESS;
    }
}

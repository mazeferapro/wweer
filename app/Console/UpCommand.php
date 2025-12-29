<?php

namespace App\Console;

class UpCommand extends BaseCommand
{
    protected $name = 'up';
    protected $description = 'Disable maintenance mode.';

    public function handle()
    {
        if (!$this->laravel->isDownForMaintenance())
            return $this->comment('Maintenance mode is already disabled.');

        if (unlink($this->laravel->storagePath('maintenance.lock')))
            $this->info('Maintenance mode disabled.');
    }
}

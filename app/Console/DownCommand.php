<?php

namespace App\Console;

class DownCommand extends BaseCommand
{
    protected $name = 'down';
    protected $description = 'Enable maintenance mode.';

    public function handle()
    {
        if ($this->laravel->isDownForMaintenance())
            return $this->comment('Maintenance mode is already enabled.');

        if (file_put_contents($this->laravel->storagePath('maintenance.lock'), '') !== false)
            $this->info('Maintenance mode enabled.');
    }
}

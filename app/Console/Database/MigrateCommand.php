<?php

namespace App\Console\Database;

use App\Console\BaseCommand;
use App\Services\Database\Migrator;

class MigrateCommand extends BaseCommand
{
    protected $name = 'db:migrate';
    protected $description = 'Perform database migrations.';

    public function handle(Migrator $migrator)
    {
        $count = $migrator->run();

        $this->info("{$count} migration(s) applied.");
    }
}

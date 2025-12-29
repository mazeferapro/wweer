<?php

namespace App\Console\Database;

use App\Console\BaseCommand;
use App\Services\Database\Migrator;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class RollbackCommand extends BaseCommand
{
    protected $name = 'db:rollback';
    protected $description = 'Roll back database migrations.';

    protected function getArguments()
    {
        return [
            ['module_id', InputArgument::OPTIONAL, 'The identifier of the module for which to roll back migrations for.'],
            ['name', InputArgument::OPTIONAL, 'The extensionless name of the file containing the migrations to roll back.'
                . ' If unspecified, defaults to the most recent batch.'],
        ];
    }

    protected function getOptions()
    {
        return [
            ['yes', 'y', InputOption::VALUE_NONE, 'Skip confirmation.'],
        ];
    }

    public function handle(Migrator $migrator)
    {
        if (!$this->option('yes') && !$this->confirm('Are you sure you want to roll back migrations?'))
            return $this->info('Operation cancelled.');

        $moduleIdentifier = $this->argument('module_id');
        $name = $this->argument('name');

        $count = $migrator->rollback($moduleIdentifier, $name);

        $this->info("{$count} migration(s) rolled back.");
    }
}

<?php

namespace App\Console\Database;

use App\Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Console\Seeds\SeedCommand as BaseSeedCommand;
use Symfony\Component\Console\Input\InputOption;

class SeedCommand extends BaseSeedCommand
{
    protected function getOptions()
    {
        $options = parent::getOptions();
        $options[0] = ['class', null, InputOption::VALUE_OPTIONAL, 'The class name of the root seeder', DatabaseSeeder::class];
        return $options;
    }

    protected function getSeeder()
    {
        $class = $this->input->getArgument('class') ?? $this->input->getOption('class');

        return $this->laravel->make($class)
            ->setContainer($this->laravel)
            ->setCommand($this);
    }
}

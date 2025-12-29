<?php

namespace App\Database\Seeders;

use App\Models\BaseModel;

/**
 * Main database seeder class.
 * 
 * Calls other seeders registered by method calls from service providers.
 * Run by SeedCommand and Migrator.
 */
class DatabaseSeeder extends BaseSeeder
{
    /**
     * Class names of seeders to be run in a development environment.
     * 
     * @var string[]
     */
    protected $developmentSeeders = [];

    /**
     * Class names of seeders to be run in a production environment.
     * 
     * @var string[]
     */
    protected $productionSeeders = [];

    public function addDevelopmentSeeder(string $seeder): void
    {
        $this->developmentSeeders[] = $seeder;
    }

    public function addProductionSeeder(string $seeder): void
    {
        $this->productionSeeders[] = $seeder;
    }

    /**
     * Run the database seeders for the specified environment.
     */
    public function run(bool $production = false): void
    {
        $seeders = $production ? $this->productionSeeders : $this->developmentSeeders;

        BaseModel::withoutEvents(
            fn () =>
            array_map(fn (string $seeder) => $this->call($seeder), $seeders)
        );
    }
}

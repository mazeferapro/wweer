<?php

namespace App\Providers;

use App\Console\Database\SeedCommand;
use Faker\Factory as FakerFactory;
use Faker\Generator as FakerGenerator;
use Illuminate\Database\Eloquent\Factories\Factory as EloquentFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\ConnectionResolverInterface;

class SeedingServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ConnectionResolverInterface::class, fn () => Model::getConnectionResolver());

        $this->commands([
            SeedCommand::class,
        ]);

        $this->app->singleton(FakerGenerator::class, function () {
            return FakerFactory::create();
        });

        EloquentFactory::guessModelNamesUsing(function (EloquentFactory $factory) {
            [$namespacePrefix, $className] = explode('\\Database\\Factories\\', get_class($factory));
            return ($namespacePrefix . '\\Models\\' . str_replace('Factory', '', $className));
        });

        EloquentFactory::guessFactoryNamesUsing(function (string $modelName) {
            [$namespacePrefix, $className] = explode('\\Models\\', $modelName);
            return ($namespacePrefix . '\\Database\\Factories\\' . $className . 'Factory')::new();
        });
    }
}

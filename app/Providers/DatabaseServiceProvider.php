<?php

namespace App\Providers;

use App\Services\Database\Migrator;
use GeneaLabs\LaravelModelCaching\ModelCaching;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Capsule\Manager as Capsule;

class DatabaseServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        /** @var Capsule */
        $capsule = $this->app->call([$this, 'registerCapsule']);

        $this->app->instance('db', $capsule->getDatabaseManager());

        if (!\class_exists($class = 'GeneaLabs\LaravelModelCaching\EloquentBuilder'))
            \class_alias(ModelCaching::builder(), $class);

        $this->app->singleton(Migrator::class);
    }

    public function registerCapsule(Capsule $capsule, ConfigRepository $config, Dispatcher $dispatcher): Capsule
    {
        $capsule->addConnection($config->get('db'), 'default');
        $capsule->setEventDispatcher($dispatcher);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        return $this->app->instance(Capsule::class, $capsule);
    }
}

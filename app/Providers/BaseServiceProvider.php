<?php

namespace App\Providers;

use App\Database\Seeders\DatabaseSeeder;
use App\Models\Notification;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider as IlluminateServiceProvider;
use Slim\Views\Twig;
use Twig\Loader\FilesystemLoader;

abstract class BaseServiceProvider extends IlluminateServiceProvider
{
    /** @var \App\Foundation\Application */
    protected $app;

    /**
     * The event listener mappings for the module.
     */
    protected $listen = [];

    public function __construct(Application $app)
    {
        parent::__construct($app);

        $this->booting(function () {
            if (!empty($this->listen))
                $this->eventListeners($this->listen);
        });
    }

    /**
     * Register the module's event listeners.
     */
    protected function eventListeners(array $mappings): void
    {
        $this->callAfterResolving(Dispatcher::class, function (Dispatcher $dispatcher) use ($mappings) {
            foreach ($mappings as $event => $listeners)
                foreach ($listeners as $listener)
                    $dispatcher->listen($event, $listener);
        });
    }

    /**
     * Register the module's production seeders.
     */
    public function productionSeeders($classes): void
    {
        $this->callAfterResolving(DatabaseSeeder::class, function (DatabaseSeeder $seeder) use ($classes) {
            foreach ((array) $classes as $class)
                $seeder->addProductionSeeder($class);
        });
    }

    /**
     * Register the module's development seeders.
     */
    public function developmentSeeders($classes): void
    {
        $this->callAfterResolving(DatabaseSeeder::class, function (DatabaseSeeder $seeder) use ($classes) {
            foreach ((array) $classes as $class)
                $seeder->addDevelopmentSeeder($class);
        });
    }

    protected function loadRoutesFrom($path): void
    {
        if (!is_file($path))
            return;

        $this->app->call(require $path);
    }

    protected function loadViewsFrom($path, $namespace = ''): void
    {
        if (!is_dir($path))
            return;

        $this->callAfterResolving('view', function (Twig $view) use ($path) {
            $loader = $view->getLoader();

            if ($loader instanceof FilesystemLoader)
                $loader->prependPath($path);
        });
    }

    /**
     * Register a notification message string replacement resolver.
     */
    public function notificationMessageResolver(string $type, callable $callable): void
    {
        Notification::setMessageResolver($type, $callable);
    }

    /**
     * Register a notification URL resolver.
     */
    public function notificationUrlResolver(string $type, callable $callable): void
    {
        Notification::setUrlResolver($type, $callable);
    }
}

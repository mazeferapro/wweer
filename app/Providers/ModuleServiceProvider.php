<?php

namespace App\Providers;

use App\Middleware\PartialTemplateMiddleware;
use App\Middleware\ViewMiddleware;
use App\Models\Module;
use App\Services\Database\Migrator;
use App\Services\Modules\Manager as ModuleManager;
use Illuminate\Contracts\Foundation\Application;

/**
 * A base service provider for modules.
 * 
 * Provides access to the module's model and various bootstrapping methods in addition to those provided by BaseServiceProvider.
 */
abstract class ModuleServiceProvider extends BaseServiceProvider
{
    protected Module $module;

    public function __construct(Application $app)
    {
        parent::__construct($app);

        if (($manager = $app->get(ModuleManager::class)) instanceof ModuleManager)
            $this->module = $manager->getModules()->last();
    }

    protected function loadTranslationsFrom($path, $namespace = ''): void
    {
        if (empty($namespace))
            $namespace = $this->module->getIdentifier();

        parent::loadTranslationsFrom($path, $namespace);
    }

    /**
     * @param ?string $schemaVersion The DB version squashed into the schema.sql file, if extant.
     *                               Defaults to the version specified in module.json, if applicable;
     *                               omit if not extant or using only legacy migrations.
     */
    protected function loadMigrationsFrom($paths, ?string $schemaVersion = null): void
    {
        $this->callAfterResolving(Migrator::class, function (Migrator $migrator) use ($paths, $schemaVersion) {
            if (!empty($schemaVersion))
                $migrator->setSchemaVersion($this->module, $schemaVersion);

            foreach ((array) $paths as $path)
                $migrator->setMigrationsPath($this->module, $path);
        });
    }

    /**
     * Register the module's console commands.
     */
    public function commands($commands): void
    {
        parent::commands($commands);
    }

    /**
     * Register the module's navbar links.
     */
    protected function navbarLinks(array $links): void
    {
        $this->callAfterResolving(ViewMiddleware::class, function (ViewMiddleware $middleware) use ($links) {
            foreach ($links as $link)
                $middleware->addNavbarLink($link);
        });
    }

    /**
     * Register the module's partial templates to be included in the response body on specified routes.
     */
    public function partials(array $partials): void
    {
        $this->callAfterResolving(PartialTemplateMiddleware::class, function (PartialTemplateMiddleware $middleware) use ($partials) {
            foreach ($partials as $partial)
                $middleware->addPartial($partial);
        });
    }

    /**
     * Register the module's role permissions.
     */
    public function permissions(array $permissions): void
    {
        $this->app->extend(
            'rolePermissions',
            fn (array $rolePermissions) => array_merge($rolePermissions, [
                $this->module->getIdentifier() => [
                    'title' => $this->module->getName(),
                    'permissions' => $permissions
                ]
            ])
        );
    }
}

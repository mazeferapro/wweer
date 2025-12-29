<?php

namespace App\Providers;

use App\Models\Module;
use App\Services\Modules\LegacyManager as LegacyModuleManager;
use App\Services\Modules\Manager as ModuleManager;
use Composer\Autoload\ClassLoader;
use Illuminate\Support\Str;

final class ModuleBootstrapServiceProvider extends BaseServiceProvider
{
    protected ClassLoader $classLoader;
    protected ModuleManager $moduleManager;

    public function register(): void
    {
        global $loader;
        $this->classLoader = $loader;
        $this->app->instance(ClassLoader::class, $loader);

        $this->app->singleton(ModuleManager::class);

        $this->moduleManager = $this->app->get(ModuleManager::class);

        /** @deprecated 2.15.0 Use the module manager directly instead. */
        $this->app->singleton('modules', fn () => $this->moduleManager->getModules());

        $this->discoverAndBootstrapModules();
    }

    private function discoverAndBootstrapModules(): void
    {
        $moduleBaseDirs = array_filter(glob($this->app->modulePath('*')), 'is_dir');
        $moduleJsons = [];

        foreach ($moduleBaseDirs as $moduleBaseDir) {
            if (is_file("$moduleBaseDir/module.json")) {
                $moduleJson = json_decode(file_get_contents("$moduleBaseDir/module.json"), true);
                $moduleJson['baseDir'] = $moduleBaseDir;
                $moduleJsons[$moduleJson['identifier']] = $moduleJson;
            } else if (is_dir("$moduleBaseDir/module"))
                $this->bootstrapLegacyModule($moduleBaseDir . '/module');
        }

        foreach ($moduleJsons as $moduleJson) {
            if (null === ($module = self::registerModule($moduleJson)))
                continue;

            foreach ($moduleJson['require'] ?? [] as $requiredIdentifier => $requiredVersion) {
                [$operator, $requiredVersion] = preg_split('/([0-9.]+)/', $requiredVersion, 2, \PREG_SPLIT_DELIM_CAPTURE) + ['==', '0'];

                $version = \CORE_VERSION;
                if (key_exists($requiredIdentifier, $moduleJsons))
                    $version = $moduleJsons[$requiredIdentifier]['version'];
                else if ($requiredIdentifier !== ModuleManager::CORE_ID)
                    continue 2;

                if ($operator === '^') {
                    [$majorVersion] = explode('.', $requiredVersion);

                    if (!version_compare($version, $majorVersion + 1, '<'))
                        continue 2;

                    $operator = '>=';
                }

                if (!version_compare($version, $requiredVersion, !empty($operator) ? $operator : null))
                    continue 2;
            }

            if (!$this->moduleManager->isEnabled($module))
                continue;

            $this->bootstrapModule($module, $moduleJson['autoload'] ?? []);
        }
    }

    /**
     * Register a module with the manager.
     */
    public function registerModule(array $metadata): ?Module
    {
        $module = Module::fromArray($metadata);

        if ($this->moduleManager->registerModule($module))
            return $module;

        return null;
    }

    /**
     * Determine the PSR-4 namespace prefix & path for the given module.
     */
    private function determinePsr4(Module $module, array $autoload): array
    {
        $baseDir = $module->getBaseDirectory();

        if (empty($psr4 = ($autoload['psr-4'] ?? []))) {
            return [
                'Modules\\' . Str::studly($module->getIdentifier()) . '\\',
                $baseDir . \DIRECTORY_SEPARATOR,
            ];
        }

        $namespacePrefix = key($psr4);
        return [$namespacePrefix, $baseDir . \DIRECTORY_SEPARATOR . $psr4[$namespacePrefix]];
    }

    /**
     * Register the given module with the class loader
     * and its service providers with the application.
     */
    private function bootstrapModule(Module $module, array $psr4Autoload): void
    {
        $psr4 = $this->determinePsr4($module, $psr4Autoload);

        $this->classLoader->setPsr4(...$psr4);

        $module->setPsr4(...$psr4)
            ->register($this->app);
    }

    /**
     * @deprecated 2.9.0
     */
    private function bootstrapLegacyModule($moduleBaseDir): void
    {
        /**
         * Set the path for module registration.
         */
        LegacyModuleManager::setPath(realpath($moduleBaseDir . '/..'));

        /**
         * Determine and register the namespace.
         */
        preg_match('/modules\/(.*)\/module/', $moduleBaseDir, $matches, PREG_OFFSET_CAPTURE);
        $psr4 = [Str::studly(ucwords($matches[1][0])) . '\\', $moduleBaseDir . \DIRECTORY_SEPARATOR];
        $this->classLoader->setPsr4(...$psr4);

        /**
         * Add views.
         */
        if (file_exists($moduleBaseDir . '/../resources/views'))
            $this->loadViewsFrom($moduleBaseDir . '/../resources/views');

        /**
         * Add translations.
         */
        if (file_exists($moduleBaseDir . '/../resources/lang'))
            $this->loadTranslationsFrom($moduleBaseDir . '/../resources/lang', $matches[1][0]);

        /**
         * Run the module's bootstrapping code.
         */
        if (file_exists($moduleBaseDir . '/../bootstrap/module.php'))
            include $moduleBaseDir . '/../bootstrap/module.php';

        /**
         * Add database migrations.
         */
        if (is_dir($migrationsPath = $moduleBaseDir . '/../database/migrations'))
            LegacyModuleManager::loadMigrationsFrom($migrationsPath);

        /**
         * Add routes.
         */
        if (file_exists($moduleBaseDir . '/../bootstrap/routes.php'))
            $this->loadRoutesFrom($moduleBaseDir . '/../bootstrap/routes.php');

        /**
         * Add routes (old location).
         * @deprecated
         */
        else if (file_exists($moduleBaseDir . '/routes.php'))
            include $moduleBaseDir . '/routes.php';

        /**
         * Set the PSR-4 properties and mark the module as loaded.
         */
        $module = $this->moduleManager->getModule(LegacyModuleManager::getIdentifier());
        if ($module instanceof Module)
            $module->setPsr4(...$psr4)
                ->register($this->app);
    }
}

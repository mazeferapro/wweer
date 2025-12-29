<?php

namespace App\Services\Modules;

use App\Models\Module;
use App\Providers\LegacyModuleServiceProvider;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * @deprecated 2.9.0 Create a service provider by extending the App\Providers\ModuleServiceProvider class instead.
 */
class LegacyManager
{
    protected static $currentPath;
    protected static $identifier;

    /**
     * Stores the file path to be associated with subsequently registered modules.
     */
    public static function setPath(string $path): void
    {
        self::$currentPath = $path;
    }

    public static function registerModule(array $metadata): void
    {
        $metadata['baseDir'] = self::$currentPath;
        $module = Module::fromArray($metadata);

        if (($manager = app()->get(Manager::class)) instanceof Manager)
            $manager->registerModule($module);

        self::$identifier = $metadata['identifier'];
    }

    /**
     * Returns the most recently registered module's identifier, if any.
     */
    public static function getIdentifier(): ?string
    {
        return self::$identifier;
    }

    public static function loadMigrationsFrom(string $path): void
    {
        (new LegacyModuleServiceProvider(app()))
            ->loadMigrationsFromProxy($path);
    }

    static function addNavbarLink(array $link): void
    {
        (new LegacyModuleServiceProvider(app()))
            ->navbarLinksProxy([$link]);
    }

    /**
     * @deprecated 2.8.0
     */
    static function registerController($class, string $name): void
    {
        \app()->{$name} = function ($container) use ($class) {
            return new $class($container);
        };
    }

    static function registerEventListener($event, $listener): void
    {
        \app()->get(Dispatcher::class)->listen($event, $listener);
    }
}

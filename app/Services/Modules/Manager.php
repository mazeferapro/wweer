<?php

namespace App\Services\Modules;

use App\Models\Module;
use App\Models\Setting;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Collection;
use Psr\Log\LoggerInterface;

class Manager
{
    /**
     * The core pseudo-module's identifier.
     */
    public const CORE_ID = 'core';

    protected const SETTINGS_CATEGORY = 'modules';
    protected const ENABLED_SETTING_FORMAT = '%s_enabled';

    protected LoggerInterface $logger;

    protected Module $coreModule;

    /** @var Collection<Module> */
    protected Collection $modules;

    public function __construct(Application $app, LoggerInterface $logger)
    {
        $this->logger = $logger;

        $this->coreModule = static::createCoreModule($app);
        $this->modules = new Collection();
    }

    public function getModule(string $identifier): ?Module
    {
        if (self::CORE_ID === $identifier)
            return $this->coreModule;

        return $this->modules->get($identifier);
    }

    /**
     * @return Collection<Module>
     */
    public function getModules(bool $mockCore = false): Collection
    {
        if (!$mockCore)
            return $this->modules;

        return (new Collection([self::CORE_ID => $this->coreModule]))
            ->merge($this->modules);
    }

    protected static function createCoreModule(Application $app): Module
    {
        $core = new Module(
            self::CORE_ID,
            $app->version(),
            $app->basePath(),
            [],
            \CORE_NAME,
            'Core pseudo-module.'
        );

        return $core->register($app);
    }

    /**
     * Register the given module with this manager.
     *
     * This method does not register it with the application.
     */
    public function registerModule(Module $module): bool
    {
        if ($this->modules->has($identifier = $module->getIdentifier())) {
            $this->logger->warning(sprintf('Duplicate module identifier "%s".', $identifier));
            return false;
        }

        $this->modules->put($identifier, $module);
        return true;
    }

    public function isEnabled(Module $module): bool
    {
        $enabled = Setting::getByCategory(static::SETTINGS_CATEGORY)
            ->get(sprintf(static::ENABLED_SETTING_FORMAT, $module->getIdentifier()));

        return !isset($enabled) || $enabled === '1';
    }

    public function enable(Module $module): bool
    {
        return $this->setEnabled($module, true);
    }

    public function disable(Module $module): bool
    {
        return $this->setEnabled($module, false);
    }

    protected function setEnabled(Module $module, bool $enabled): bool
    {
        return (bool) Setting::updateOrCreate([
            'category' => static::SETTINGS_CATEGORY,
            'setting' => sprintf(static::ENABLED_SETTING_FORMAT, $module->getIdentifier()),
        ], [
            'value' => $enabled ? '1' : '0',
        ]);
    }
}

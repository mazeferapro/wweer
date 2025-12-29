<?php

namespace App\Providers;

/**
 * @deprecated 2.9.0
 */
class LegacyModuleServiceProvider extends ModuleServiceProvider
{
    public function loadMigrationsFromProxy(string $path): void
    {
        $this->loadMigrationsFrom($path);
    }

    public function navbarLinksProxy(array $links): void
    {
        $this->navbarLinks($links);
    }
}

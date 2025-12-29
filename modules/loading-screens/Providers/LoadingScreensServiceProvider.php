<?php

namespace Modules\LoadingScreens\Providers;

use App\Providers\ModuleServiceProvider;

class LoadingScreensServiceProvider extends ModuleServiceProvider
{
    public const PERMISSION_MANAGE = 'loading-screens_manage';

    public function boot(): void
    {
        $this->loadRoutesFrom($this->module->getPath('routes.php'));
        $this->loadViewsFrom($this->module->getPath('resources/views'));
        $this->loadMigrationsFrom($this->module->getPath('database/migrations'), '1.0.0');

        $this->permissions([
            static::PERMISSION_MANAGE => [
                'title' => 'Manage loading screens',
                'description' => 'Create, edit and remove loading screens.',
            ],
        ]);

        $this->navbarLinks([
            [
                'icon' => 'fas fa-download',
                'name' => 'Loading screens',
                'url' => '/admin/loadingscreens',
                'admin_dropdown' => true,
                'permission' => static::PERMISSION_MANAGE,
            ],
        ]);
    }
}

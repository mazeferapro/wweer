<?php

namespace App\Providers;

use App\Controllers\UserController;
use App\Database\Seeders\Development\DevelopmentSeeder;
use App\Database\Seeders\Production\ProductionSeeder;
use App\Models\Setting;
use App\Models\User;
use App\Services\Auth;
use App\Services\Modules\Manager as ModuleManager;

class AppServiceProvider extends BaseServiceProvider
{
    protected $listen = [
        \App\Events\Auth\Logout::class => [\App\Listeners\Auth\DeleteWebPushSubscription::class],
        \App\Events\Auth\SessionIdUpdated::class => [\App\Listeners\Auth\UpdateWebPushSubscription::class],
        \App\Events\BanCreated::class => [\App\Listeners\Bans\SendOffenderKickRconCommand::class],
        \App\Events\NotificationCreated::class => [\App\Listeners\NotificationCreated::class],
        \App\Events\SettingSaved::class => [\App\Listeners\SettingSaved::class],
    ];

    public function boot(): void
    {
        $this->loadRoutesFrom($this->app->bootstrapPath('routes.php'));
        $this->loadTranslationsFrom($this->app->resourcePath('lang'), ModuleManager::CORE_ID);
        $this->productionSeeders(ProductionSeeder::class);
        $this->developmentSeeders(DevelopmentSeeder::class);

        Setting::protect('appearance', 'appearance_manage');
        Setting::protect('general', 'general_settings_manage');
        Setting::protect('general', 'auth_super_admin', 'audit_logs_enabled');
        Setting::protect('landing', 'landing_manage');
        Setting::protect('localization', 'localization_manage');
        Setting::protect('servers', 'servers_manage');

        $this->callAfterResolving(UserController::class, static function (UserController $controller) {
            $controller::registerProfileTab('bans', [
                'condition' => function (Auth $auth, User $user) {
                    $visibility = Setting::getByCategory('general')->get('ban_list_visibility');

                    return $visibility === 'public' ||
                        ($visibility === 'hidden' && $auth->check() &&
                            ($auth->canBan() ||
                                $auth->isAdmin() ||
                                $auth->id() === $user->id));
                },
                'name' => 'users/_bans.twig',
            ], 'fas fa-ban');
        });
    }

    public function register(): void
    {
        date_default_timezone_set(\config('app.timezone'));

        $this->app->instance('rolePermissions', [
            'administration' => [
                'title' => 'Administration',
                'permissions' => [
                    'auth_super_admin' => [
                        'title' => 'Super administrator',
                        'description' => 'Unrestricted administrative access. Overrides other permissions.',
                    ],
                    'auth_admin' => [
                        'title' => 'Administrator',
                        'description' => 'Basic administrative access.',
                    ],
                    'general_settings_manage' => [
                        'title' => 'Manage general settings',
                        'description' => 'Manage general settings and navbar links.',
                    ],
                    'audit_log_read' => [
                        'title' => 'View audit log',
                        'description' => 'View and search audit log records.',
                    ],
                ],
            ],
            'roles' => [
                'title' => 'Roles',
                'permissions' => [
                    'roles_manage' => [
                        'title' => 'Manage roles',
                        'description' => 'Manage the configuration of roles beneath the user\'s highest role.',
                    ],
                    'roles_manage_user' => [
                        'title' => 'Manage user roles',
                        'description' => 'Grant and revoke roles beneath the user\'s highest role.',
                    ],
                ],
            ],
            'bans' => [
                'title' => 'Bans',
                'permissions' => [
                    'bans_manage' => [
                        'title' => 'Manage bans',
                        'description' => 'Add and remove bans.',
                    ],
                ],
            ],
            'servers' => [
                'title' => 'Servers',
                'permissions' => [
                    'servers_manage' => [
                        'title' => 'Manage servers',
                        'description' => 'Manage servers and send RCON commands.',
                    ],
                    'server_groups_manage' => [
                        'title' => 'Manage server groups',
                        'description' => 'Manage server groups and (un)assign their servers.',
                    ],
                ],
            ],
            'webhooks' => [
                'title' => 'Webhooks',
                'permissions' => [
                    'webhooks_manage' => [
                        'title' => 'Manage webhooks',
                        'description' => 'Manage webhooks for any database model.',
                    ],
                ],
            ],
            'appearance' => [
                'title' => 'Appearance',
                'permissions' => [
                    'appearance_manage' => [
                        'title' => 'Manage appearance',
                        'description' => 'Manage settings for branding, colors and CSS.',
                    ],
                ],
            ],
            'localization' => [
                'title' => 'Localization',
                'permissions' => [
                    'localization_manage' => [
                        'title' => 'Manage localization',
                        'description' => 'Manage localization settings and translation strings.',
                    ],
                ],
            ],
            'landing' => [
                'title' => 'Landing page',
                'permissions' => [
                    'landing_manage' => [
                        'title' => 'Manage landing page',
                        'description' => 'Manage landing page settings, features and team section members.',
                    ],
                ],
            ],
        ]);

        $this->app->register(AuthServiceProvider::class);
        $this->app->register(CryptographyServiceProvider::class);
        $this->app->register(GameIntegrationServiceProvider::class);
        $this->app->register(SchedulerServiceProvider::class);
        $this->app->register(StoreServiceProvider::class);
    }
}

<?php

use App\Controllers\{
    AdminController,
    AppearanceController,
    AuditLogController,
    AuthController,
    BanController,
    BlobController,
    CacheController,
    FeatureController,
    GameIntegrationController,
    HomeController,
    LegalController,
    ModuleController,
    NavbarLinkController,
    NotificationController,
    RoleController,
    ServerApiController,
    ServerController,
    ServerGroupController,
    SettingController,
    StoreController,
    StoreCreditController,
    StorePackageActionController,
    StorePackageCategoryController,
    StorePackageController,
    StorePackagePurchaseController,
    StoreRevenueController,
    StoreSaleController,
    StoreSaleDiscountableController,
    TeamController,
    TranslationController,
    UpdateController,
    UserController,
    UserRoleController,
    WebhookController,
};
use App\Middleware\{
    AdminMiddleware,
    AuthMiddleware,
    GuestMiddleware,
    MigrationsPendingMiddleware,
    PermissionMiddleware,
    ServerTokenMiddleware,
    SettingMiddleware,
    StorePurchaseMiddleware,
    UnlinkedMiddleware,
    UserMatchMiddleware,
};
use RKA\Middleware\IpAddress as IpAddressMiddleware;
use Slim\App;
use Slim\Interfaces\RouteCollectorProxyInterface;

return function (App $app) {
    $container = $app->getContainer();

    $app->get('/css/dynamic', AppearanceController::class . ':stylesheet');

    $app->get('/modules/{identifier}', ModuleController::class . ':staticAsset');

    $app->group('', function (RouteCollectorProxyInterface $group) {
        $group->get('/updater', UpdateController::class . ':spa')->setName('updater');

        $group->group('/api/updater/', function (RouteCollectorProxyInterface $group) {
            $group->get('dependencies', UpdateController::class . ':dependencies');
            $group->post('migrate', UpdateController::class . ':migrate');
        });
    })->add(MigrationsPendingMiddleware::class);

    $app->get('/', HomeController::class . ':index')->setName('landing');

    $app->get('/tos', LegalController::class . ':tos')->setName('tos');
    $app->get('/privacy', LegalController::class . ':privacy')->setName('privacy');
    $app->get('/impressum', LegalController::class . ':impressum')->setName('impressum');

    $app->get('/bans', BanController::class . ':show')->setName('bans')
        ->add(new SettingMiddleware($container, 'general', 'ban_list_visibility', 'public'));

    $app->get('/users', UserController::class . ':list')->setName('users')
        ->add(new SettingMiddleware($container, 'general', 'user_list_visibility', 'public'));

    $storeEnabledMiddleware = new SettingMiddleware($container, 'general', 'store_enabled');

    $app->group('/store/', function (RouteCollectorProxyInterface $group) {
        $group->get('credits', StoreController::class . ':getCredits')->setName('store')
            ->add(new SettingMiddleware($this, 'store', 'credits_purchase_enabled'));

        $group->get('purchases', StoreController::class . ':getPurchases')->setName('store_purchases')
            ->add(AuthMiddleware::class);

        $group->get('packages', StoreController::class . ':servers')->setName('store_servers');
        $group->get('packages/{server_id}', StoreController::class . ':packages')->setName('store_packages');
        $group->post('packages/purchase/{id}', StoreController::class . ':purchasePackage')
            ->add(AuthMiddleware::class);

        $group->post('sign', StoreController::class . ':signPaymentPayload')
            ->add(StorePurchaseMiddleware::class)
            ->add(AuthMiddleware::class);
    })->add($storeEnabledMiddleware);


    $app->get('/users/{id}', UserController::class . ':show')->setName('user');
    $app->get('/profile/{steamid}', UserController::class . ':show')->setName('profile');

    $app->get('/users/{user_id}/purchases', StoreController::class . ':getPurchases')
        ->add(new UserMatchMiddleware($container, 'store_manage_user'))
        ->add(AuthMiddleware::class)
        ->add($storeEnabledMiddleware);

    $app->get('/auth', AuthController::class . ':show')
        ->setName('auth')
        ->add(GuestMiddleware::class);

    $app->post('/auth/users/{id}/impersonate', AuthController::class . ':impersonate')
        ->add(AdminMiddleware::class);
    $app->post('/auth/unimpersonate', AuthController::class . ':unimpersonate')
        ->setName('auth_unimpersonate')
        ->add(AuthMiddleware::class);

    $app->get('/auth/{provider}', AuthController::class . ':authenticate')
        ->setName('auth_provider')
        ->add(UnlinkedMiddleware::class);
    $app->post('/auth', AuthController::class . ':logout')
        ->setName('logout')
        ->add(AuthMiddleware::class);

    $app->get('/notifications', NotificationController::class . ':show')
        ->setName('notifications')
        ->add(AuthMiddleware::class);

    $appearanceManageMiddleware = new PermissionMiddleware($container, 'appearance_manage');
    $bansManageMiddleware = new PermissionMiddleware($container, 'bans_manage');
    $generalSettingsManageMiddleware = new PermissionMiddleware($container, 'general_settings_manage');
    $landingManageMiddleware = new PermissionMiddleware($container, 'landing_manage');
    $localizationManageMiddleware = new PermissionMiddleware($container, 'localization_manage');
    $rolesManageMiddleware = new PermissionMiddleware($container, 'roles_manage');
    $storeManagePackagesMiddleware = new PermissionMiddleware($container, 'store_manage_packages');
    $superAdminMiddleware = new PermissionMiddleware($container, 'auth_super_admin');
    $webhooksManageMiddleware = new PermissionMiddleware($container, 'webhooks_manage');

    $app->group('/admin/', function (RouteCollectorProxyInterface $group) use (
        $appearanceManageMiddleware,
        $bansManageMiddleware,
        $generalSettingsManageMiddleware,
        $landingManageMiddleware,
        $localizationManageMiddleware,
        $rolesManageMiddleware,
        $storeEnabledMiddleware,
        $storeManagePackagesMiddleware,
        $webhooksManageMiddleware
    ) {
        $group->get('store', AdminController::class . ':store')
            ->setName('admin_store')
            ->add($storeEnabledMiddleware);

        $group->get('general', AdminController::class . ':general')
            ->setName('admin_general')
            ->add($generalSettingsManageMiddleware);

        $group->get('appearance', AppearanceController::class . ':settings')
            ->setName('admin_appearance')
            ->add($appearanceManageMiddleware);

        $group->get('bans', BanController::class . ':show')
            ->setName('admin_bans')
            ->add(new SettingMiddleware($this, 'general', 'ban_list_visibility', 'hidden'))
            ->add($bansManageMiddleware);

        $group->get('users', UserController::class . ':list')
            ->setName('admin_users');

        $group->get('servers', AdminController::class . ':servers')
            ->setName('admin_servers')
            ->add(new PermissionMiddleware($this, 'servers_manage'));

        $group->get('roles', AdminController::class . ':roles')
            ->setName('admin_roles')
            ->add($rolesManageMiddleware);

        $group->group('packages', function (RouteCollectorProxyInterface $group) {
            $group->get('', AdminController::class . ':storePackagesServerPicker')->setName('admin_packages');
            $group->get('/{server}', AdminController::class . ':storePackages');
        })->add($storeManagePackagesMiddleware)
            ->add($storeEnabledMiddleware);

        $group->get('landing', AdminController::class . ':landing')
            ->setName('admin_landing')
            ->add($landingManageMiddleware);

        $group->get('localization', AdminController::class . ':localization')
            ->setName('admin_localization')
            ->add($localizationManageMiddleware);

        $group->get('webhooks', AdminController::class . ':webhooks')
            ->setName('admin_webhooks')
            ->add($webhooksManageMiddleware);
    })->add(AdminMiddleware::class)->add(AuthMiddleware::class);

    $app->group('/api/users/{id}/roles', function (RouteCollectorProxyInterface $group) {
        $group->post('', UserRoleController::class . ':store');
        $group->delete('/{rid}', UserRoleController::class . ':destroy');
    })->add(new PermissionMiddleware($container, 'roles_manage_user'));

    $app->group('/api/', function (RouteCollectorProxyInterface $group) use (
        $generalSettingsManageMiddleware,
        $landingManageMiddleware,
        $localizationManageMiddleware,
        $rolesManageMiddleware,
        $storeEnabledMiddleware,
        $storeManagePackagesMiddleware,
        $superAdminMiddleware,
        $webhooksManageMiddleware
    ) {
        $group->post('users/{target_user_id}/merge', UserController::class . ':merge')
            ->setName('users_merge')
            ->add($superAdminMiddleware);

        $group->delete('users/{id}/authproviders/{provider}', AuthController::class . ':unlink')
            ->setName('auth_unlink')
            ->add($superAdminMiddleware);

        $group->group('modules', function (RouteCollectorProxyInterface $group) use ($superAdminMiddleware) {
            $group->get('', ModuleController::class . ':index');

            $group->patch('/{identifier}', ModuleController::class . ':update')
                ->add($superAdminMiddleware);
        })->add(AdminMiddleware::class);

        $group->get('store/revenue', StoreRevenueController::class . ':index')
            ->add($storeEnabledMiddleware);

        $group->group('', function (RouteCollectorProxyInterface $group) {
            $group->get('store/packagepurchases', StorePackagePurchaseController::class . ':index');
            $group->get('store/payments', StoreController::class . ':getPayments');
            $group->get('store/failedpaymentlogs', StoreController::class . ':getFailedPaymentLogs');
        })->add(new PermissionMiddleware($this, 'store_manage_user'))
            ->add($storeEnabledMiddleware);

        $group->delete('cache', CacheController::class . ':destroy')
            ->add($generalSettingsManageMiddleware);

        $group->group('roles', function (RouteCollectorProxyInterface $group) {
            $group->get('', RoleController::class . ':index');
            $group->post('', RoleController::class . ':store');
            $group->put('/{id}', RoleController::class . ':update');
            $group->delete('/{id}', RoleController::class . ':destroy');
            $group->post('/order', RoleController::class . ':reorder');
            $group->post('/{role_id}/excludedservergroups/{server_group_id}', RoleController::class . ':storeExcludedServerGroup');
            $group->delete('/{role_id}/excludedservergroups/{server_group_id}', RoleController::class . ':destroyExcludedServerGroup');
        })->add($rolesManageMiddleware);

        $group->group('rolepermissions', function (RouteCollectorProxyInterface $group) {
            $group->post('', RoleController::class . ':storePermission');
            $group->delete('', RoleController::class . ':destroyPermission');
        })->add($rolesManageMiddleware);

        $group->group('', function (RouteCollectorProxyInterface $group) {
            $group->group('storepackages', function (RouteCollectorProxyInterface $group) {
                $group->get('', StorePackageController::class . ':index');
                $group->post('', StorePackageController::class . ':store');
                $group->put('/{id}', StorePackageController::class . ':update');
                $group->delete('/{id}', StorePackageController::class . ':destroy');
                $group->post('/order', StorePackageController::class . ':reorder');
            });

            $group->group('storepackages/{store_package_id}/actions', function (RouteCollectorProxyInterface $group) {
                $group->get('', StorePackageActionController::class . ':index');
                $group->post('', StorePackageActionController::class . ':store');
                $group->put('/{id}', StorePackageActionController::class . ':update');
                $group->delete('/{id}', StorePackageActionController::class . ':destroy');
            });

            $group->group('storepackagecategories', function (RouteCollectorProxyInterface $group) {
                $group->get('', StorePackageCategoryController::class . ':index');
                $group->post('', StorePackageCategoryController::class . ':store');
                $group->put('/{id}', StorePackageCategoryController::class . ':update');
                $group->delete('/{id}', StorePackageCategoryController::class . ':destroy');
                $group->post('/order', StorePackageCategoryController::class . ':reorder');
            });
        })->add($storeManagePackagesMiddleware)
            ->add($storeEnabledMiddleware);

        $group->group('storesale', function (RouteCollectorProxyInterface $group) {
            $group->group('s', function (RouteCollectorProxyInterface $group) {
                $group->get('', StoreSaleController::class . ':index');
                $group->post('', StoreSaleController::class . ':store');
                $group->put('/{id}', StoreSaleController::class . ':update');
                $group->delete('/{id}', StoreSaleController::class . ':destroy');
                $group->post('/order', StoreSaleController::class . ':reorder');
            });

            $group->group('discountables', function (RouteCollectorProxyInterface $group) {
                $group->post('', StoreSaleDiscountableController::class . ':store');
                $group->put('/{id}', StoreSaleDiscountableController::class . ':update');
                $group->delete('/{id}', StoreSaleDiscountableController::class . ':destroy');
            });
        })->add(new PermissionMiddleware($this, 'store_manage_sales'))
            ->add($storeEnabledMiddleware);

        $group->group('servers', function (RouteCollectorProxyInterface $group) {
            $group->post('', ServerController::class . ':store');
            $group->put('/{id}', ServerController::class . ':update');
            $group->delete('/{id}', ServerController::class . ':destroy');
            $group->post('/order', ServerController::class . ':reorder');
            $group->post('/{id}/rcon', ServerController::class . ':rcon');
        })->add(new PermissionMiddleware($this, 'servers_manage'));

        $group->group('servergroups', function (RouteCollectorProxyInterface $group) {
            $group->get('', ServerGroupController::class . ':index');
            $group->post('', ServerGroupController::class . ':store');
            $group->put('/{id}', ServerGroupController::class . ':update');
            $group->delete('/{id}', ServerGroupController::class . ':destroy');
            $group->post('/order', ServerGroupController::class . ':reorder');
            $group->post('/{server_group_id}/servers/{server_id}', ServerGroupController::class . ':storeGroupServer');
            $group->delete('/{server_group_id}/servers/{server_id}', ServerGroupController::class . ':destroyGroupServer');
        })->add(new PermissionMiddleware($this, 'server_groups_manage'));

        $group->group('auditlogs', function (RouteCollectorProxyInterface $group) use ($superAdminMiddleware) {
            $group->get('', AuditLogController::class . ':index');
            $group->delete('', AuditLogController::class . ':destroy')
                ->add($superAdminMiddleware);
        })->add(new PermissionMiddleware($this, 'audit_log_read'));

        $group->group('features', function (RouteCollectorProxyInterface $group) {
            $group->get('', FeatureController::class . ':index');
            $group->post('', FeatureController::class . ':store');
            $group->put('/{id}', FeatureController::class . ':update');
            $group->delete('/{id}', FeatureController::class . ':destroy');
            $group->post('/order', FeatureController::class . ':reorder');
        })->add($landingManageMiddleware);

        $group->group('navbarlinks', function (RouteCollectorProxyInterface $group) {
            $group->get('', NavbarLinkController::class . ':index');
            $group->post('', NavbarLinkController::class . ':store');
            $group->put('/{id}', NavbarLinkController::class . ':update');
            $group->delete('/{id}', NavbarLinkController::class . ':destroy');
            $group->post('/order', NavbarLinkController::class . ':reorder');
        })->add($generalSettingsManageMiddleware);

        $group->group('teams', function (RouteCollectorProxyInterface $group) {
            $group->get('', TeamController::class . ':index');
            $group->post('', TeamController::class . ':store');
            $group->put('/{id}', TeamController::class . ':update');
            $group->delete('/{id}', TeamController::class . ':destroy');
            $group->post('/order', TeamController::class . ':reorder');
        })->add($landingManageMiddleware);

        $group->group('settings', function (RouteCollectorProxyInterface $group) {
            $group->put('/{category}', SettingController::class . ':updateCategory');
        });

        $group->group('translations', function (RouteCollectorProxyInterface $group) {
            $group->get('/{locale}', TranslationController::class . ':indexLocale');
            $group->put('/{locale}/{category}/{key}', TranslationController::class . ':update');
            $group->delete('/{locale}/{category}/{key}', TranslationController::class . ':destroy');
        })->add($localizationManageMiddleware);

        $group->group('webhooks', function (RouteCollectorProxyInterface $group) {
            $group->get('', WebhookController::class . ':index');
            $group->post('', WebhookController::class . ':store');
            $group->put('/{id}', WebhookController::class . ':update');
            $group->delete('/{id}', WebhookController::class . ':destroy');
            $group->post('/order', WebhookController::class . ':reorder');
            $group->post('/{id}/test', WebhookController::class . ':testExecution');
        })->add($webhooksManageMiddleware);
    })->add(AdminMiddleware::class);

    $app->group('/api/notifications', function (RouteCollectorProxyInterface $group) {
        $group->get('', NotificationController::class . ':index');
        $group->post('/read', NotificationController::class . ':read');
        $group->post('/subscriptions', NotificationController::class . ':subscribe');
        $group->delete('/subscriptions', NotificationController::class . ':unsubscribe');
    })->add(AuthMiddleware::class);

    $app->group('/api/users/', function (RouteCollectorProxyInterface $group) {
        $group->group('{user_id}/', function (RouteCollectorProxyInterface $group) {
            $group->get('credits', StoreCreditController::class . ':index');
            $group->get('packagepurchases', StorePackagePurchaseController::class . ':indexUser');
            $group->get('payments', StoreController::class . ':getUserPayments');
        })->add(new UserMatchMiddleware($this, 'store_manage_user'));

        $group->group('{id}/', function (RouteCollectorProxyInterface $group) {
            $group->put('credits', StoreController::class . ':updateCredits');
            $group->post('packages', StoreController::class . ':storeStorePackagePurchase');
            $group->post('packagepurchases/{purchase_id}/revoke', StorePackagePurchaseController::class . ':revoke');
        })->add(new PermissionMiddleware($this, 'store_manage_user'));
    })->add(AuthMiddleware::class)
        ->add($storeEnabledMiddleware);

    $app->group('/api/bans', function (RouteCollectorProxyInterface $group) {
        $group->post('', BanController::class . ':store');
        $group->post('/{id}/unban', BanController::class . ':unban');
        $group->delete('/{id}', BanController::class . ':destroy');
    })->add($bansManageMiddleware);

    $app->group('/api/', function (RouteCollectorProxyInterface $group) {
        $group->get('blobs/{path:.+}', BlobController::class . ':show');
        $group->get('users', UserController::class . ':index');
        $group->get('servers', ServerController::class . ':index');
        $group->get('bans', BanController::class . ':index');
        $group->get('translations', TranslationController::class . ':index');
        $group->get('translations-js', TranslationController::class . ':indexJS');
    });

    $app->group('/api/game/', function (RouteCollectorProxyInterface $group) {
        $group->map(['GET', 'POST'], 'meta', GameIntegrationController::class . ':meta');

        $group->post('poll', GameIntegrationController::class . ':poll');

        $group->post('actions/executions/{execution_id}/finish', GameIntegrationController::class . ':finishActionExecution');

        $group->group('players/{external_account_source_id}/{external_account_id}/', function (RouteCollectorProxyInterface $group) {
            $group->post('bans', GameIntegrationController::class . ':storeUserBan');
            $group->delete('bans', GameIntegrationController::class . ':destroyUserBans');

            $group->group('roles', function (RouteCollectorProxyInterface $group) {
                $group->post('', GameIntegrationController::class . ':storeUserRole');
                $group->delete('/{role_ingame_equivalent}', GameIntegrationController::class . ':destroyUserRole');
            });

            $group->group('primaryrole', function (RouteCollectorProxyInterface $group) {
                $group->get('', GameIntegrationController::class . ':indexUserPrimaryRole');
                $group->post('', GameIntegrationController::class . ':storeUserPrimaryRole');
            });

            $group->post('link', GameIntegrationController::class . ':linkUser');
        });

        $group->group('blobs/{path:.+}', function (RouteCollectorProxyInterface $group) {
            $group->get('', GameIntegrationController::class . ':showBlob');
            $group->put('', GameIntegrationController::class . ':updateBlob');
        });
    })->add(ServerTokenMiddleware::class)->add(IpAddressMiddleware::class);

    $app->group('/api/server/', function (RouteCollectorProxyInterface $group) {
        $group->get('connectioncheck', ServerApiController::class . ':getConnectionCheck');
        $group->post('users', ServerApiController::class . ':postUsers');
        $group->post('usersprocessed', ServerApiController::class . ':postUsersProcessed');
        $group->get('users/poll', ServerApiController::class . ':getUsersPoll');
        $group->post('users/{id}/bans', ServerApiController::class . ':postUserBan');
        $group->delete('users/{id}/bans', ServerApiController::class . ':deleteUserBan');
        $group->post('users/{id}/group', ServerApiController::class . ':postUserGroup');
        $group->post('users/{id}/roles', ServerApiController::class . ':postUserRole');
        $group->delete('users/{id}/roles/{ingame_equivalent}', ServerApiController::class . ':deleteUserRole');
        $group->post('users/{id}/link', ServerApiController::class . ':postUserLink');
    })->add(ServerTokenMiddleware::class)->add(IpAddressMiddleware::class);
};

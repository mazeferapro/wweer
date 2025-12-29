<?php

use App\Middleware\{
    AdminMiddleware,
    AuthMiddleware,
    PermissionMiddleware,
};
use Modules\LoadingScreens\Controllers\AssetController;
use Modules\LoadingScreens\Controllers\LoadingScreenController;
use Modules\LoadingScreens\Providers\LoadingScreensServiceProvider;
use Slim\App;
use Slim\Interfaces\RouteCollectorProxyInterface;

return function (App $app) {
    $manageMiddleware = new PermissionMiddleware($app->getContainer(), LoadingScreensServiceProvider::PERMISSION_MANAGE);

    $app->get('/loading/{id}', LoadingScreenController::class . ':show')
        ->setName('loading');

    $app->get('/admin/loadingscreens', LoadingScreenController::class . ':admin')
        ->setName('admin_loading_screens')
        ->add($manageMiddleware)
        ->add(AdminMiddleware::class)
        ->add(AuthMiddleware::class);

    $app->group('/api/loadingscreens', function (RouteCollectorProxyInterface $group) {
        $group->get('', LoadingScreenController::class . ':index');
        $group->post('', LoadingScreenController::class . ':store');
        $group->put('/{id}', LoadingScreenController::class . ':update');
        $group->delete('/{id}', LoadingScreenController::class . ':destroy');
    })->add($manageMiddleware)
        ->add(AdminMiddleware::class);

    $app->get('/api/loadingscreens/mapicons/{name}', AssetController::class . ':mapIcon');
};

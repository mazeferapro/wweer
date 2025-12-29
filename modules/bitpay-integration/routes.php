<?php

use App\Middleware\AuthMiddleware;
use App\Middleware\StorePurchaseMiddleware;
use Modules\BitpayIntegration\Controllers\BitpayController;
use Slim\App;

return function (App $app) {
    $app->post('/store/bitpay/process', BitpayController::class . ':process')
        ->add(StorePurchaseMiddleware::class)
        ->add(AuthMiddleware::class);
    $app->post('/store/bitpay/ipn', BitpayController::class . ':ipn')->setName('bitpay_ipn');
};

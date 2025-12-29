<?php

use App\Middleware\AuthMiddleware;
use App\Middleware\StorePurchaseMiddleware;
use Modules\StripeIntegration\Controllers\StripeController;
use Slim\App;

return function (App $app) {
    $app->post('/store/stripe/session', StripeController::class . ':session')
        ->add(StorePurchaseMiddleware::class)
        ->add(AuthMiddleware::class);
    $app->post('/store/stripe/webhook', StripeController::class . ':webhook')->setName('store_stripe_webhook');
};

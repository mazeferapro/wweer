<?php

use Modules\PaypalIntegration\Controllers\PaypalController;
use Slim\App;

return function (App $app) {
    $app->post('/store/paypal/ipn', PaypalController::class . ':ipn')->setName('store_paypal_ipn');
};

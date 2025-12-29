<?php

namespace Modules\BitpayIntegration\Providers;

use App\Providers\ModuleServiceProvider;
use App\Services\Store;

class BitpayServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom($this->module->getPath('routes.php'));
        $this->loadViewsFrom($this->module->getPath('resources/views'));

        Store::registerPaymentProcessor([
            'name' => 'BitPay',
            'identifier' => 'bitpay',
            'icon' => 'fab fa-btc',
            'payment_dashboard_url' => 'https://bitpay.com/dashboard/payments/%s',
            'process_script' => fn () => file_get_contents($this->module->getPath('resources/js/process.js')),
            'settings' => [
                [
                    'name' => 'bitpay_test_mode',
                    'label' => 'Testing mode',
                    'icon' => ['fas', 'fa-toolbox'],
                    'type' => 'checkbox'
                ],
                [
                    'name' => 'bitpay_api_token',
                    'label' => 'API token',
                    'icon' => ['fas', 'fa-key'],
                    'placeholder' => 'BKh8TJk7eLQDRHtV2no2oRpqU4dYwMTJvbcXnL7zQ8Sr',
                    'type' => 'password'
                ]
            ]
        ]);
    }
}

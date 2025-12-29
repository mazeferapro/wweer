<?php

namespace Modules\StripeIntegration\Providers;

use App\Providers\ModuleServiceProvider;
use App\Services\Store;

class StripeServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        require $this->module->getPath('vendor/autoload.php');

        $this->loadRoutesFrom($this->module->getPath('routes.php'));
        $this->loadViewsFrom($this->module->getPath('resources/views'));

        Store::registerPaymentProcessor([
            'name' => 'Stripe',
            'identifier' => 'stripe',
            'icon' => 'fab fa-stripe',
            'payment_dashboard_url' => 'https://dashboard.stripe.com/payments/%s',
            'process_script' => fn () => file_get_contents($this->module->getPath('resources/js/process.js')),
            'settings' => [
                [
                    'name' => 'stripe_publishable_key',
                    'label' => 'Publishable key',
                    'icon' => ['fas', 'fa-eye'],
                    'placeholder' => 'pk_test_TYooMQauvdEDq54NiTphI7jx'
                ],
                [
                    'name' => 'stripe_secret_key',
                    'class' => 'col-12 col-md-5',
                    'label' => 'Secret key',
                    'icon' => ['fas', 'fa-key'],
                    'placeholder' => 'sk_test_4eC39HqLyjWDarjtT1zdp7dc',
                    'type' => 'password'
                ],
                [
                    'name' => 'stripe_webhook_endpoint_url',
                    'label' => 'Webhook Endpoint URL <a target="_blank" href="https://dashboard.stripe.com/webhooks">(enter it here)</a>',
                    'callback' => 'store/stripe/webhook',
                    'icon' => ['fas', 'fa-link']
                ],
                [
                    'name' => 'stripe_webhook_signing_secret',
                    'label' => 'Webhook Signing secret',
                    'icon' => ['fas', 'fa-key'],
                    'placeholder' => 'whsec_BOBIaRol4pSKgdbQntP9nGO8zjOi20mb',
                    'type' => 'password'
                ]
            ]
        ]);
    }
}

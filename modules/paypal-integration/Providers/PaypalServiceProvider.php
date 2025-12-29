<?php

namespace Modules\PaypalIntegration\Providers;

use App\Providers\ModuleServiceProvider;
use App\Services\Store;

class PaypalServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom($this->module->getPath('routes.php'));
        $this->loadViewsFrom($this->module->getPath('resources/views'));

        Store::registerPaymentProcessor([
            'name' => 'PayPal',
            'identifier' => 'paypal',
            'icon' => 'fab fa-paypal',
            'payment_dashboard_url' => 'https://www.paypal.com/cgi-bin/webscr?cmd=_view-a-trans&id=%s',
            'process_script' => fn () => file_get_contents($this->module->getPath('resources/js/process.js')),
            'settings' => [
                [
                    'name' => 'paypal_sandbox_mode',
                    'label' => 'Testing mode',
                    'icon' => ['fas', 'fa-toolbox'],
                    'type' => 'checkbox'
                ],
                [
                    'name' => 'paypal_email',
                    'label' => 'Email',
                    'icon' => ['fas', 'fa-key'],
                    'placeholder' => '(for receiving payments)',
                    'class' => 'col-12 col-md-5',
                ],
                [
                    'name' => 'paypal_ipn_url',
                    'label' => 'IPN URL <a target="_blank" href="https://www.paypal.com/cgi-bin/customerprofileweb?cmd=_profile-ipn-notify">(enter it here)</a>',
                    'callback' => 'store/paypal/ipn',
                    'icon' => ['fas', 'fa-link'],
                    'class' => 'col-12 col-md-5'
                ]
            ]
        ]);

        /** @deprecated 1.1.0 */
        $this->notificationMessageResolver('payment_reversal', static fn (?object $metadata) => [$metadata->parent_txn_id ?? '']);
        $this->notificationUrlResolver('payment_reversal', static fn (?object $metadata) => '/users/' . ($metadata->user_id ?? ''));
    }
}

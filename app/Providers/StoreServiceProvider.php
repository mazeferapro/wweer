<?php

namespace App\Providers;

use App\Controllers\UserController;
use App\Models\Server;
use App\Models\Setting;
use App\Models\StorePayment;
use App\Models\User;
use App\Services\Auth;
use App\Services\GameIntegration;
use App\Services\Store;
use App\Services\StoreSchedule;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;

class StoreServiceProvider extends ModuleServiceProvider
{
    protected const PERMISSION_MANAGE_PACKAGES = 'store_manage_packages';
    protected const PERMISSION_MANAGE_SETTINGS = 'store_manage_settings';
    protected const PERMISSION_MANAGE_USER = 'store_manage_user';

    protected $listen = [
        \App\Events\StorePackagePurchaseRevoked::class => [\App\Listeners\Store\SendPackagePurchaseRevokedNotification::class],
    ];

    public function __construct(Application $app)
    {
        BaseServiceProvider::__construct($app);
    }

    public function boot(): void
    {
        Setting::protect('store', static::PERMISSION_MANAGE_SETTINGS);
        Setting::protect('general', static::PERMISSION_MANAGE_SETTINGS, 'store_enabled');

        if (!Store::enabled())
            return;

        $this->navbarLinks([
            [
                'name' => 'Store',
                'url' => '/admin/store',
                'icon' => 'fas fa-chart-area',
                'admin_dropdown' => true,
            ],
            [
                'name' => 'Store packages',
                'url' => '/admin/packages',
                'icon' => 'fas fa-shopping-cart',
                'admin_dropdown' => true,
                'permission' => static::PERMISSION_MANAGE_PACKAGES,
            ],
        ]);

        $this->callAfterResolving(UserController::class, static function (UserController $controller) {
            $controller::registerProfileTab('purchases', [
                'name' => 'store/_purchases.twig',
                'condition' => static fn (Auth $auth, User $user) => $auth->id() === $user->id ||
                    $auth->hasPermission(static::PERMISSION_MANAGE_USER),
                'data' => static function (User $user) {
                    $user->load('credits');
                    return [
                        'payment_processors' => Store::getPaymentProcessors(),
                        'servers' => Server::whereHas('packages')->with('packages')
                            ->orderBy('order')->get(),
                    ];
                },
                'scripts_name' => 'store/_globals_script.twig',
            ], 'fas fa-shopping-cart');
        });

        $this->bootNotificationResolvers();

        GameIntegration::registerUserActionCallback(
            static fn ($server, $externalAccountIds, $usersConnecting) =>
            Store::getUserPackageActions($server, $externalAccountIds, $usersConnecting, $usersConnecting)
        );

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule) {
            $schedule
                ->call(static fn () => StoreSchedule::timeoutPackageActionExecutions())
                ->description('[Store] Time out stale package action executions')
                ->everyMinute();

            $schedule
                ->call(static fn () => StoreSchedule::executeRconPackageActions())
                ->description('[Store] Execute RCON package actions')
                ->everyMinute()
                ->withoutOverlapping(5);

            $schedule
                ->call(static fn () => StoreSchedule::requeueFailedPackageActionExecutions())
                ->description('[Store] Requeue failed package action executions')
                ->everyMinute()
                ->withoutOverlapping(5);
        });
    }

    protected function bootNotificationResolvers(): void
    {
        $this->notificationMessageResolver('package_purchase_revoked', static fn (?object $metadata) => [$metadata->package_name ?? '']);

        $this->notificationUrlResolver('package_purchase_revoked', static fn () => '/store/purchases');

        $this->notificationMessageResolver('store_payment_chargeback', static function (object $metadata) {
            $payment = StorePayment::find($metadata->payment_id);
            if (!$payment) return;

            $processorName = Store::getPaymentProcessors()[$payment->processor]['name'];

            return [$processorName, $payment->user->name ?? ''];
        });

        $this->notificationUrlResolver(
            'store_payment_chargeback',
            static fn (object $metadata) => '/users/' . (StorePayment::find($metadata->payment_id)->user->id ?? '')
        );
    }

    public function register(): void
    {
        $this->app->extend(
            'rolePermissions',
            static fn ($rolePermissions) => array_merge($rolePermissions, [
                'store' => [
                    'title' => 'Store',
                    'permissions' => [
                        static::PERMISSION_MANAGE_SETTINGS => [
                            'title' => 'Manage store settings',
                            'description' => 'Manage general settings for the store and payment processing.',
                        ],
                        'store_manage_sales' => [
                            'title' => 'Manage store sales',
                            'description' => 'Manage sales for packages.',
                        ],
                        static::PERMISSION_MANAGE_PACKAGES => [
                            'title' => 'Manage store packages',
                            'description' => 'Manage store packages and their categories.',
                        ],
                        static::PERMISSION_MANAGE_USER => [
                            'title' => 'Manage store users',
                            'description' => 'View users\' payments and purchases, grant/revoke packages and adjust credits balances.',
                        ],
                    ]
                ]
            ])
        );
    }
}

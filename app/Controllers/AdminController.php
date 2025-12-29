<?php

namespace App\Controllers;

use App\Models\Role;
use App\Models\Server;
use App\Models\ServerGroup;
use App\Models\Setting;
use App\Models\StorePackageAction;
use App\Models\StorePayment;
use App\Services\Auth;
use App\Services\ClassFinder;
use App\Services\Helpers;
use App\Services\Store;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Capsule\Manager as DB;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\Process\PhpExecutableFinder;

class AdminController extends Controller
{
    public const ACE_SCRIPT_URL = 'https://cdnjs.cloudflare.com/ajax/libs/ace/1.4.12/ace.js';

    public function store(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $currency_options = ['AED', 'AFN', 'ALL', 'AMD', 'ANG', 'AOA', 'ARS', 'AUD', 'AWG', 'AZN', 'BAM', 'BBD', 'BDT', 'BGN', 'BIF', 'BMD', 'BND', 'BOB', 'BRL', 'BSD', 'BWP', 'BZD', 'CAD', 'CDF', 'CHF', 'CLP', 'CNY', 'COP', 'CRC', 'CVE', 'CZK', 'DJF', 'DKK', 'DOP', 'DZD', 'EGP', 'ETB', 'EUR', 'FJD', 'FKP', 'GBP', 'GEL', 'GIP', 'GMD', 'GNF', 'GTQ', 'GYD', 'HKD', 'HNL', 'HRK', 'HTG', 'HUF', 'IDR', 'ILS', 'INR', 'ISK', 'JMD', 'JPY', 'KES', 'KGS', 'KHR', 'KMF', 'KRW', 'KYD', 'KZT', 'LAK', 'LBP', 'LKR', 'LRD', 'LSL', 'MAD', 'MDL', 'MGA', 'MKD', 'MMK', 'MNT', 'MOP', 'MRO', 'MUR', 'MVR', 'MWK', 'MXN', 'MYR', 'MZN', 'NAD', 'NGN', 'NIO', 'NOK', 'NPR', 'NZD', 'PAB', 'PEN', 'PGK', 'PHP', 'PKR', 'PLN', 'PYG', 'QAR', 'RON', 'RSD', 'RUB', 'RWF', 'SAR', 'SBD', 'SCR', 'SEK', 'SGD', 'SHP', 'SLL', 'SOS', 'SRD', 'STD', 'SZL', 'THB', 'TJS', 'TOP', 'TRY', 'TTD', 'TWD', 'TZS', 'UAH', 'UGX', 'USD', 'UYU', 'UZS', 'VND', 'VUV', 'WST', 'XAF', 'XCD', 'XOF', 'XPF', 'YER', 'ZAR', 'ZMW'];
        $this->view->getEnvironment()->addGlobal('currency_options', $currency_options);

        $total_revenue = StorePayment::select(DB::raw('SUM(total)'))->first()['SUM(total)'];
        $this->view->getEnvironment()->addGlobal('total_revenue', $total_revenue);

        $monthly_revenue = StorePayment::select([DB::raw('SUM(total)')])->whereRaw('MONTH(timestamp) = MONTH(CURDATE())')->whereRaw('YEAR(timestamp) = YEAR(CURDATE())')->first()['SUM(total)'];
        $this->view->getEnvironment()->addGlobal('monthly_revenue', $monthly_revenue);

        $weekly_revenue = StorePayment::select([DB::raw('SUM(total)')])->whereRaw('WEEK(timestamp) = WEEK(CURDATE())')->whereRaw('YEAR(timestamp) = YEAR(CURDATE())')->first()['SUM(total)'];
        $this->view->getEnvironment()->addGlobal('weekly_revenue', $weekly_revenue);

        $canManageSales = $this->auth->hasPermission('store_manage_sales');

        if ($canManageSales) {
            $servers = Server::withWhereHas(
                'packages',
                static fn ($query) => $query->visible()
            )->get()->keyBy('id');

            $servers->map(
                static fn ($server) =>
                $server->setRelation('packages', $server->packages->keyBy('id'))
            );

            $this->view->getEnvironment()->addGlobal('servers', $servers);
        }

        return $this->view->render($response, 'admin/store.twig', [
            'payment_processors' => Store::getPaymentProcessors(false, true),
            'tabs' => [
                'sales' => $canManageSales,
                'settings' => $this->auth->hasPermission('store_manage_settings'),
                'logs' =>  $this->auth->hasPermission('store_manage_user'),
            ],
        ]);
    }

    public function general(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->view->render($response, 'admin/general.twig', [
            'auth_providers' => Auth::getAuthenticatableProviders(),
            'general_settings_auth' => [
                'isSuperAdmin' => $this->auth->isSuperAdmin(),
                'permissions' => $this->auth->user()->getPermissions(),
            ],
            'php_extensions' => [
                'mbstring' => extension_loaded('mbstring'),
                'openssl' => extension_loaded('openssl'),
            ],
            'phpinfo' => $this->auth->isSuperAdmin() ? Helpers::getPhpInfo() : null,
            'scheduler' => [
                'command' => '* * * * * cd ' . \base_path() . ' && ' . ((new PhpExecutableFinder())->find() ?: 'php')
                    . ' ' . \ARTISAN_BINARY . ' schedule:run >> /dev/null 2>&1',
                'last_invocation' => $this->cache->get('scheduler_last_invocation'),
                'user' => function_exists('get_current_user') ? get_current_user() : '?',
            ]
        ]);
    }

    public function roles(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->renderComponents($response, 'Admin - Roles', [
            'role-manager' => [
                'auth' => [
                    'isSuperAdmin' => $this->auth->isSuperAdmin(),
                    'permissions' => $this->auth->user()->getPermissions(),
                    'role' => $this->auth->user()->role ?? null,
                ],
                'permissions' => $this->container->get('rolePermissions'),
                'server-groups' => ServerGroup::orderBy('order', 'asc')->get(),
                'pseudo-role-count' => count(Role::getPseudoRoles()),
            ],
        ]);
    }

    public function localization(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        ['en' => $translations] = $this->container->get(Translator::class)->all();

        return $this->renderComponents($response, 'Admin - Localization', [
            'localization-settings' => [
                'initial-settings' => Setting::getByCategory('localization'),
                'lang' => $translations,
            ],
        ]);
    }

    public function servers(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->renderComponents($response, 'Admin - Servers', [
            'server-settings' => [
                'initial-settings' => Setting::getByCategory('servers'),
            ],
            'server-administration' => [
                'auth' => [
                    'isSuperAdmin' => $this->auth->isSuperAdmin(),
                    'permissions' => $this->auth->user()->getPermissions(),
                ],
                'games' => Server::getGames()->map(
                    static fn (string $game) => (new $game)::toArray()
                ),
            ],
        ]);
    }

    public function landing(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->renderComponents($response, 'Admin - Landing', [
            'landing-settings' => [
                'settings' => Setting::getByCategory('landing'),
            ],
            'feature-manager' => null,
            'team-manager' => [
                'servers' => Server::orderBy('order', 'asc')->get(),
            ],
        ]);
    }

    public function storePackagesServerPicker(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->view->render($response, 'store/serverpicker.twig', [
            'servers' => Server::orderBy('order', 'asc')->get(),
        ]);
    }

    public function storePackages(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        /** @var Server */
        $server = Server::findOrFail($args['server']);

        $this->view->getEnvironment()->addGlobal('navbar_servers', Server::orderBy('order', 'asc')->get());

        return $this->renderComponents($response, "Admin - Store Packages for {$server->name}", [
            'store-package-administration' => [
                'actions' => Store::getPackageActions($server),
                'action-phases' => StorePackageAction::getLifecyclePhases(),
                'server' => $server,
                'roles' => Role::disableCache()
                    ->notExcludedFromServer($server)
                    ->orderBy('order', 'asc')
                    ->get(),
            ],
        ], [
            ['url' => static::ACE_SCRIPT_URL],
        ], [
            'store/_navbar_servers.twig'
        ]);
    }

    public function webhooks(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $modelClasses = array_map(function ($class) {
            $path = explode('\\', $class);
            return end($path);
        }, ClassFinder::getModelClasses());

        return $this->renderComponents($response, 'Admin - Webhooks', [
            'webhook-manager' => [
                'models' => $modelClasses,
            ],
        ], [
            ['url' => static::ACE_SCRIPT_URL],
        ]);
    }
}

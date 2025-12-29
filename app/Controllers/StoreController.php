<?php

namespace App\Controllers;

use Ahc\Jwt\JWT;
use App\Middleware\StorePurchaseMiddleware;
use App\Models\Casts\SafeHtml;
use App\Models\Server;
use App\Models\Setting;
use App\Models\StoreFailedPaymentLog;
use App\Models\StorePackage;
use App\Models\StorePackageCategory;
use App\Models\StorePayment;
use App\Models\StoreSale;
use App\Models\User;
use App\Services\GameIntegration;
use App\Services\Store;
use Carbon\Carbon;
use Illuminate\Database\Capsule\Manager as DB;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpNotFoundException;
use Slim\Http\Response;
use Slim\Http\ServerRequest;
use Slim\Routing\RouteContext;

class StoreController extends Controller
{
    protected JWT $jwt;

    public function __construct(ContainerInterface $container, JWT $jwt)
    {
        parent::__construct($container);

        $this->jwt = $jwt;
    }

    public function getCredits(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->view->render($response, 'store/credits.twig', [
            'payment_processors' => Store::getPaymentProcessors(true),
            'statistics' => static::getStatistics(),
        ]);
    }

    public function getPurchases(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $user = isset($args['user_id']) ?
            User::with('credits')->find($args['user_id']) :
            $this->auth->user();

        if ($this->auth->hasPermission('store_manage_user'))
            $this->view->getEnvironment()->addGlobal(
                'servers',
                Server::whereHas('packages')->with('packages')
                    ->orderBy('order', 'ASC')->get()
            );

        return $this->view->render($response, 'store/purchases.twig', [
            'user' => $user,
            'payment_processors' => Store::getPaymentProcessors(),
        ]);
    }

    public function servers(ServerRequestInterface $request, Response $response): ResponseInterface
    {
        $servers = Server::disableCache()->visible()->orderBy('order')
            ->whereHas('packages', static fn ($query) => $query->visible())->get();

        if (count($servers) === 1)
            return $response->withRedirect(RouteContext::fromRequest($request)->getRouteParser()->urlFor('store_packages', ['server_id' => $servers->first()->id]));

        $showStatistics = !Setting::getByCategory('store')
            ->get('credits_purchase_enabled', false);

        return $this->view->render($response, 'store/serverpicker.twig', [
            'servers' => $servers,
            'statistics' => $showStatistics ? static::getStatistics() : null,
        ]);
    }

    protected static function getStatistics(): ?array
    {
        $settings = Setting::getByCategory('store');

        return [
            'monthly_revenue' => !$settings->get('monthly_goal') ? null :
                StorePayment::whereBetween('timestamp', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])->sum('total'),
            'contributors' => !$settings->get('display_store_users') ? null : [
                'top' => StorePayment::with('user.role')
                    ->select(['user_id', DB::raw('SUM(total) AS sum_total')])
                    ->orderBy('sum_total', 'desc')->groupBy('user_id')
                    ->take(5)->get()
                    ->map(static fn (StorePayment $payment) => array_merge($payment->user->toArray(), ['store_payments_sum_total' => $payment->sum_total])),
                'recent' => StorePayment::with('user.role')->orderBy('timestamp', 'desc')->take(5)->get(),
            ],
        ];
    }

    public function packages(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $server = Server::find($args['server_id']);

        if (!$server || !$server->visible)
            throw new HttpNotFoundException($request);

        $packages = StorePackage::visible()
            ->where('server_id', $server->id)
            ->orderBy('order')
            ->withCasts([
                'description' => SafeHtml::class,
                'short_description' => SafeHtml::class,
            ])
            ->get()
            ->append([
                'active_purchases',
                'purchase_count',
            ]);

        $categories = StorePackageCategory::where('server_id', $server->id)->orderBy('order')->get();

        $sale = StoreSale::active()->first();
        if ($sale) $sale->computeDiscountedCosts($packages);

        return $this->view->render($response, 'store/packages.twig', [
            'auth_game_unlinked' => !$this->auth->check() ||
                $this->auth->user()->getExternalAccount(
                    GameIntegration::getExternalAccountSourceId($server)
                ) === null,
            'store_packages' =>  $packages,
            'store_package_categories' => $categories,
            'payment_processors' => Store::getPaymentProcessors(true),
            'navbar_servers' => Server::disableCache()->visible()->orderBy('order')
                ->whereHas('packages', static fn ($query) => $query->visible())->get(),
        ]);
    }

    public function getPayments(ServerRequestInterface $request, Response $response): ResponseInterface
    {
        $params = $request->getQueryParams();

        $data = StorePayment::orderBy('timestamp', 'desc')->with(['user.role']);
        if (!empty($params['processor_id']))
            $data = $data->where('processor_id', 'like', "%{$params['processor_id']}%");
        $data = $data->paginate($params['perPage'] ?? 10, ['*'], 'page', $params['targetPage'] ?? 1);

        return $response->withJSON($data);
    }

    public function getUserPayments(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getQueryParams();
        $data = User::find($args['user_id'])->storePayments()->orderBy('timestamp', 'DESC')->paginate($params['perPage'] ?? 10, ['*'], 'page', $params['targetPage'] ?? 1);
        return $response->withJSON($data);
    }

    public function getFailedPaymentLogs(ServerRequestInterface $request, Response $response): ResponseInterface
    {
        $params = $request->getQueryParams();

        $data = StoreFailedPaymentLog::orderBy('timestamp', 'desc');
        if (!empty($params['filter_id'])) {
            $data = $data->where('processor_id', 'like', "%{$params['filter_id']}%");
        }
        $data = $data->paginate($params['perPage'] ?? 10, ['*'], 'page', $params['targetPage'] ?? 1);

        return $response->withJSON($data);
    }

    /**
     * Purchase a package with credits or obtain one for free.
     */
    public function purchasePackage(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $package = StorePackage::visible()->find($args['id']);

        if ($package != null) {
            $settings = Setting::getByCategory('store');
            $user = $this->container->auth->user();

            // Require that credits are enabled or the package is free.
            if (!($settings['credits_enabled'] || $package->cost_currency <= 0))
                throw new HttpForbiddenException($request);

            if (Store::purchaseLimitReached($user, $package))
                throw (new HttpForbiddenException($request))
                    ->setTitle('purchase_limit_reached_title')
                    ->setDescription('purchase_limit_reached_description');

            $sale = StoreSale::active()->first();
            if ($sale) $sale->computeDiscountedCost($package);

            $costCredits = $package->cost_credits_discounted ?? $package->cost_credits;

            DB::transaction(function () use ($user, $package, $costCredits, $request) {
                if ($costCredits > 0) {
                    $adjustedCredits = Store::adjustCreditsBalance($user, -$costCredits, [
                        'event' => 'package_purchase',
                    ], $user);

                    if ($adjustedCredits === null)
                        throw (new HttpForbiddenException($request))
                            ->setTitle('insufficient_funds_title')
                            ->setDescription('insufficient_funds_description');
                }

                Store::grantPackage($package, $user, null, null, $adjustedCredits ?? null);
            });
        } else {
            return $response->withStatus(404);
        }

        return $response->withStatus(204);
    }

    /**
     * Returns payment data as a signed token.
     *
     * Used to verify callback payloads for client-initiated payment flows.
     */
    public function signPaymentPayload(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getParsedBody();
        $total = $request->getAttribute(StorePurchaseMiddleware::TOTAL_ATTRIBUTE);

        $data = [
            'user_id' => $this->auth->id(),
            'type' => $params['type'],
            'quantity' => $params['quantity'] ?? 1,
            'total' => $total,
        ];

        if ($params['type'] === 'package') {
            /** @var StorePackage */
            $package = $request->getAttribute(StorePurchaseMiddleware::PACKAGE_ATTRIBUTE);

            $data['package_id'] = $package->id;
        }

        $jwt = $this->jwt->encode($data);

        return $response->withJSON(['token' => $jwt]);
    }

    public function updateCredits(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $user = User::findOrFail($args['id']);
        $amount = $request->getParam('amount', 0);
        $actor = $this->auth->user();

        $metadata = [
            'event' => 'adjustment',
            'reason' => $request->getParam('reason'),
        ];

        $creditsRecord = Store::adjustCreditsBalance($user, $amount, $metadata, $actor);

        if (!$creditsRecord)
            return $response->withStatus(402);

        return $response->withJson($creditsRecord);
    }

    /**
     * Grant a package to a user.
     */
    public function storeStorePackagePurchase(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $user = User::find($args['id']);
        $package = StorePackage::find($request->getParam('id'));
        Store::grantPackage($package, $user, ['source' => 'grant']);
        return $response->withStatus(204);
    }
}

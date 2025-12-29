<?php

namespace App\Middleware;

use App\Models\Setting;
use App\Models\StorePackage;
use App\Models\StoreSale;
use App\Services\Store;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpForbiddenException;

/**
 * Checks eligibility and adds purchase details to the $request object.
 */
class StorePurchaseMiddleware extends Middleware
{
    public const PACKAGE_ATTRIBUTE = 'package';
    public const TOTAL_ATTRIBUTE = 'total';

    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $params = $request->getParsedBody();
        $settings = Setting::getByCategory('store');

        if ($params['type'] == 'credits') {
            if (!$settings['credits_purchase_enabled'] || ($params['quantity'] < $settings['minimum_purchase']))
                return $this->container->response->withStatus(422);

            $request = $request->withAttribute(static::TOTAL_ATTRIBUTE, $params['quantity']);
        } else if ($params['type'] == 'package') {
            $package = StorePackage::visible()->find($params['package_id'] ?? null);

            if ($package == null)
                return $this->container->response->withStatus(422);

            $sale = StoreSale::active()->first();
            if ($sale) $sale->computeDiscountedCost($package);

            $request = $request->withAttribute(static::PACKAGE_ATTRIBUTE, $package);
            $request = $request->withAttribute(static::TOTAL_ATTRIBUTE, $package->cost_currency_discounted ?? $package->cost_currency);

            if (Store::purchaseLimitReached($this->container->auth->user(), $package))
                throw (new HttpForbiddenException($request))
                    ->setTitle('purchase_limit_reached_title')
                    ->setDescription('purchase_limit_reached_description');
        } else {
            return $this->container->response->withStatus(422);
        }

        return $handler->handle($request);
    }
}

<?php

namespace App\Controllers;

use App\Models\StorePackagePurchase;
use App\Models\User;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;

class StorePackagePurchaseController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = StorePackagePurchase::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getQueryParams();

        $data = $this->model::orderBy('purchased_at', 'desc')->with(['user.role', 'storePayment'])->withCount(['actionExecutions']);
        if (!empty($params['payment_id'])) $data = $data->where('payment_id', $params['payment_id']);
        $data = $data->paginate($params['perPage'] ?? 10, ['*'], 'page', $params['targetPage'] ?? 1);

        $data->each(static fn (StorePackagePurchase $purchase) => $purchase->append('package_name'));

        return $response->withJSON($data);
    }

    public function revoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $this->model::find($args['purchase_id'])->revoke();
        return $response->withStatus(204);
    }

    public function indexUser(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getQueryParams();

        $data = User::find($args['user_id'])
            ->storePackagePurchases()->with(['storePayment', 'storeCredit'])->withCount(['actionExecutions'])->orderBy('purchased_at', 'desc')
            ->paginate($params['perPage'] ?? 10, ['*'], 'page', $params['targetPage'] ?? 1);

        $data->each(static fn (StorePackagePurchase $purchase) => $purchase->append(['credits_spent', 'package_name']));

        return $response->withJSON($data);
    }
}

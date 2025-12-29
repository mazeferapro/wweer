<?php

namespace App\Controllers;

use App\Models\StoreCredit;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;

class StoreCreditController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = StoreCredit::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getQueryParams();

        $data = $this->model::query()
            ->where(['user_id' => $args['user_id']])
            ->with(['actor.role'])
            ->paginate($params['perPage'] ?? 10, ['*'], 'page', $params['targetPage'] ?? 1);

        return $response->withJSON($data);
    }
}
